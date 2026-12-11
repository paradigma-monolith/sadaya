<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class LiveChatSettingService
{
    public const CACHE_KEY = 'live_chat_settings:v1';

    public const CACHE_TTL_SECONDS = 3600;

    public const STORAGE_FILENAME = 'live_chat_settings.json';

    public const ONLINE_THRESHOLD_SECONDS = 120;

    public const RECENT_THRESHOLD_SECONDS = 900;

    /**
     * Default Live Chat global configuration.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'enabled' => true,
            'allow_send' => true,
            'allow_personal_chat' => true,
            'show_online_users' => true,
            'allow_attachments' => true,
            'allow_stickers' => true,
            'max_attachment_mb' => 5,
            'allowed_roles' => [],
            'title' => 'Komunikasi Wilker BKK',
            'channel_label' => 'chat-channel',
            'welcome_title' => 'Koordinasi Induk & 6 Wilker BKK',
            'welcome_message' => 'Pesan disiarkan instan ke seluruh petugas BKK Kelas I Bandung melalui Laravel Reverb.',
            'history_limit' => 50,
            'max_message_length' => 1000,
            'polling_interval_sec' => 4,
            'show_timestamps' => true,
            'sound_default_enabled' => true,
            'updated_at' => null,
            'updated_by' => null,
        ];
    }

    public function storagePath(): string
    {
        return storage_path('app/'.self::STORAGE_FILENAME);
    }

    /**
     * Load normalized Live Chat settings from cache or persistent storage.
     *
     * @return array<string, mixed>
     */
    public function getSettings(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            $path = $this->storagePath();
            if (! is_file($path)) {
                return $this->defaults();
            }

            $decoded = json_decode((string) @file_get_contents($path), true);
            if (! is_array($decoded)) {
                return $this->defaults();
            }

            return $this->normalize($decoded);
        });
    }

    /**
     * Persist updated settings to disk and refresh cache.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function updateSettings(array $input, ?User $actor = null): array
    {
        $current = $this->getSettings();
        $merged = array_merge($current, $input, [
            'updated_at' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'updated_by' => $actor?->name,
        ]);

        $normalized = $this->normalize($merged);

        File::ensureDirectoryExists(dirname($this->storagePath()));
        file_put_contents(
            $this->storagePath(),
            json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        Cache::put(self::CACHE_KEY, $normalized, self::CACHE_TTL_SECONDS);

        return $normalized;
    }

    /**
     * Reset all settings back to factory defaults.
     *
     * @return array<string, mixed>
     */
    public function resetToDefaults(?User $actor = null): array
    {
        return $this->updateSettings($this->defaults(), $actor);
    }

    /**
     * Determine whether user can manage global Live Chat configuration & moderate messages.
     */
    public function canManage(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->hasRole('Admin')
            || $user->can('module.user-management.manage');
    }

    /**
     * Determine whether user should see Live Chat widget in navbar.
     *
     * @param  array<string, mixed>|null  $settings
     */
    public function canViewWidget(?User $user, ?array $settings = null): bool
    {
        if (! $user) {
            return false;
        }

        $cfg = $settings ?? $this->getSettings();

        if ((bool) ($cfg['enabled'] ?? true)) {
            return true;
        }

        return $this->canManage($user);
    }

    /**
     * Determine whether user is allowed to post messages in Live Chat.
     *
     * @param  array<string, mixed>|null  $settings
     */
    public function canUserSend(?User $user, ?array $settings = null): bool
    {
        if (! $user) {
            return false;
        }

        if (($user->status_pegawai_aktif ?? 'Aktif') === 'Nonaktif') {
            return false;
        }

        $cfg = $settings ?? $this->getSettings();

        if (! (bool) ($cfg['enabled'] ?? true)) {
            return false;
        }

        if ($this->canManage($user)) {
            return true;
        }

        if (! (bool) ($cfg['allow_send'] ?? true)) {
            return false;
        }

        $allowedRoles = is_array($cfg['allowed_roles'] ?? null) ? $cfg['allowed_roles'] : [];
        if ($allowedRoles === []) {
            return true;
        }

        return $user->hasAnyRole($allowedRoles);
    }

    /**
     * Record user presence timestamp (throttled to avoid hot-row DB writes on every request).
     */
    public function touchUserPresence(?User $user, bool $force = false): void
    {
        if (! $user) {
            return;
        }

        $throttleKey = 'live_chat:presence_touch:'.$user->id;
        if (! $force && ! Cache::add($throttleKey, 1, 25)) {
            return;
        }

        try {
            User::query()->whereKey($user->id)->update(['last_seen_at' => now()]);
        } catch (\Throwable) {
            // Safe no-op if migration is still pending
        }
    }

    /**
     * Shape client-safe Live Chat payload with resolved user capabilities.
     *
     * @return array<string, mixed>
     */
    public function forClient(?User $user): array
    {
        $cfg = $this->getSettings();

        return [
            'enabled' => (bool) $cfg['enabled'],
            'allow_send' => (bool) $cfg['allow_send'],
            'allow_personal_chat' => (bool) $cfg['allow_personal_chat'],
            'show_online_users' => (bool) $cfg['show_online_users'],
            'allow_attachments' => (bool) $cfg['allow_attachments'],
            'allow_stickers' => (bool) $cfg['allow_stickers'],
            'max_attachment_mb' => (int) $cfg['max_attachment_mb'],
            'allowed_roles' => $cfg['allowed_roles'],
            'title' => $cfg['title'],
            'channel_label' => $cfg['channel_label'],
            'welcome_title' => $cfg['welcome_title'],
            'welcome_message' => $cfg['welcome_message'],
            'history_limit' => (int) $cfg['history_limit'],
            'max_message_length' => (int) $cfg['max_message_length'],
            'polling_interval_sec' => (int) $cfg['polling_interval_sec'],
            'show_timestamps' => (bool) $cfg['show_timestamps'],
            'sound_default_enabled' => (bool) $cfg['sound_default_enabled'],
            'can_view' => $this->canViewWidget($user, $cfg),
            'can_send' => $this->canUserSend($user, $cfg),
            'can_moderate' => $this->canManage($user),
        ];
    }

    /**
     * Normalize & clamp arbitrary raw settings payload.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public function normalize(array $raw): array
    {
        $defaults = $this->defaults();

        $title = trim((string) ($raw['title'] ?? ''));
        $channelLabel = trim((string) ($raw['channel_label'] ?? ''));
        $welcomeTitle = trim((string) ($raw['welcome_title'] ?? ''));
        $welcomeMessage = trim((string) ($raw['welcome_message'] ?? ''));

        $allowedRoles = [];
        if (is_array($raw['allowed_roles'] ?? null)) {
            foreach ($raw['allowed_roles'] as $role) {
                $r = trim((string) $role);
                if ($r !== '' && ! in_array($r, $allowedRoles, true)) {
                    $allowedRoles[] = $r;
                }
            }
        }

        $historyLimit = max(10, min(200, (int) ($raw['history_limit'] ?? $defaults['history_limit'])));
        $maxMsgLen = max(100, min(2000, (int) ($raw['max_message_length'] ?? $defaults['max_message_length'])));
        $maxAttachMb = max(1, min(20, (int) ($raw['max_attachment_mb'] ?? $defaults['max_attachment_mb'])));
        $pollSec = max(3, min(60, (int) ($raw['polling_interval_sec'] ?? $defaults['polling_interval_sec'])));

        return [
            'enabled' => filter_var($raw['enabled'] ?? $defaults['enabled'], FILTER_VALIDATE_BOOLEAN),
            'allow_send' => filter_var($raw['allow_send'] ?? $defaults['allow_send'], FILTER_VALIDATE_BOOLEAN),
            'allow_personal_chat' => filter_var($raw['allow_personal_chat'] ?? $defaults['allow_personal_chat'], FILTER_VALIDATE_BOOLEAN),
            'show_online_users' => filter_var($raw['show_online_users'] ?? $defaults['show_online_users'], FILTER_VALIDATE_BOOLEAN),
            'allow_attachments' => filter_var($raw['allow_attachments'] ?? $defaults['allow_attachments'], FILTER_VALIDATE_BOOLEAN),
            'allow_stickers' => filter_var($raw['allow_stickers'] ?? $defaults['allow_stickers'], FILTER_VALIDATE_BOOLEAN),
            'allowed_roles' => $allowedRoles,
            'title' => $title !== '' ? mb_substr($title, 0, 80) : $defaults['title'],
            'channel_label' => $channelLabel !== '' ? mb_substr($channelLabel, 0, 50) : $defaults['channel_label'],
            'welcome_title' => $welcomeTitle !== '' ? mb_substr($welcomeTitle, 0, 100) : $defaults['welcome_title'],
            'welcome_message' => $welcomeMessage !== '' ? mb_substr($welcomeMessage, 0, 300) : $defaults['welcome_message'],
            'history_limit' => $historyLimit,
            'max_message_length' => $maxMsgLen,
            'max_attachment_mb' => $maxAttachMb,
            'polling_interval_sec' => $pollSec,
            'show_timestamps' => filter_var($raw['show_timestamps'] ?? $defaults['show_timestamps'], FILTER_VALIDATE_BOOLEAN),
            'sound_default_enabled' => filter_var($raw['sound_default_enabled'] ?? $defaults['sound_default_enabled'], FILTER_VALIDATE_BOOLEAN),
            'updated_at' => isset($raw['updated_at']) && is_string($raw['updated_at']) ? $raw['updated_at'] : null,
            'updated_by' => isset($raw['updated_by']) && is_string($raw['updated_by']) ? $raw['updated_by'] : null,
        ];
    }
}
