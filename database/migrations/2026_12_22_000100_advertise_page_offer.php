<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * D454: the list of sponsor places and the rules on /advertise/ are now drawn by the page itself
 * (partials/advertise-offer), with live counts. The page's own text keeps its opening lines; the old short list and
 * rules below them are taken out so nothing is said twice. A page without the old heading is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'advertise')->first();
        $mark = '<h2>যেভাবে সঙ্গে থাকতে পারেন</h2>';
        if (! $page || ($at = mb_strpos((string) $page->body_html, $mark)) === false) {
            return;
        }
        $intro = trim(mb_substr((string) $page->body_html, 0, $at));
        if ($intro !== '') {
            DB::table('pages')->where('id', $page->id)->update(['body_html' => $intro]);
        }
    }

    public function down(): void {}
};
