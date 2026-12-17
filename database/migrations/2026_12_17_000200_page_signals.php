<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D439 (owner, 2026-12-17: "what about other pages like janun?"): the pages that are not pieces (জেনে রাখুন, tools, the
 * calendar, lists, the home page) get the same totals as pieces: visits a day by kind of source, how far readers get on
 * the long ones, and a yes/no "did this page help?" on reference pages and tools. Totals per address; never who.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_stats', function (Blueprint $t) {
            $path = $t->string('path', 160);
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $path->collation('utf8mb4_bin');   // an address is compared letter for letter (CLAUDE.md §6b)
            }
            $t->date('day');
            $t->string('kind', 20)->default('other');   // App\Support\Analytics::group: reference, tool, list, home …
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('search')->default(0);
            $t->unsignedInteger('social')->default(0);
            $t->unsignedInteger('internal')->default(0);
            $t->unsignedInteger('reads')->default(0);
            $t->unsignedInteger('q25')->default(0);
            $t->unsignedInteger('q50')->default(0);
            $t->unsignedInteger('q75')->default(0);
            $t->unsignedInteger('q100')->default(0);
            $t->primary(['path', 'day']);
            $t->index('day');
        });

        Schema::table('feedback_answers', function (Blueprint $t) {
            $t->string('path', 160)->nullable();   // "did this page help?": the page's address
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
        Schema::table('feedback_answers', fn (Blueprint $t) => $t->dropColumn('path'));
        Schema::dropIfExists('page_stats');
    }
};
