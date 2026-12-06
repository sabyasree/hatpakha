<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// D391: a marketing post's copy on the Hatpakha Telegram channel: Telegram's message id, when, or why it was refused.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->string('tg_message_id', 40)->nullable();
            $table->timestamp('tg_posted_at')->nullable();
            $table->string('tg_error', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->dropColumn(['tg_message_id', 'tg_posted_at', 'tg_error']);
        });
    }
};
