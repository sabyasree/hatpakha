<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * D486: two old plugin tags were still printed as text in pieces from the old site
 * ("[sociallocker]…[/sociallocker]", "[WpProQuiz_toplist 2]"). Only the tags go; the words between them stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tag = '~\[/?(?:sociallocker|WpProQuiz[A-Za-z_]*)(?:\s[^\]]*)?\]~';
        DB::table('posts')->where(fn ($q) => $q->where('body_html', 'like', '%[sociallocker%')->orWhere('body_html', 'like', '%[/sociallocker%')->orWhere('body_html', 'like', '%[WpProQuiz%'))
            ->orderBy('id')->get(['id', 'body_html'])->each(function ($p) use ($tag) {
                $clean = preg_replace($tag, '', (string) $p->body_html);
                if (is_string($clean) && $clean !== $p->body_html) {
                    DB::table('posts')->where('id', $p->id)->update(['body_html' => $clean]);
                }
            });
    }

    public function down(): void {}
};
