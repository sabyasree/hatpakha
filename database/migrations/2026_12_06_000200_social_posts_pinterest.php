<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// D394: pins of pieces on Pinterest, through Buffer (as X and LinkedIn, D358)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->string('pin_post_id', 60)->nullable();
            $table->string('pin_error', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->dropColumn(['pin_post_id', 'pin_error']);
        });
    }
};
