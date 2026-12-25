<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D494: the খেলাঘর (arcade). Scores of signed-in players only: one row per player, game and day (a daily puzzle's
 * first result; an endless game's best of the day), the player's best ever per game, and anonymous totals of games
 * started and finished (no person, no address) for "জনপ্রিয়" and "আজ N জন খেলেছেন".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arcade_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('slug', 32);
            $t->string('level', 8)->default('');   // sohoj | majhari | kothin; '' for a game without levels
            $t->date('day');                       // the Kolkata date the round began
            $t->date('week');                      // the Sunday that week began (WeeklyQuiz::week), for the weekly boards
            $t->unsignedInteger('score');
            $t->unsignedInteger('rank_score');     // the score as the boards count it: weighted by level (hard counts most)
            $t->unsignedInteger('seconds');        // as the server saw it: start to finish
            $t->unsignedSmallInteger('plays')->default(1);
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'slug', 'level', 'day']);
            $t->index(['slug', 'week', 'rank_score']);   // the week's board of a game: one indexed read
        });
        Schema::create('arcade_bests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('slug', 32);
            $t->string('level', 8)->default('');
            $t->unsignedInteger('best');
            $t->date('best_day');
            $t->unsignedInteger('plays')->default(1);
            $t->timestamps();
            $t->unique(['user_id', 'slug', 'level']);
        });
        Schema::create('arcade_plays', function (Blueprint $t) {
            $t->id();
            $t->date('day');
            $t->string('slug', 32);
            $t->string('event', 8);                // start | finish | share
            $t->unsignedInteger('n')->default(0);
            $t->unique(['day', 'slug', 'event']);
        });
        // PLAN 2 (D): one ledger of what the daily games have dealt, so a word, a question or a puzzle does not come
        // back soon in ANY game. The text is compared letter for letter (the nukta counts: ড় is not ড).
        Schema::create('arcade_used', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 8);                 // word | question | puzzle
            $t->string('game', 32);
            $t->string('level', 8)->default('');
            $t->date('day');
            $t->char('hash', 40);                  // sha1 of the item's text (NFC)
            $col = $t->string('item', 190);
            if (Schema::getConnection()->getDriverName() === 'mysql' || Schema::getConnection()->getDriverName() === 'mariadb') {
                $col->collation('utf8mb4_bin');
            }
            $t->unique(['game', 'level', 'day', 'hash']);
            $t->index(['kind', 'hash', 'day']);
        });
        // PLAN 2 (A2): a new daily game's league points sit in game_scores beside the older games', under the key
        // "{slug}" or "{slug}.s|m|k" (one per level); the column held 8 letters
        Schema::table('game_scores', fn (Blueprint $t) => $t->string('game', 40)->change());
    }

    public function down(): void
    {
        Schema::dropIfExists('arcade_used');
        Schema::dropIfExists('arcade_plays');
        Schema::dropIfExists('arcade_bests');
        Schema::dropIfExists('arcade_scores');
    }
};
