<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// D358: a marketing post's X copy (sent through Buffer): Buffer's post id once sent, or why it was refused.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->string('x_post_id', 120)->nullable();
            $table->string('x_error', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->dropColumn(['x_post_id', 'x_error']);
        });
    }
};
