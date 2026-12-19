<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D450: how many browsers opened, started, finished and shared each game each day, guests and members apart. Totals only: no person, no address. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_counts', function (Blueprint $t) {
            $t->id();
            $t->date('day');                 // the Kolkata date
            $t->string('game', 16);          // shobdo | dhadha | … | piece (the riddle under a piece)
            $t->string('event', 8);          // open | start | finish | share | tap
            $t->boolean('member');           // signed in or not, as the page said
            $t->unsignedInteger('n')->default(0);
            $t->unique(['day', 'game', 'event', 'member']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_counts');
    }
};
