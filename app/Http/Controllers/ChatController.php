<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Services\LiveChatSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    /**
     * Get recent chat messages history along with resolved Live Chat settings.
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

        $limit = (int) ($cfg['history_limit'] ?? 50);
        $messages = ChatMessage::latest()->take($limit)->get()->reverse()->values();

        return response()->json([
            'status' => 'success',
            'data' => $messages->map(function (ChatMessage $msg) {
                return [
                    'id' => $msg->id,
                    'user_id' => $msg->user_id,
                    'user_name' => $msg->user_name,
                    'user_avatar' => $msg->user_avatar,
                    'message' => $msg->message,
                    'created_at' => $msg->created_at->format('H:i'),
                ];
            }),
            'settings' => $chatSettings->forClient($user),
        ]);
    }

    /**
     * Store and broadcast a new chat message via Reverb WebSocket.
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
        $request->validate([
            'message' => ['required', 'string', "max:{$maxLength}"],
        ]);

        $message = ChatMessage::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Pengguna',
            'user_avatar' => $user?->avatar_url ?? 'https://ui-avatars.com/api/?name=User&background=6366f1&color=fff',
            'message' => trim((string) $request->input('message')),
        ]);

        // Broadcast to Reverb WebSocket channel with safe fallback
        try {
            broadcast(new ChatMessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            Log::warning('[Reverb Broadcast] Server Reverb belum aktif: '.$e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => [
                'id' => $message->id,
                'user_id' => $message->user_id,
                'user_name' => $message->user_name,
                'user_avatar' => $message->user_avatar,
                'message' => $message->message,
                'created_at' => $message->created_at->format('H:i'),
            ],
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
     * Clear all stored Live Chat messages.
     */
    public function clearHistory(Request $request, LiveChatSettingService $chatSettings): RedirectResponse|JsonResponse
    {
        if (! $chatSettings->canManage($request->user())) {
            abort(403, 'Akses Ditolak: Hanya Administrator yang dapat membersihkan riwayat Live Chat.');
        }

        $deletedCount = ChatMessage::query()->delete();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'status' => 'success',
                'deleted_count' => $deletedCount,
            ]);
        }

        return back()->with('success', "Riwayat Live Chat ({$deletedCount} pesan) berhasil dibersihkan.");
    }
}
