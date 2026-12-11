<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\LiveChatSettingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    /**
     * Format a normalized message payload for API & real-time UI responses.
     *
     * @return array<string, mixed>
     */
    private function serializeMessage(ChatMessage $msg): array
    {
        return [
            'id' => $msg->id,
            'user_id' => $msg->user_id,
            'recipient_id' => $msg->recipient_id,
            'user_name' => $msg->user_name,
            'user_avatar' => $msg->user_avatar,
            'message' => $msg->message,
            'read_at' => $msg->read_at?->toIso8601String(),
            'created_at' => $msg->created_at->format('H:i'),
        ];
    }

    /**
     * Resolve presence metadata ('online' | 'recent' | 'offline') from user's last_seen_at.
     *
     * @return array{status: string, is_online: bool, last_seen_label: string, last_seen_ts: int}
     */
    private function formatPresence(?Carbon $lastSeen): array
    {
        if (! $lastSeen) {
            return [
                'status' => 'offline',
                'is_online' => false,
                'last_seen_label' => 'Belum aktif',
                'last_seen_ts' => 0,
            ];
        }

        $diffSec = max(0, now()->timestamp - $lastSeen->timestamp);
        if ($diffSec <= LiveChatSettingService::ONLINE_THRESHOLD_SECONDS) {
            return [
                'status' => 'online',
                'is_online' => true,
                'last_seen_label' => 'Online sekarang',
                'last_seen_ts' => $lastSeen->timestamp,
            ];
        }

        if ($diffSec <= LiveChatSettingService::RECENT_THRESHOLD_SECONDS) {
            $mins = max(1, (int) floor($diffSec / 60));

            return [
                'status' => 'recent',
                'is_online' => false,
                'last_seen_label' => "Aktif {$mins} mnt lalu",
                'last_seen_ts' => $lastSeen->timestamp,
            ];
        }

        Carbon::setLocale('id');

        return [
            'status' => 'offline',
            'is_online' => false,
            'last_seen_label' => $lastSeen->timezone('Asia/Jakarta')->diffForHumans(),
            'last_seen_ts' => $lastSeen->timestamp,
        ];
    }

    /**
     * Count currently online peers (excluding current user) & total unread DMs for current user.
     *
     * @return array{online_count: int, unread_dm_total: int}
     */
    private function getPresenceSummary(User $currentUser): array
    {
        $cutoff = now()->subSeconds(LiveChatSettingService::ONLINE_THRESHOLD_SECONDS);

        $onlineCount = User::query()
            ->where('id', '!=', $currentUser->id)
            ->where(fn ($q) => $q->whereNull('status_pegawai_aktif')->orWhere('status_pegawai_aktif', '!=', 'Nonaktif'))
            ->where('last_seen_at', '>=', $cutoff)
            ->count();

        $unreadDmTotal = ChatMessage::query()
            ->where('recipient_id', $currentUser->id)
            ->whereNull('read_at')
            ->count();

        return [
            'online_count' => $onlineCount,
            'unread_dm_total' => $unreadDmTotal,
        ];
    }

    /**
     * Get recent chat messages history (public room or 1-on-1 personal thread with ?peer_id).
     */
    public function index(Request $request, LiveChatSettingService $chatSettings): JsonResponse
    {
        $cfg = $chatSettings->getSettings();
        $user = $request->user();

        if (! $chatSettings->canViewWidget($user, $cfg)) {
            return response()->json([
                'status' => 'disabled',
                'message' => 'Fitur Live Chat sedang dinonaktifkan oleh Administrator.',
                'data' => [],
                'settings' => $chatSettings->forClient($user),
            ], 403);
        }

        $chatSettings->touchUserPresence($user);
        $limit = (int) ($cfg['history_limit'] ?? 50);
        $peerId = $request->integer('peer_id');
        $peerPayload = null;

        if ($peerId > 0) {
            if (! (bool) ($cfg['allow_personal_chat'] ?? true)) {
                return response()->json([
                    'status' => 'disabled',
                    'message' => 'Fitur Chat Personal sedang dinonaktifkan oleh Administrator.',
                    'data' => [],
                    'settings' => $chatSettings->forClient($user),
                ], 403);
            }

            if ($peerId === (int) $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak dapat membuka percakapan personal dengan akun sendiri.',
                ], 422);
            }

            $peer = User::query()->findOrFail($peerId);

            // Mark incoming DMs from this peer as read
            ChatMessage::query()
                ->where('user_id', $peer->id)
                ->where('recipient_id', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            $messages = ChatMessage::query()
                ->directBetween((int) $user->id, (int) $peer->id)
                ->latest()
                ->take($limit)
                ->get()
                ->reverse()
                ->values();

            $presence = $this->formatPresence($peer->last_seen_at);
            $peerPayload = [
                'id' => $peer->id,
                'name' => $peer->name,
                'jabatan' => $peer->jabatan,
                'tim_kerja' => $peer->tim_kerja,
                'lokasi_penempatan' => $peer->lokasi_penempatan,
                'avatar_url' => $peer->avatar_url,
                ...$presence,
            ];
        } else {
            $messages = ChatMessage::query()
                ->publicRoom()
                ->latest()
                ->take($limit)
                ->get()
                ->reverse()
                ->values();
        }

        $summary = $this->getPresenceSummary($user);

        return response()->json([
            'status' => 'success',
            'data' => $messages->map(fn (ChatMessage $msg) => $this->serializeMessage($msg)),
            'peer' => $peerPayload,
            'online_count' => $summary['online_count'],
            'unread_dm_total' => $summary['unread_dm_total'],
            'settings' => $chatSettings->forClient($user),
        ]);
    }

    /**
     * Return active staff contacts sorted by unread DMs and real-time online status.
     */
    public function contacts(Request $request, LiveChatSettingService $chatSettings): JsonResponse
    {
        $cfg = $chatSettings->getSettings();
        $user = $request->user();

        if (! $chatSettings->canViewWidget($user, $cfg)) {
            return response()->json([
                'status' => 'disabled',
                'message' => 'Fitur Live Chat sedang dinonaktifkan oleh Administrator.',
                'contacts' => [],
            ], 403);
        }

        $chatSettings->touchUserPresence($user);
        $showOnline = (bool) ($cfg['show_online_users'] ?? true);
        $allowPersonal = (bool) ($cfg['allow_personal_chat'] ?? true);

        if (! $showOnline && ! $allowPersonal) {
            return response()->json([
                'status' => 'success',
                'online_count' => 0,
                'unread_dm_total' => 0,
                'contacts' => [],
                'settings' => $chatSettings->forClient($user),
            ]);
        }

        $unreadBySender = $allowPersonal
            ? ChatMessage::query()
                ->where('recipient_id', $user->id)
                ->whereNull('read_at')
                ->selectRaw('user_id, COUNT(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id')
                ->all()
            : [];

        $latestDmByPeer = [];
        if ($allowPersonal) {
            $recentDms = ChatMessage::query()
                ->whereNotNull('recipient_id')
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('recipient_id', $user->id))
                ->latest()
                ->take(400)
                ->get(['id', 'user_id', 'recipient_id', 'message', 'created_at']);

            foreach ($recentDms as $dm) {
                $peerId = (int) $dm->user_id === (int) $user->id
                    ? (int) $dm->recipient_id
                    : (int) $dm->user_id;

                if (! isset($latestDmByPeer[$peerId])) {
                    $latestDmByPeer[$peerId] = [
                        'message' => $dm->message,
                        'from_me' => (int) $dm->user_id === (int) $user->id,
                        'created_at' => $dm->created_at->format('H:i'),
                        'ts' => $dm->created_at->timestamp,
                    ];
                }
            }
        }

        $users = User::query()
            ->where('id', '!=', $user->id)
            ->where(fn ($q) => $q->whereNull('status_pegawai_aktif')->orWhere('status_pegawai_aktif', '!=', 'Nonaktif'))
            ->get(['id', 'name', 'jabatan', 'tim_kerja', 'lokasi_penempatan', 'avatar', 'last_seen_at']);

        $onlineCount = 0;
        $unreadTotal = 0;

        $contacts = $users->map(function (User $u) use ($showOnline, $unreadBySender, $latestDmByPeer, &$onlineCount, &$unreadTotal) {
            $presence = $showOnline
                ? $this->formatPresence($u->last_seen_at)
                : ['status' => 'offline', 'is_online' => false, 'last_seen_label' => '', 'last_seen_ts' => 0];

            if ($presence['is_online']) {
                $onlineCount++;
            }

            $unread = (int) ($unreadBySender[$u->id] ?? 0);
            $unreadTotal += $unread;
            $lastDm = $latestDmByPeer[$u->id] ?? null;

            return [
                'id' => $u->id,
                'name' => $u->name,
                'jabatan' => $u->jabatan,
                'tim_kerja' => $u->tim_kerja,
                'lokasi_penempatan' => $u->lokasi_penempatan,
                'avatar_url' => $u->avatar_url,
                'status' => $presence['status'],
                'is_online' => $presence['is_online'],
                'last_seen_label' => $presence['last_seen_label'],
                'last_seen_ts' => $presence['last_seen_ts'],
                'unread_count' => $unread,
                'last_message' => $lastDm['message'] ?? null,
                'last_message_from_me' => $lastDm['from_me'] ?? false,
                'last_message_at' => $lastDm['created_at'] ?? null,
                'last_message_ts' => $lastDm['ts'] ?? 0,
            ];
        })->sort(function (array $a, array $b): int {
            if (($b['unread_count'] > 0) !== ($a['unread_count'] > 0)) {
                return ($b['unread_count'] > 0) <=> ($a['unread_count'] > 0);
            }
            if ($b['is_online'] !== $a['is_online']) {
                return $b['is_online'] <=> $a['is_online'];
            }
            if ($b['last_message_ts'] !== $a['last_message_ts']) {
                return $b['last_message_ts'] <=> $a['last_message_ts'];
            }
            if ($b['last_seen_ts'] !== $a['last_seen_ts']) {
                return $b['last_seen_ts'] <=> $a['last_seen_ts'];
            }

            return strcasecmp((string) $a['name'], (string) $b['name']);
        })->values()->all();

        return response()->json([
            'status' => 'success',
            'online_count' => $onlineCount,
            'unread_dm_total' => $unreadTotal,
            'contacts' => $contacts,
            'settings' => $chatSettings->forClient($user),
        ]);
    }

    /**
     * Lightweight presence heartbeat returning current online count and unread DM total.
     */
    public function heartbeat(Request $request, LiveChatSettingService $chatSettings): JsonResponse
    {
        $cfg = $chatSettings->getSettings();
        $user = $request->user();

        $chatSettings->touchUserPresence($user, true);

        if (! $chatSettings->canViewWidget($user, $cfg)) {
            return response()->json([
                'status' => 'disabled',
                'online_count' => 0,
                'unread_dm_total' => 0,
                'settings' => $chatSettings->forClient($user),
            ], 403);
        }

        $summary = $this->getPresenceSummary($user);

        return response()->json([
            'status' => 'success',
            'online_count' => $summary['online_count'],
            'unread_dm_total' => $summary['unread_dm_total'],
            'settings' => $chatSettings->forClient($user),
        ]);
    }

    /**
     * Store and broadcast a new chat message (public room or 1-on-1 personal message).
     */
    public function send(Request $request, LiveChatSettingService $chatSettings): JsonResponse
    {
        $cfg = $chatSettings->getSettings();
        $user = $request->user();

        if (! (bool) ($cfg['enabled'] ?? true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur Live Chat sedang dinonaktifkan oleh Administrator.',
            ], 403);
        }

        if (! $chatSettings->canUserSend($user, $cfg)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengiriman pesan pada Live Chat dibatasi oleh Administrator.',
            ], 403);
        }

        $maxLength = (int) ($cfg['max_message_length'] ?? 1000);
        $validated = $request->validate([
            'message' => ['required', 'string', "max:{$maxLength}"],
            'recipient_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $recipientId = isset($validated['recipient_id']) ? (int) $validated['recipient_id'] : null;

        if ($recipientId !== null) {
            if (! (bool) ($cfg['allow_personal_chat'] ?? true)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Fitur Chat Personal sedang dinonaktifkan oleh Administrator.',
                ], 403);
            }

            if ($recipientId === (int) $user?->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak dapat mengirim chat personal ke diri sendiri.',
                ], 422);
            }
        }

        $chatSettings->touchUserPresence($user);

        $message = ChatMessage::create([
            'user_id' => $user?->id,
            'recipient_id' => $recipientId,
            'user_name' => $user?->name ?? 'Pengguna',
            'user_avatar' => $user?->avatar_url ?? 'https://ui-avatars.com/api/?name=User&background=6366f1&color=fff',
            'message' => trim((string) $validated['message']),
        ]);

        // Broadcast to Reverb WebSocket channel with safe fallback
        try {
            broadcast(new ChatMessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            Log::warning('[Reverb Broadcast] Server Reverb belum aktif: '.$e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => $this->serializeMessage($message),
        ]);
    }

    /**
     * Delete a single chat message (Admin / Super Admin moderation).
     */
    public function destroy(Request $request, ChatMessage $chatMessage, LiveChatSettingService $chatSettings): JsonResponse
    {
        if (! $chatSettings->canManage($request->user())) {
            abort(403, 'Hanya Admin atau Super Admin yang dapat menghapus pesan Live Chat.');
        }

        $deletedId = $chatMessage->id;
        $chatMessage->delete();

        return response()->json([
            'status' => 'success',
            'deleted_id' => $deletedId,
        ]);
    }

    /**
     * Update global Live Chat feature configuration.
     */
    public function updateSettings(Request $request, LiveChatSettingService $chatSettings): RedirectResponse|JsonResponse
    {
        if (! $chatSettings->canManage($request->user())) {
            abort(403, 'Akses Ditolak: Pengaturan Live Chat hanya dapat diubah oleh Administrator.');
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'allow_send' => ['required', 'boolean'],
            'allow_personal_chat' => ['sometimes', 'boolean'],
            'show_online_users' => ['sometimes', 'boolean'],
            'allowed_roles' => ['nullable', 'array'],
            'allowed_roles.*' => ['string', 'max:80'],
            'title' => ['required', 'string', 'max:80'],
            'channel_label' => ['required', 'string', 'max:50'],
            'welcome_title' => ['required', 'string', 'max:100'],
            'welcome_message' => ['required', 'string', 'max:300'],
            'history_limit' => ['required', 'integer', 'min:10', 'max:200'],
            'max_message_length' => ['required', 'integer', 'min:100', 'max:2000'],
            'polling_interval_sec' => ['required', 'integer', 'min:3', 'max:60'],
            'show_timestamps' => ['required', 'boolean'],
            'sound_default_enabled' => ['required', 'boolean'],
        ]);

        $updated = $chatSettings->updateSettings($validated, $request->user());

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'settings' => $updated,
            ]);
        }

        return back()->with('success', 'Pengaturan fitur Live Chat berhasil diperbarui.');
    }

    /**
     * Reset global Live Chat configuration back to defaults.
     */
    public function resetSettings(Request $request, LiveChatSettingService $chatSettings): RedirectResponse|JsonResponse
    {
        if (! $chatSettings->canManage($request->user())) {
            abort(403, 'Akses Ditolak: Pengaturan Live Chat hanya dapat di-reset oleh Administrator.');
        }

        $reset = $chatSettings->resetToDefaults($request->user());

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'settings' => $reset,
            ]);
        }

        return back()->with('success', 'Pengaturan Live Chat berhasil dikembalikan ke default.');
    }

    /**
     * Clear stored Live Chat messages (all, public room only, or personal DMs only).
     */
    public function clearHistory(Request $request, LiveChatSettingService $chatSettings): RedirectResponse|JsonResponse
    {
        if (! $chatSettings->canManage($request->user())) {
            abort(403, 'Akses Ditolak: Hanya Administrator yang dapat membersihkan riwayat Live Chat.');
        }

        $scope = (string) $request->input('scope', 'all');
        $query = ChatMessage::query();
        if ($scope === 'public') {
            $query->publicRoom();
        } elseif ($scope === 'personal') {
            $query->whereNotNull('recipient_id');
        }

        $deletedCount = $query->delete();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'deleted_count' => $deletedCount,
            ]);
        }

        return back()->with('success', "Riwayat Live Chat ({$deletedCount} pesan) berhasil dibersihkan.");
    }
}
