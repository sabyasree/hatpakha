<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * D399 (owner, 2026-12-09: "add a checkbox ... to agree to privacy policy, all existing accounts need to do yes
 * automatically"): when an account said yes to the terms and the privacy policy. Every account that exists today
 * is marked yes now, at the time of this change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('terms_accepted_at')->nullable());
        DB::table('users')->whereNull('terms_accepted_at')->update(['terms_accepted_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('terms_accepted_at'));
    }
};
