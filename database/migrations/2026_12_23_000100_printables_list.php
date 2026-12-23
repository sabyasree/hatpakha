<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D469 (owner, 2026-12-23: the kids downloads "are just download. How to track and get the e-mail details at least";
 * "build all 4"; "one for all languages"; "separate from the normal magazine user"). Two tables:
 * printable_subscribers: the parents-and-teachers list, apart from newsletter_subscribers. An address, the page's
 * language, parent or teacher if said, and where it was given. No name, nothing about a child. A row that unsubscribes
 * stays (status unsubscribed) so the address is never mailed again.
 * print_counts: prints and downloads per page and day, totals only: no IP, cookie or identifier.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printable_subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->unique();
            $t->string('lang', 5)->default('en');                 // the language of the page where it was given
            $t->string('role', 10)->nullable();                   // parent | teacher
            $t->string('status', 12)->default('unconfirmed')->index();   // unconfirmed | subscribed | unsubscribed | bounced
            $t->string('token', 40)->unique();
            $t->string('source_kind', 5)->default('card');        // card | pack
            $t->string('source_path', 190)->nullable();
            $t->string('consent_text', 500)->nullable();          // the sentence shown beside the form
            $t->timestamp('consented_at')->nullable();
            $t->timestamp('confirm_sent_at')->nullable();
            $t->timestamp('last_mail_at')->nullable();
            $t->unsignedInteger('packs_opened')->default(0);
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'lang']);
        });

        Schema::create('print_counts', function (Blueprint $t) {
            $t->id();
            $t->date('day');
            $t->string('path', 190);
            $t->string('action', 12);
            $t->unsignedInteger('count')->default(0);
            $t->unique(['day', 'path', 'action']);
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
        Schema::dropIfExists('print_counts');
        Schema::dropIfExists('printable_subscribers');
    }
};
