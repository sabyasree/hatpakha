<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D417: a reel that went to the YouTube channel keeps its video id (or the reason it did not go). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->string('yt_video_id', 40)->nullable();
            $table->string('yt_error', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->dropColumn(['yt_video_id', 'yt_error']);
        });
    }
};
