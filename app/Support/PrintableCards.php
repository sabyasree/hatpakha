<?php

namespace App\Support;

/**
 * The list pages' shared picture card and the one index their "Find" boxes read (UX review 2026-12-24, D484).
 *
 * Before this, /kids/ and /free-printables/ each built their own words for the same pages, so "kindergarten" found 3
 * on one page and 4 on the other while the kindergarten hub listed 36, and "christmas" missed the Christmas coloring
 * set. Now every list page asks here for an item's words (title, line, skill, kind, the ages and classes it suits, the
 * occasions it belongs to), its kinds for the filter chips, its tags, and the small picture of its first sheet.
 *
 * A card is an array (see card()); resources/views/printables/partials/card.blade.php draws it. Filtering happens in
 * the browser on the card's data- attributes (resources/js/tools/list-filter.js); every card stays in the page.
 */
final class PrintableCards
{
    /** Where the small pictures of the sheets are kept, under public/ (made by scripts/make-list-previews.cjs). */
    public const PREVIEWS = 'images/previews';

    /** The most a small picture may weigh, in bytes (a test holds every file to it). */
    public const PREVIEW_MAX = 25 * 1024;

    /** The "Type" chips, in order: key => label. An item may be of several kinds. */
    public const TYPES = [
        'worksheets' => 'Worksheets', 'tracing' => 'Tracing', 'coloring' => 'Coloring', 'puzzles' => 'Puzzles',
        'makers' => 'Charts and makers', 'packs' => 'Activity packs', 'teachers' => 'For teachers',
    ];

    /** Pages whose kind the catalogue's flags do not tell: key => the tag on the card. */
    private const KIND_TAGS = ['classic-poems-and-stories' => 'Study guides', 'printable-calendar' => 'Calendar'];

    /** The class and grade names an age is searched by, by whole year of age (the hubs' own names). */
    private const AGE_WORDS = [
        2 => 'toddler', 3 => 'preschool nursery', 4 => 'pre-k prek lkg preschool', 5 => 'kindergarten ukg', 6 => 'first grade 1 class 1 kindergarten', 7 => 'grade 1 grade 2 class 2', 8 => 'grade 3 class 3', 9 => 'grade 4 class 4', 10 => 'grade 5 class 5',
    ];

    /** @var array<string, array{0:string,1:int,2:int}|false> what preview() found, by key */
    private static array $previewMemo = [];

    /** The kinds of an item of the children's catalogue (KidsHub::item), as keys of TYPES. */
    public static function types(array $it): array
    {
        $acts = $it['acts'] ?? [];
        $out = [];
        if (! empty($it['tracing'])) {
            $out[] = 'tracing';
        }
        if (array_intersect($acts, ['coloring', 'drawing'])) {
            $out[] = 'coloring';
        }
        if (array_intersect($acts, ['mazes', 'dots', 'words', 'colornumber', 'bingo'])) {
            $out[] = 'puzzles';
        }
        if (in_array('packs', $acts, true)) {
            $out[] = 'packs';
        }
        if (! empty($it['maker'])) {
            $out[] = 'makers';
        }
        if (! empty($it['teacher'])) {
            $out[] = 'teachers';
        }
        // a sheet to fill in with a pencil that is none of the above: the maths sheets, the script and letter sheets
        if (! empty($it['math']) || ! empty($it['tracing']) || (! $out && ($it['skills'] ?? []) !== [])) {
            array_unshift($out, 'worksheets');
        }

        return array_values(array_unique($out));
    }

    /** The one word for what an item is, shown as a tag on its card. */
    public static function kindTag(array $it): string
    {
        $acts = $it['acts'] ?? [];

        return match (true) {
            isset(self::KIND_TAGS[$it['key'] ?? '']) => self::KIND_TAGS[$it['key']],
            ($it['source'] ?? '') === 'forms' => 'Form to fill in',
            ($it['source'] ?? '') === 'pack' => 'Activity pack',
            ($it['source'] ?? '') === 'linked' => 'Learn Bengali',
            ! empty($it['maker']) => 'Make your own',
            in_array('coloring', $acts, true), in_array('colornumber', $acts, true) => 'Coloring',
            in_array('packs', $acts, true) => 'Activity packs',
            (bool) array_intersect($acts, ['mazes', 'dots', 'words', 'bingo']) => 'Puzzle',
            in_array('drawing', $acts, true) => 'Drawing',
            ! empty($it['tracing']) => 'Tracing',
            default => 'Worksheet',
        };
    }

