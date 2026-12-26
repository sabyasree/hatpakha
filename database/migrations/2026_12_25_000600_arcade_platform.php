<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D495: the খেলাঘর's platform pieces. `arcade_stamps`: one row for a day on which a signed-in player finished the
 * day's three small tasks (the monthly stamp card; guests keep theirs in the browser). `users.arcade_welcomed_at`:
 * when a returning player closed the one-time welcome strip, so it stays closed on their other devices too.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arcade_stamps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'day']);
        });
        Schema::table('users', fn (Blueprint $t) => $t->timestamp('arcade_welcomed_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('arcade_welcomed_at'));
        Schema::dropIfExists('arcade_stamps');
    }
};
