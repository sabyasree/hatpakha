<?php

use App\Console\Commands\ImportWordPress;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/**
 * D398 (owner, 2026-12-09): "ছবি ও কপিরাইট" in the privacy policy and the terms. Images people upload are their
 * responsibility; only images Hatpakha makes or adds are Hatpakha's; a copyright problem means the image is removed at
 * once, without asking; anyone can report one. A page never edited in /desk is refreshed from database/content/pages;
 * a page edited there gets the section added before a fixed heading (its other words are kept).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['privacy-policy' => 'কার সঙ্গে তথ্য ভাগ হয়', 'terms-conditions' => 'দায়সীমা'] as $slug => $before) {
            $page = Page::where('slug', $slug)->first();
            $revised = ImportWordPress::revisedPage($slug);
            if (! $page || ! $revised || str_contains((string) $page->body_html, 'ছবি ও কপিরাইট')) {
                continue;
            }
            if (! $page->edited_in_desk_at) {
                $page->update(['body_html' => $revised['body']]);

                continue;
            }
            // edited in /desk: take the new section from the revised page and put it before the heading
            if (preg_match('~<h2>[^<]*ছবি ও কপিরাইট</h2>.*?(?=<h2>)~su', $revised['body'], $m)
                && preg_match('~<h2>[^<]*'.preg_quote($before, '~').'[^<]*</h2>~u', (string) $page->body_html, $h, PREG_OFFSET_CAPTURE)) {
                $html = (string) $page->body_html;
                $section = preg_replace('~<h2>[^<]*ছবি ও কপিরাইট</h2>~u', '<h2>ছবি ও কপিরাইট</h2>', $m[0]);
                $page->forceFill(['body_html' => substr($html, 0, $h[0][1]).$section.substr($html, $h[0][1])])->save();
            }
        }
    }

    public function down(): void
    {
    }
};
