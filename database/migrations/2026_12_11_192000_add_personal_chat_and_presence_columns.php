<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('chat_messages', 'recipient_id')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->foreignId('recipient_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamp('read_at')->nullable()->after('message');
                $table->index(['recipient_id', 'read_at'], 'chat_messages_recipient_read_idx');
                $table->index(['user_id', 'recipient_id', 'created_at'], 'chat_messages_dm_thread_idx');
            });
        }

        if (! Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('last_seen_at')->nullable()->index('users_last_seen_at_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('chat_messages', 'recipient_id')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropIndex('chat_messages_recipient_read_idx');
                $table->dropIndex('chat_messages_dm_thread_idx');
                $table->dropConstrainedForeignId('recipient_id');
                $table->dropColumn('read_at');
            });
        }

        if (Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex('users_last_seen_at_idx');
                $table->dropColumn('last_seen_at');
            });
        }
    }
};
