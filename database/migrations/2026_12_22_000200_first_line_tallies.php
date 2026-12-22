<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** First Lines (/first-lines/): how many players solved each day's puzzle in 1 to 5 guesses, or not at all (6). Totals only: no person, no address. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('first_line_tallies', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('puzzle');          // the puzzle's number
            $t->unsignedTinyInteger('guesses');     // 1–5, or 6 = not solved
            $t->unsignedInteger('n')->default(0);
            $t->unique(['puzzle', 'guesses']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('first_line_tallies');
    }
};
