<?php

namespace Tests\Feature;

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\LiveChatSettingService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private ?string $settingsBackup = null;

    private string $settingsPath = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->settingsPath = app(LiveChatSettingService::class)->storagePath();
        $this->settingsBackup = is_file($this->settingsPath) ? (string) file_get_contents($this->settingsPath) : null;
        if (is_file($this->settingsPath)) {
            @unlink($this->settingsPath);
        }
        Cache::forget(LiveChatSettingService::CACHE_KEY);
    }

    protected function tearDown(): void
    {
        if ($this->settingsBackup !== null) {
            @file_put_contents($this->settingsPath, $this->settingsBackup);
        } elseif (is_file($this->settingsPath)) {
            @unlink($this->settingsPath);
        }
        Cache::forget(LiveChatSettingService::CACHE_KEY);
        parent::tearDown();
    }

    public function test_unauthenticated_user_cannot_access_chat(): void
    {
        $response = $this->getJson('/chat/messages');
        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_fetch_chat_history(): void
    {
        $user = User::factory()->create();

        ChatMessage::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_avatar' => 'https://ui-avatars.com/api/?name=Test',
            'message' => 'Pesan pengujian real-time',
        ]);

        $response = $this->actingAs($user)->getJson('/chat/messages');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    '*' => [
                        'id',
                        'user_id',
                        'user_name',
                        'user_avatar',
                        'message',
                        'created_at',
                    ],
                ],
                'settings' => [
                    'enabled',
                    'allow_send',
                    'title',
                    'history_limit',
                    'max_message_length',
                    'can_view',
                    'can_send',
                    'can_moderate',
                ],
            ])
            ->assertJsonFragment([
                'message' => 'Pesan pengujian real-time',
            ]);
    }

    public function test_authenticated_user_can_send_chat_message_and_broadcast_event(): void
    {
        Event::fake([ChatMessageSent::class]);

        $user = User::factory()->create([
            'name' => 'Developer Hybrid',
        ]);

        $payload = [
            'message' => 'Halo Reverb WebSocket!',
        ];

        $response = $this->actingAs($user)->postJson('/chat/messages', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => [
                    'user_id' => $user->id,
                    'user_name' => 'Developer Hybrid',
                    'message' => 'Halo Reverb WebSocket!',
                ],
            ]);

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $user->id,
            'message' => 'Halo Reverb WebSocket!',
        ]);

        Event::assertDispatched(ChatMessageSent::class, function ($event) {
            $channels = $event->broadcastOn();

            return $event->chatMessage->message === 'Halo Reverb WebSocket!'
                && $event->broadcastAs() === 'chat.message'
                && count($channels) === 1
                && $channels[0]->name === 'chat-channel';
        });
    }

    public function test_sending_empty_chat_message_fails_validation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/chat/messages', [
            'message' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    }

    public function test_staff_user_can_send_chat_message(): void
    {
        Event::fake([ChatMessageSent::class]);

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $staff = User::where('email', 'staff@hybrid.local')->first();
        $this->assertNotNull($staff);
        $this->assertTrue($staff->hasRole('Staff'));
        $this->assertTrue($staff->hasPermissionTo('send chat'));

        $response = $this->actingAs($staff)->postJson('/chat/messages', [
            'message' => 'Halo dari Staff Operator!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'message' => [
                    'user_id' => $staff->id,
                    'user_name' => $staff->name,
                    'message' => 'Halo dari Staff Operator!',
                ],
            ]);

        $this->assertDatabaseHas('chat_messages', [
            'user_id' => $staff->id,
            'message' => 'Halo dari Staff Operator!',
        ]);
    }

    public function test_admin_can_update_and_reset_live_chat_settings(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $res = $this->actingAs($admin)->putJson('/manajemen-user/live-chat/settings', [
            'enabled' => true,
            'allow_send' => true,
            'allowed_roles' => ['Staff'],
            'title' => 'Ruang Koordinasi KLB',
            'channel_label' => 'klb-ops',
            'welcome_title' => 'Siaga Karantina',
            'welcome_message' => 'Laporkan temuan segera.',
            'history_limit' => 25,
            'max_message_length' => 150,
            'polling_interval_sec' => 10,
            'show_timestamps' => false,
            'sound_default_enabled' => false,
        ]);

        $res->assertOk()
            ->assertJsonPath('settings.title', 'Ruang Koordinasi KLB')
            ->assertJsonPath('settings.max_message_length', 150)
            ->assertJsonPath('settings.show_timestamps', false);

        // Enforce custom max_message_length (150)
        $tooLong = str_repeat('A', 151);
        $this->actingAs($admin)
            ->postJson('/chat/messages', ['message' => $tooLong])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);

        // Reset back to defaults
        $resetRes = $this->actingAs($admin)->postJson('/manajemen-user/live-chat/settings/reset');
        $resetRes->assertOk()
            ->assertJsonPath('settings.title', 'Komunikasi Wilker BKK')
            ->assertJsonPath('settings.max_message_length', 1000);
    }

    public function test_non_admin_cannot_modify_settings_or_moderate_messages(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $staff = User::where('email', 'staff@hybrid.local')->firstOrFail();

        $msg = ChatMessage::create([
            'user_id' => $staff->id,
            'user_name' => $staff->name,
            'message' => 'Pesan untuk uji moderasi',
        ]);

        $this->actingAs($staff)
            ->putJson('/manajemen-user/live-chat/settings', ['enabled' => false])
            ->assertStatus(403);

        $this->actingAs($staff)
            ->deleteJson("/chat/messages/{$msg->id}")
            ->assertStatus(403);

        $this->actingAs($staff)
            ->deleteJson('/manajemen-user/live-chat/history')
            ->assertStatus(403);
    }

    public function test_disabled_and_restricted_modes_enforce_access_rules(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $staff = User::where('email', 'staff@hybrid.local')->firstOrFail();

        // 1. Broadcast / read-only mode (allow_send: false)
        $this->actingAs($admin)->putJson('/manajemen-user/live-chat/settings', [
            'enabled' => true,
            'allow_send' => false,
            'allowed_roles' => [],
            'title' => 'Komunikasi Wilker BKK',
            'channel_label' => 'chat-channel',
            'welcome_title' => 'Koordinasi Induk & 6 Wilker BKK',
            'welcome_message' => 'Mode pengumuman resmi.',
            'history_limit' => 50,
            'max_message_length' => 1000,
            'polling_interval_sec' => 4,
            'show_timestamps' => true,
            'sound_default_enabled' => true,
        ])->assertOk();

        $this->actingAs($staff)
            ->postJson('/chat/messages', ['message' => 'Coba kirim saat siaran'])
            ->assertStatus(403);

        $this->actingAs($admin)
            ->postJson('/chat/messages', ['message' => 'Pengumuman resmi admin'])
            ->assertOk();

        // 2. Completely disabled mode (enabled: false)
        $this->actingAs($admin)->putJson('/manajemen-user/live-chat/settings', [
            'enabled' => false,
            'allow_send' => true,
            'allowed_roles' => [],
            'title' => 'Komunikasi Wilker BKK',
            'channel_label' => 'chat-channel',
            'welcome_title' => 'Koordinasi Induk & 6 Wilker BKK',
            'welcome_message' => 'Nonaktif.',
            'history_limit' => 50,
            'max_message_length' => 1000,
            'polling_interval_sec' => 4,
            'show_timestamps' => true,
            'sound_default_enabled' => true,
        ])->assertOk();

        $this->actingAs($staff)->getJson('/chat/messages')->assertStatus(403);
        $this->actingAs($staff)->postJson('/chat/messages', ['message' => 'Blocked'])->assertStatus(403);
    }

    public function test_admin_can_delete_single_message_and_clear_history(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $m1 = ChatMessage::create(['user_id' => $admin->id, 'user_name' => $admin->name, 'message' => 'Pesan 1']);
        $m2 = ChatMessage::create(['user_id' => $admin->id, 'user_name' => $admin->name, 'message' => 'Pesan 2']);

        $this->actingAs($admin)
            ->deleteJson("/chat/messages/{$m1->id}")
            ->assertOk()
            ->assertJson(['status' => 'success', 'deleted_id' => $m1->id]);

        $this->assertDatabaseMissing('chat_messages', ['id' => $m1->id]);
        $this->assertDatabaseHas('chat_messages', ['id' => $m2->id]);

        $this->actingAs($admin)
            ->deleteJson('/manajemen-user/live-chat/history')
            ->assertOk()
            ->assertJson(['status' => 'success', 'deleted_count' => 1]);

        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_contacts_endpoint_lists_active_users_with_online_status_and_unread_dms(): void
    {
        $me = User::factory()->create(['name' => 'Petugas Utama']);
        $onlinePeer = User::factory()->create([
            'name' => 'Dr. Online Kertajati',
            'lokasi_penempatan' => 'Wilker Kertajati',
            'last_seen_at' => now()->subSeconds(20),
        ]);
        $offlinePeer = User::factory()->create([
            'name' => 'Petugas Offline',
            'last_seen_at' => now()->subHours(2),
        ]);
        $inactivePeer = User::factory()->create([
            'name' => 'Pegawai Nonaktif',
            'status_pegawai_aktif' => 'Nonaktif',
            'last_seen_at' => now(),
        ]);

        ChatMessage::create([
            'user_id' => $onlinePeer->id,
            'recipient_id' => $me->id,
            'user_name' => $onlinePeer->name,
            'message' => 'Mohon cek manifest pesawat',
        ]);

        $res = $this->actingAs($me)->getJson('/chat/contacts');
        $res->assertOk()
            ->assertJsonPath('online_count', 1)
            ->assertJsonPath('unread_dm_total', 1);

        $contacts = collect($res->json('contacts'));
        $this->assertNull($contacts->firstWhere('id', $inactivePeer->id));

        $first = $contacts->first();
        $this->assertSame($onlinePeer->id, $first['id']);
        $this->assertTrue($first['is_online']);
        $this->assertSame('online', $first['status']);
        $this->assertSame(1, $first['unread_count']);
        $this->assertSame('Mohon cek manifest pesawat', $first['last_message']);

        $off = $contacts->firstWhere('id', $offlinePeer->id);
        $this->assertFalse($off['is_online']);
        $this->assertSame('offline', $off['status']);
    }

    public function test_personal_direct_messages_are_isolated_from_public_room_and_mark_read(): void
    {
        Event::fake([ChatMessageSent::class]);

        $sender = User::factory()->create(['name' => 'Pengirim DM']);
        $recipient = User::factory()->create(['name' => 'Penerima DM']);
        $bystander = User::factory()->create(['name' => 'Petugas Lain']);

        // Send personal DM to recipient
        $dmRes = $this->actingAs($sender)->postJson('/chat/messages', [
            'message' => 'Koordinasi rahasia kapal',
            'recipient_id' => $recipient->id,
        ]);
        $dmRes->assertOk()
            ->assertJsonPath('message.recipient_id', $recipient->id)
            ->assertJsonPath('message.message', 'Koordinasi rahasia kapal');

        Event::assertDispatched(ChatMessageSent::class, function (ChatMessageSent $event) use ($recipient) {
            $channels = $event->broadcastOn();

            return count($channels) === 1
                && $channels[0] instanceof PrivateChannel
                && $channels[0]->name === 'private-App.Models.User.'.$recipient->id;
        });

        // Send public room message
        ChatMessage::create([
            'user_id' => $bystander->id,
            'recipient_id' => null,
            'user_name' => $bystander->name,
            'message' => 'Pesan umum semua wilker',
        ]);

        // Public room must not leak DM
        $publicRes = $this->actingAs($bystander)->getJson('/chat/messages');
        $publicRes->assertOk();
        $publicTexts = collect($publicRes->json('data'))->pluck('message')->all();
        $this->assertSame(['Pesan umum semua wilker'], $publicTexts);

        // Bystander opening thread with sender sees zero DMs between sender & recipient
        $bystanderThread = $this->actingAs($bystander)->getJson("/chat/messages?peer_id={$sender->id}");
        $bystanderThread->assertOk();
        $this->assertCount(0, $bystanderThread->json('data'));

        // Recipient opens DM thread -> gets DM and marks read_at
        $recipientThread = $this->actingAs($recipient)->getJson("/chat/messages?peer_id={$sender->id}");
        $recipientThread->assertOk()
            ->assertJsonPath('unread_dm_total', 0);
        $this->assertCount(1, $recipientThread->json('data'));
        $this->assertNotNull(ChatMessage::where('recipient_id', $recipient->id)->first()?->read_at);
    }

    public function test_heartbeat_and_personal_chat_restrictions(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $staff = User::where('email', 'staff@hybrid.local')->firstOrFail();

        $this->actingAs($staff)->postJson('/chat/heartbeat')
            ->assertOk()
            ->assertJsonStructure(['status', 'online_count', 'unread_dm_total', 'settings']);
        $this->assertNotNull($staff->fresh()->last_seen_at);

        // Cannot DM self
        $this->actingAs($staff)->postJson('/chat/messages', [
            'message' => 'Halo diri sendiri',
            'recipient_id' => $staff->id,
        ])->assertStatus(422);

        // Disable personal chat from admin settings
        $this->actingAs($admin)->putJson('/manajemen-user/live-chat/settings', [
            'enabled' => true,
            'allow_send' => true,
            'allow_personal_chat' => false,
            'show_online_users' => true,
            'allowed_roles' => [],
            'title' => 'Komunikasi Wilker BKK',
            'channel_label' => 'chat-channel',
            'welcome_title' => 'Koordinasi Induk & 6 Wilker BKK',
            'welcome_message' => 'Public only.',
            'history_limit' => 50,
            'max_message_length' => 1000,
            'polling_interval_sec' => 4,
            'show_timestamps' => true,
            'sound_default_enabled' => true,
        ])->assertOk();

        $this->actingAs($staff)->getJson("/chat/messages?peer_id={$admin->id}")->assertStatus(403);
        $this->actingAs($staff)->postJson('/chat/messages', [
            'message' => 'Coba DM saat dimatikan',
            'recipient_id' => $admin->id,
        ])->assertStatus(403);

        // Public chat still works
        $this->actingAs($staff)->postJson('/chat/messages', [
            'message' => 'Pesan grup tetap bisa',
        ])->assertOk();
    }

    public function test_user_can_upload_attachment_with_dm_privacy_and_cleanup(): void
    {
        Storage::fake('public');
        Event::fake([ChatMessageSent::class]);

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $sender = User::factory()->create(['name' => 'Pengirim File']);
        $recipient = User::factory()->create(['name' => 'Penerima File']);
        $outsider = User::factory()->create(['name' => 'Pihak Luar']);

        $file = UploadedFile::fake()->create('manifest-kapal.pdf', 120, 'application/pdf');

        $res = $this->actingAs($sender)->post('/chat/messages', [
            'message' => 'Terlampir manifest kapal',
            'recipient_id' => $recipient->id,
            'attachment' => $file,
        ], ['Accept' => 'application/json']);

        $res->assertOk()
            ->assertJsonPath('message.attachment.name', 'manifest-kapal.pdf')
            ->assertJsonPath('message.attachment.is_image', false);

        $msgId = $res->json('message.id');
        $storedPath = ChatMessage::findOrFail($msgId)->attachment_path;
        Storage::disk('public')->assertExists($storedPath);

        // Recipient can download; outsider cannot
        $this->actingAs($recipient)->get("/chat/messages/{$msgId}/attachment")->assertOk();
        $this->actingAs($outsider)->get("/chat/messages/{$msgId}/attachment")->assertStatus(403);

        // Admin delete cleans up stored file
        $this->actingAs($admin)->deleteJson("/chat/messages/{$msgId}")->assertOk();
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_user_can_send_sticker_and_admin_toggles_restrict_stickers_or_uploads(): void
    {
        Storage::fake('public');
        Event::fake([ChatMessageSent::class]);

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $staff = User::where('email', 'staff@hybrid.local')->firstOrFail();

        $res = $this->actingAs($staff)->postJson('/chat/messages', [
            'sticker_code' => 'siap-laksana',
        ]);

        $res->assertOk()
            ->assertJsonPath('message.sticker_code', 'siap-laksana')
            ->assertJsonPath('message.message', '');

        // Unknown sticker rejected
        $this->actingAs($staff)->postJson('/chat/messages', [
            'sticker_code' => 'sticker-tidak-valid',
        ])->assertStatus(422);

        // Disable stickers & attachments via admin settings
        $this->actingAs($admin)->putJson('/manajemen-user/live-chat/settings', [
            'enabled' => true,
            'allow_send' => true,
            'allow_personal_chat' => true,
            'show_online_users' => true,
            'allow_attachments' => false,
            'allow_stickers' => false,
            'allowed_roles' => [],
            'title' => 'Komunikasi Wilker BKK',
            'channel_label' => 'chat-channel',
            'welcome_title' => 'Koordinasi Induk & 6 Wilker BKK',
            'welcome_message' => 'Restricted.',
            'history_limit' => 50,
            'max_message_length' => 1000,
            'max_attachment_mb' => 5,
            'polling_interval_sec' => 4,
            'show_timestamps' => true,
            'sound_default_enabled' => true,
        ])->assertOk();

        $this->actingAs($staff)->postJson('/chat/messages', [
            'sticker_code' => 'siap-laksana',
        ])->assertStatus(403);

        $this->actingAs($staff)->post('/chat/messages', [
            'attachment' => UploadedFile::fake()->image('foto.png'),
        ], ['Accept' => 'application/json'])->assertStatus(403);
    }
}
