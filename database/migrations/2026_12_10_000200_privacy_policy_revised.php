<?php

use App\Console\Commands\ImportWordPress;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * D400 (owner, 2026-12-09: "This is fine. Add to privacy page, and update the terms page accordingly"): the privacy
 * policy rewritten in 16 sections. The owner approved this whole text, so it replaces the page even if it was edited
 * in /desk. The terms get three small changes; a terms page edited in /desk keeps its words and gets only those.
 */
return new class extends Migration
{
    public function up(): void
    {
        $privacy = Page::where('slug', 'privacy-policy')->first();
        $revised = ImportWordPress::revisedPage('privacy-policy');
        if ($privacy && $revised) {
            $privacy->forceFill(['body_html' => $revised['body'], 'edited_in_desk_at' => null])->save();
        }

        $terms = Page::where('slug', 'terms-conditions')->first();
        $revised = ImportWordPress::revisedPage('terms-conditions');
        if (! $terms || ! $revised || str_contains((string) $terms->body_html, '. অভিযোগ</h2>')) {
            return;
        }
        if (! $terms->edited_in_desk_at) {
            $terms->update(['body_html' => $revised['body']]);

            return;
        }
        $html = str_replace(['সর্বশেষ হালনাগাদ', '<h2>১১. শর্তে বদল'], ['সর্বশেষ সংশোধন', '<h2>১২. শর্তে বদল'], (string) $terms->body_html);
        $safe = fn (string $s) => str_replace(['\\', '$'], ['\\\\', '\\$'], $s);
        if (preg_match('~<p>অ্যাকাউন্ট খোলার সময়.*?</p>~su', $revised['body'], $m)) {
            $html = preg_replace('~(<h2>[^<]*অ্যাকাউন্ট</h2>\s*<p>.*?</p>)~su', '$1'."\n".$safe($m[0]), $html, 1);
        }
        if (preg_match('~<h2>১১\. অভিযোগ</h2>\s*<p>.*?</p>~su', $revised['body'], $m)) {
            $html = preg_replace('~(?=<h2>[^<]*শর্তে বদল)~u', $safe($m[0])."\n\n", $html, 1);
        }
        $terms->forceFill(['body_html' => $html])->save();
    }

    public function down(): void
    {
    }
};
