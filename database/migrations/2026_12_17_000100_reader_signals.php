<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D438 (owner, 2026-12-17: "how to get feedback from the users … how they feel, what they want more, what is not good"):
 * what readers tell us without a form. Totals only; nothing here names a reader (no cookie, no IP, no account), except a
 * writer's own answer about sending a piece, which is theirs.
 */
return new class extends Migration
{
    public function up(): void
    {
        // How far readers get in a piece, and what happens at the sign-in box: a daily total per piece.
        Schema::create('read_stats', function (Blueprint $t) {
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->unsignedInteger('reads')->default(0);       // readers whose furthest point we heard
            $t->unsignedInteger('q25')->default(0);         // … who got a quarter through, half, three quarters, to the end
            $t->unsignedInteger('q50')->default(0);
            $t->unsignedInteger('q75')->default(0);
            $t->unsignedInteger('q100')->default(0);
            $t->unsignedInteger('gate_shown')->default(0);  // guests who met the sign-in box (D436)
            $t->unsignedInteger('gate_click')->default(0);  // … and pressed one of its buttons
            $t->primary(['post_id', 'day']);
            $t->index('day');
        });

        // Searches on the site that found nothing: the words, how often, when last. Never who.
        Schema::create('search_misses', function (Blueprint $t) {
            $t->id();
            $term = $t->string('term', 120)->unique();      // folded (App\Support\BnSearch::key), so spellings of one word meet
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $term->collation('utf8mb4_bin');            // MySQL's default comparison ignores the nukta (CLAUDE.md §6b)
            }
            $t->string('shown', 120);                       // as a reader last typed it
            $t->unsignedInteger('times')->default(1);
            $t->timestamp('last_at')->nullable()->index();
        });

        // One-tap answers: why a guest did not sign in at the box ("gate"), how sending a piece went for a writer ("writer").
        Schema::create('feedback_answers', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('answer', 40);
            $t->string('note', 500)->nullable();
            $t->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();   // writers only; a guest's answer has none
            $t->timestamp('created_at')->nullable();
            $t->index(['kind', 'created_at']);
        });

        // The privacy policy says so (skips a page edited in /desk).
        $page = \App\Models\Page::where('slug', 'privacy-policy')->first();
        $revised = \App\Console\Commands\ImportWordPress::revisedPage('privacy-policy');
        if ($page && $revised && ! $page->edited_in_desk_at) {
            $page->update(['body_html' => $revised['body']]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_answers');
        Schema::dropIfExists('search_misses');
        Schema::dropIfExists('read_stats');
    }
};
