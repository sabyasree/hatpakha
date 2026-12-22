<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Section;
use Illuminate\Database\Eloquent\Builder;

/**
 * The English home page /english/ (owner, 2026-12-22: "Build the English home page with poems, stories, essays… I am
 * planning to put more sections for English"). An English piece is a published piece filed in an English section
 * (EnglishMenu::ENGLISH_SECTIONS), the way /category/english/ has always told them; posts.language is guessed from the
 * script when a piece is sent in, so it is not what decides.
 *
 * "english" (ALL) is the section every English piece is listed in; KINDS are the sections with a block of their own on
 * the home page. A new kind is a section (a migration), its slug in EnglishMenu::ENGLISH_SECTIONS, and a line here.
 */
final class EnglishHome
{
    /** The section whose page lists every English piece ("All English writing"). */
    public const ALL = 'english';

    /** The home page's blocks, in order: section slug => [heading, the link to the whole section]. */
    public const KINDS = [
        'english-poems' => ['Poems', 'All poems'],
        'english-stories' => ['Stories', 'All stories'],
        'english-essays' => ['Essays', 'All essays'],
    ];

    /** How many pieces "Latest" and each kind's block show. */
    public const LATEST = 6;

    public const PER_KIND = 6;

    public static function url(): string
    {
        return EnglishMenu::englishHome();
    }

    /** The English sections that are not "english" itself: listed under it, never beside it in the Bengali menus. */
    public static function kindSlugs(): array
    {
        return array_values(array_diff(EnglishMenu::ENGLISH_SECTIONS, [self::ALL]));
    }

    /** The ids of the active English sections. */
    public static function sectionIds(): array
    {
        return Section::where('is_active', true)->whereIn('slug', EnglishMenu::ENGLISH_SECTIONS)->pluck('id')->all();
    }

    /** Every published English piece, whichever English section it is filed in. */
    public static function pieces(): Builder
    {
        return Post::published()->whereIn('section_id', self::sectionIds() ?: [0]);
    }

    /** Is there anything in English to read? */
    public static function any(): bool
    {
        return (bool) rescue(fn () => self::pieces()->exists(), false, false);
    }

    /**
     * The pieces the home page shows: published, and not set aside by the content audit (the old search-traffic
     * articles stay on /category/english/ but are not the front door).
     */
    public static function shown(): Builder
    {
        return self::pieces()->where('noindex', false)
            ->where(fn ($q) => $q->whereNull('audit_label')->orWhereNotIn('audit_label', ['noindex', 'remove', 'merge']));
    }

    /** An opening line for a piece on the home page: the excerpt its writer or editor gave, else the start of its text. */
    public static function line(Post $p, int $chars = 120): string
    {
        $text = filled($p->excerpt) ? (string) $p->excerpt
            : (string) preg_replace(['~<br\s*/?>~i', '~</(p|div|li|h[1-6]|blockquote)>~i'], [' / ', ' '], (string) $p->body_html);
        $text = trim((string) preg_replace(['/\s+/u', '~(\s*/\s*)+~u'], [' ', ' / '], html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)), " /\t\n");

        return $text === $p->title ? '' : \Illuminate\Support\Str::limit($text, $chars, '…', preserveWords: true);
    }
}
