<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('chat_messages', 'sticker_code')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->string('sticker_code', 60)->nullable()->after('message');
                $table->string('attachment_path')->nullable()->after('sticker_code');
                $table->string('attachment_name')->nullable()->after('attachment_path');
                $table->string('attachment_mime', 120)->nullable()->after('attachment_name');
                $table->unsignedInteger('attachment_size')->nullable()->after('attachment_mime');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('chat_messages', 'sticker_code')) {
            Schema::table('chat_messages', function (Blueprint $table) {
                $table->dropColumn([
                    'sticker_code',
                    'attachment_path',
                    'attachment_name',
                    'attachment_mime',
                    'attachment_size',
                ]);
            });
        }
    }
};
