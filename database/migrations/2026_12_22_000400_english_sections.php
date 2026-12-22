<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Owner (2026-12-22: "Build the English home page with poems, stories, essays… I am planning to put more sections for
 * English"): three sections for the kinds of English writing, each with its own page and a block on /english/
 * (App\Support\EnglishHome). They sit under the one English entry of the Bengali menus (Section::ownEntry), and
 * /category/english/ lists their pieces too. No piece is moved: the owner files pieces in /desk.
 * Safe to run again; a section that exists is left as it is.
 */
return new class extends Migration
{
    private const SECTIONS = [
        // slug => [name shown in /desk and on the writing form, English name, format, sort]
        'english-poems' => ['English poems', 'Poems', 'poem', 101],
        'english-stories' => ['English stories', 'Stories', 'prose', 102],
        'english-essays' => ['English essays', 'Essays', 'prose', 103],
    ];

    private const CACHES = ['sections.nav', 'sections.all', 'sections.menu.v2', 'sections.choices'];

    public function up(): void
    {
        foreach (self::SECTIONS as $slug => [$name, $en, $format, $sort]) {
            if (! DB::table('sections')->where('slug', $slug)->exists()) {
                DB::table('sections')->insert(['slug' => $slug, 'name_bn' => $name, 'name_en' => $en, 'color' => '#12304A', 'format' => $format, 'sort' => $sort,
                    'nav_group' => 'other', 'in_top_bar' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        cache()->deleteMultiple(self::CACHES);
    }

    public function down(): void
    {
        // only a section that holds no piece is taken away
        DB::table('sections')->whereIn('slug', array_keys(self::SECTIONS))
            ->whereNotExists(fn ($q) => $q->from('posts')->whereColumn('posts.section_id', 'sections.id'))->delete();
        cache()->deleteMultiple(self::CACHES);
    }
};