    /** "Ages 3–6", or the line for a page made for adults. */
    public static function ageTag(array $it): string
    {
        return ($it['from'] ?? null) === null ? 'For teachers' : 'Ages '.$it['from'].'–'.$it['to'];
    }

    /**
     * The words the find boxes match for an item of the children's catalogue (lower case): its name and line, its
     * skills and kinds by their names, each age it suits with that age's class and grade names, the occasions it is
     * listed under, and who it is for. The same words on every list page.
     */
    public static function words(array $it, string $more = ''): string
    {
        $parts = [$it['title'] ?? '', $it['blurb'] ?? ''];
        foreach ($it['skills'] ?? [] as $s) {
            $parts[] = KidsHub::SKILLS[$s] ?? $s;
        }
        $parts[] = implode(' ', $it['acts'] ?? []);
        foreach (self::types($it) as $t) {
            $parts[] = self::TYPES[$t];
        }
        $parts[] = self::kindTag($it);
        if (($it['from'] ?? null) === null) {
            $parts[] = 'teacher teachers daycare classroom adults';
        } else {
            $parts[] = 'kids children';
            for ($a = (int) $it['from']; $a <= min((int) $it['to'], 12); $a++) {
                $parts[] = 'age '.$a.' '.(self::AGE_WORDS[$a] ?? '');
            }
        }
        if (! empty($it['teacher'])) {
            $parts[] = 'teacher classroom';
        }
        $parts[] = ['in' => 'india indian', 'us' => 'usa american'][$it['country'] ?? ''] ?? '';
        $parts[] = self::seasonWords((string) ($it['key'] ?? ''));
        $parts[] = $more;

        return self::squash(implode(' ', $parts));
    }

    /** The words for an English printable that is not in the children's catalogue (Printables::LIST). */
    public static function printableWords(string $slug, string $more = ''): string
    {
        $t = Printables::LIST[$slug] ?? null;

        return $t === null ? self::squash($more) : self::squash($t['name'].' '.$t['short'].' '.$t['what'].' '.($t['group'] ?? '').' '.self::seasonWords($slug).' '.$more);
    }

    /** The occasions a page is listed under, as words: the seasonal strip's labels (KidsHub::SEASON) and the occasions' map. */
    public static function seasonWords(string $key): string
    {
        static $bySeason = null;
        if ($bySeason === null) {
            $bySeason = [];
            foreach (KidsHub::SEASON as $month) {
                foreach ($month as [$find, $label]) {
                    $bySeason[$find][] = preg_replace('/\s*\(.*\)$/', '', $label);
                }
            }
        }
        $words = [];
        foreach ($bySeason as $find => $labels) {
            if ($key === $find || (! str_ends_with($find, '-activities') && $key !== '' && str_contains($key, $find))) {
                $words = [...$words, ...$labels];
            }
        }
        $own = str_starts_with($key, ColoringPages::HUB.'/') ? Occasions::words('coloring', substr($key, strlen(ColoringPages::HUB) + 1)) : (Occasions::words('pack', $key) ?: Occasions::words('bingo', $key));

        return trim(implode(' ', array_unique($words)).' '.$own);
    }

