<?php

namespace Tests\Feature;

use App\Events\ChatMessageSent;
use App\Models\ChatMessage;
use App\Models\User;
use App\Services\LiveChatSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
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
}
