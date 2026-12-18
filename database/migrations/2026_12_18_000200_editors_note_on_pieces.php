<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** D442: a short note by the editor under a piece ("why this piece"): the approved words, and a draft waiting for the owner. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->string('why_note', 500)->nullable();
            $t->string('why_draft', 500)->nullable();
            $t->timestamp('why_note_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->dropColumn(['why_note', 'why_draft', 'why_note_at']);
        });
    }
};