    private static function squash(string $s): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $s)));
    }

    /**
     * The small picture of a page's first sheet, if scripts/make-list-previews.cjs has made one: [address, width,
     * height], or null (the card then shows the builder's drawing, as before).
     */
    public static function preview(string $key): ?array
    {
        if (! isset(self::$previewMemo[$key])) {
            $file = preg_match('/^[a-z0-9-]+$/', $key) ? public_path(self::PREVIEWS.'/'.$key.'.webp') : null;
            $at = $file && is_file($file) ? @getimagesize($file) : false;
            self::$previewMemo[$key] = $at ? [asset(self::PREVIEWS.'/'.$key.'.webp').'?v='.substr((string) filemtime($file), -6), $at[0], $at[1]] : false;
        }

        return self::$previewMemo[$key] ?: null;
    }

    /**
     * The pages the preview script draws: slug => path. Every page whose sheets are drawn in the browser and that a
     * list page shows as a card: the children's catalogue (not the coloring pictures, which have their own files, nor
     * pages outside the printables), the activity packs, and the English printables apart from the bingo themes
     * (listed by name only).
     */
    public static function previewPages(): array
    {
        $out = [];
        foreach (KidsHub::catalogue() as $it) {
            if (! in_array($it['source'], ['coloring', 'coloring-category', 'linked', 'packs-hub'], true) && preg_match('/^[a-z0-9-]+$/', $it['key'])) {
                $out[$it['key']] = (string) parse_url($it['url'], PHP_URL_PATH);
            }
        }
        foreach (Printables::LIST as $slug => $t) {
            if (! in_array($slug, Printables::BINGO_THEMES, true) || in_array($slug, ['bridal-shower-bingo', 'baby-shower-bingo', 'christmas-bingo', 'classroom-bingo', 'music-bingo', 'human-bingo'], true)) {
                $out[$slug] ??= (string) parse_url(Printables::link($slug), PHP_URL_PATH);
            }
        }

        return $out;
    }

    /**
     * A card from an item of the children's catalogue. Keys: key, url, title, blurb, art, tags (list of words), words,
     * age ("3-6" or null), types (list), skills (list), lang, and what $over sets (name → title, tags, more → words).
     */
    public static function card(array $it, array $over = []): array
    {
        $country = ['in' => 'India', 'us' => 'USA'][$it['country'] ?? ''] ?? null;

        return [
            'key' => $it['key'], 'url' => $it['url'],
            'title' => $over['name'] ?? $it['title'], 'blurb' => $over['blurb'] ?? $it['blurb'], 'art' => $it['art'],
            'tags' => $over['tags'] ?? array_values(array_filter([self::ageTag($it), self::kindTag($it), $country])),
            'words' => self::words($it, trim(($over['name'] ?? '').' '.($over['more'] ?? ''))),
            'age' => ($it['from'] ?? null) === null ? null : $it['from'].'-'.$it['to'],
            'types' => self::types($it), 'skills' => $it['skills'] ?? [],
            'lang' => empty($over['name']) ? ($it['lang'] ?? null) : null,
        ] + array_intersect_key($over, ['new' => 1, 'bands' => 1, 'eager' => 1]);
    }

    /** A card for a page that is in no catalogue (a hub, a filter link, a Bengali tool): the same shape as card(). */
    public static function plain(string $key, string $url, string $title, string $blurb, array $art, array $tags = [], string $words = '', array $types = [], ?string $lang = null): array
    {
        return ['key' => $key, 'url' => $url, 'title' => $title, 'blurb' => $blurb, 'art' => $art, 'tags' => $tags,
            'words' => self::squash($title.' '.$blurb.' '.implode(' ', $tags).' '.$words.' '.self::seasonWords($key)), 'age' => null, 'types' => $types, 'skills' => [], 'lang' => $lang];
    }

    /** A card for an English printable: the children's catalogue's item when it has one (so both hubs say the same), else its own entry. */
    public static function printable(string $slug, ?string $line = null): ?array
    {
        $t = Printables::LIST[$slug] ?? null;
        if ($t === null) {
            return null;
        }
        $it = collect(KidsHub::catalogue())->firstWhere('key', $slug);
        if ($it) {
            return self::card($it, $line !== null ? ['blurb' => $line] : []) + ['group' => $t['group'] ?? ''];
        }

        return ['words' => self::printableWords($slug), 'group' => $t['group'] ?? ''] + self::plain($slug, Printables::link($slug), $t['short'], $line ?? $t['what'], ['pic' => $slug]);
    }

    /** The age chips: [value "3-4" => label "Preschool / Nursery"], from the hubs' bands. */
    public static function ageChips(): array
    {
        $out = [];
        foreach (KidsHub::BANDS as [$label, $ages]) {
            $out[$ages[0].'-'.$ages[1]] = $label;
        }

        return $out;
    }

    /**
     * The coloring sets as the children's page and the printables' hub show them: one card a group of themes (Animals,
     * Holidays …), leading to that group on the coloring hub, found by the names of its themes.
     */
    public static function coloringGroups(): array
    {
        return (array) rescue(function () {
            $out = [];
            $cats = ColoringPages::categories();
            $listed = ColoringPages::listed();
            $covers = ColoringPages::covers(array_keys($listed));
            foreach (ColoringPages::groups() as $group => $slugs) {
                $pictures = array_sum(array_map(fn ($s) => $listed[$s], $slugs));
                $names = implode(' ', array_map(fn ($s) => $cats[$s]['name'].' '.Occasions::words('coloring', $s), $slugs));
                // not the hub card's own picture twice: the hub shows its first set's cover, so the first group shows its second set's
                $cover = $covers[$slugs[$out === [] && count($slugs) > 1 ? 1 : 0]] ?? null;
                $card = self::plain('coloring-group-'.\Illuminate\Support\Str::slug($group), ColoringPages::url().'#g-'.\Illuminate\Support\Str::slug($group), $group.' coloring pages',
                    implode(', ', array_map(fn ($s) => $cats[$s]['name'], array_slice($slugs, 0, 4))).(count($slugs) > 4 ? ' and more' : ''),
                    $cover ? ['img' => $cover->webp(400)] : ['shape' => ActivityPacks::SHAPES['flower']],
                    ['Ages 2–10', 'Coloring', count($slugs).' '.(count($slugs) === 1 ? 'set' : 'sets').' · '.$pictures.' pictures'], 'coloring pages sheets kids children '.$names, ['coloring']);
                $out[] = ['age' => '2-10', 'skills' => ['shapes']] + $card;
            }

            return $out;
        }, [], false);
    }

    /**
     * The children's landing page as one list, each page once (UX review: word search stood in four sections): the main
     * page of each family first (the hand list of the printables' hub; what is in season has its strip above), then the rest by skill,
     * the other activities and makers, and last the pages for teachers. The coloring sets are one card a group; single
     * letters, numbers and packs are not here (the page lists them as rows of chips).
     *
     * @return list<array> cards
     */
    public static function landing(): array
    {
        $sets = array_column(KidsHub::sets(), null, 'key');
        $order = [];
        foreach (EnglishMenu::kidsOnHub()['tiles'] as $it) {
            $order[] = $it['key'];
        }
        foreach (array_keys(KidsHub::SKILLS) as $skill) {
            foreach ($sets as $key => $it) {
                if ($it['from'] !== null && in_array($skill, $it['skills'], true)) {
                    $order[] = $key;
                }
            }
        }
        foreach ([fn ($it) => $it['from'] !== null, fn ($it) => true] as $rest) {
            foreach ($sets as $key => $it) {
                if ($rest($it)) {
                    $order[] = $key;
                }
            }
        }
        $counts = [];
        foreach (KidsHub::byActivity() as [, $it, $sub]) {
            if ($sub !== null && preg_match('/^\d+ /', $sub)) {
                $counts[$it['key']] = $sub;
            }
        }
        $cards = [];
        foreach (array_unique($order) as $key) {
            if (! isset($sets[$key])) {
                continue;
            }
            $card = self::card($sets[$key]);
            if (isset($counts[$key])) {
                $card['tags'][] = $counts[$key];   // "16 packs", "13 pictures": counted from the catalogues
            }
            $cards[] = $card;
            if ($key === ColoringPages::HUB) {
                $cards = [...$cards, ...self::coloringGroups()];
            }
        }

        return $cards;
    }

    /** How many printables the one index holds: the children's catalogue, the other English printables, the coloring pictures. */
    public static function count(): int
    {
        return (int) rescue(function () {
            $keys = array_column(KidsHub::catalogue(), 'key');
            $pictures = array_sum(ColoringPages::listed());

            return count(array_unique([...$keys, ...array_keys(Printables::LIST)])) + $pictures;
        }, count(Printables::LIST), false);
    }
}
