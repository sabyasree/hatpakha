<?php

use Illuminate\Database\Migrations\Migration;

/**
 * D511 (owner, 2026-12-26: "For the printable downloads right now email is optional, make those mandatory"): the
 * privacy policy says that an e-mail address is asked before the first print or download of a printable page.
 * Refreshes the page from database/content/pages/privacy-policy.html, unless it was edited in /desk. No table changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = \App\Models\Page::where('slug', 'privacy-policy')->first();
        $revised = \App\Console\Commands\ImportWordPress::revisedPage('privacy-policy');
        if ($page && $revised && ! $page->edited_in_desk_at) {
            $page->update(['body_html' => $revised['body']]);
        }
    }

    public function down(): void
    {
        // the words stay
    }
};
