<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// D342: a marketing post's LinkedIn copy: its id once posted, or why LinkedIn refused it.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->string('li_post_id', 120)->nullable();
            $table->string('li_error', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table) {
            $table->dropColumn(['li_post_id', 'li_error']);
        });
    }
};
