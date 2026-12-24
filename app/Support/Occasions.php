<?php

namespace App\Support;

/**
 * The year's occasions and the three families that have a page for each (UX review 2026-12-24, D484: the Candy Canes
 * picture did not lead to the Christmas activity pack, and the Christmas pack and the Christmas bingo did not lead to
 * the Christmas coloring set). One map, read by the "More for Christmas" rows on a coloring picture and its category
 * page, a pack's page and a themed bingo page, and by the words of the hubs' find boxes.
 *
 * Nothing is linked unless its page exists today: a coloring category must be listed (enough approved pictures), a
 * pack must be in ActivityPacks, a bingo page in Printables::LIST.
 */
final class Occasions
{
    /** occasion => [name as it reads after "More for", coloring category, activity pack, bingo page]; null: no such page. */
    public const MAP = [
        'christmas' => ['Christmas', 'christmas', 'christmas-activities', 'christmas-bingo'],
        'winter' => ['winter', 'winter', 'winter-activities', 'winter-bingo'],
        'valentines-day' => ['Valentine\'s Day', 'valentines-day', 'valentines-day-activities', 'valentines-bingo'],
        '100-days' => ['the 100th day of school', null, '100th-day-of-school-activities', '100-days-of-school-bingo'],
        'lunar-new-year' => ['Lunar New Year', 'lunar-new-year', null, 'lunar-new-year-bingo'],
        'holi' => ['Holi', 'holi', null, 'holi-bingo'],
        'st-patricks-day' => ['St. Patrick\'s Day', null, 'st-patricks-day-activities', 'st-patricks-day-bingo'],
        'easter' => ['Easter', 'easter', 'easter-activities', 'easter-bingo'],
        'spring' => ['spring', 'flowers-and-garden', 'spring-activities', 'spring-bingo'],
        'earth-day' => ['Earth Day', null, 'earth-day-activities', 'earth-day-bingo'],
        'eid' => ['Eid', 'eid', null, 'eid-bingo'],
        'mothers-day' => ['Mother\'s Day', null, 'mothers-day-activities', 'mothers-day-bingo'],
        'end-of-school-year' => ['the end of the school year', null, 'end-of-school-year-activities', 'end-of-year-bingo'],
        'summer' => ['summer', null, 'summer-activities', 'summer-bingo'],
        'fourth-of-july' => ['the Fourth of July', 'fourth-of-july', 'fourth-of-july-activities', 'fourth-of-july-bingo'],
        'back-to-school' => ['back to school', 'back-to-school', 'back-to-school-activities', 'back-to-school-bingo'],
        'fall' => ['fall', null, 'fall-activities', 'fall-bingo'],
        'durga-puja' => ['Durga Puja', 'durga-puja', null, 'durga-puja-bingo'],
        'halloween' => ['Halloween', 'halloween', 'halloween-activities', 'halloween-bingo'],
        'diwali' => ['Diwali', 'diwali', null, 'diwali-bingo'],
        'thanksgiving' => ['Thanksgiving', 'thanksgiving', 'thanksgiving-activities', 'thanksgiving-bingo'],
    ];

    /** The families, in the order a row shows them: key => [the place in MAP's entry, the word on the card]. */
    private const KINDS = ['coloring' => [1, 'Coloring pages'], 'pack' => [2, 'Activity pack'], 'bingo' => [3, 'Bingo cards']];

    /** Does this family's page for an occasion exist today? */
    public static function exists(string $kind, ?string $slug): bool
    {
        if ($slug === null) {
            return false;
        }

        return (bool) rescue(fn () => match ($kind) {
            'coloring' => ColoringPages::isListed($slug),
            'pack' => in_array($slug, ActivityPacks::slugs(), true),
            'bingo' => isset(Printables::LIST[$slug]),
            default => false,
        }, false, false);
    }

    /** The occasion a page belongs to, or null: $kind is 'coloring' (a category), 'pack' or 'bingo'. */
    public static function find(string $kind, string $slug): ?string
    {
        $at = self::KINDS[$kind][0] ?? null;
        foreach (self::MAP as $key => $entry) {
            if ($at !== null && $entry[$at] === $slug) {
                return $key;
            }
        }

        return null;
    }

    /** One family's page for an occasion as a card (PrintableCards), or null when it is not a page today. */
    public static function card(string $occasion, string $kind): ?array
    {
        [$at, $word] = self::KINDS[$kind];
        $slug = self::MAP[$occasion][$at] ?? null;
        if (! self::exists($kind, $slug)) {
            return null;
        }

        return rescue(function () use ($kind, $slug, $word) {
            if ($kind === 'coloring') {
                $c = ColoringPages::categories()[$slug];
                $cover = ColoringPages::covers([$slug])[$slug] ?? null;

                return PrintableCards::plain('coloring-pages/'.$slug, ColoringPages::url($slug), $c['title'], '', $cover ? ['img' => $cover->webp(400)] : ['shape' => ActivityPacks::SHAPES['flower']], [$word, ColoringPages::listed()[$slug].' pictures']);
            }
            if ($kind === 'pack') {
                $p = ActivityPacks::load($slug);

                return PrintableCards::plain($slug, ActivityPacks::url($slug), (string) ($p['name'] ?? $p['h1']), '', ['shape' => ActivityPacks::SHAPES[$p['shape'] ?? 'star'] ?? ActivityPacks::SHAPES['star']], [$word, count(ActivityPacks::SHEETS).' sheets']);
            }

            return PrintableCards::plain($slug, Printables::link($slug), Printables::LIST[$slug]['short'], '', ['pic' => $slug], [$word]);
        }, null, false);
    }

    /**
     * The "More for {occasion}" row of a page: ['name' => 'Christmas', 'cards' => […]] with the other families' pages
     * that exist, or null when the page belongs to no occasion or nothing else exists for it.
     */
    public static function moreFor(string $kind, string $slug): ?array
    {
        $occasion = self::find($kind, $slug);
        if ($occasion === null) {
            return null;
        }
        $cards = [];
        foreach (array_keys(self::KINDS) as $other) {
            if ($other !== $kind && ($card = self::card($occasion, $other))) {
                $cards[] = $card;
            }
        }

        return $cards ? ['key' => $occasion, 'name' => self::MAP[$occasion][0], 'cards' => $cards] : null;
    }

    /** The occasion words a page is found by in the hubs' find boxes ("christmas", "valentine's day"), lower case. */
    public static function words(string $kind, string $slug): string
    {
        $occasion = self::find($kind, $slug);

        return $occasion === null ? '' : mb_strtolower(preg_replace('/^the /', '', self::MAP[$occasion][0]).' '.str_replace('-', ' ', $occasion));
    }

    /**
     * Up to $max cards across the families for the occasions in season on a day: the occasions are those of the
     * children's seasonal strip (KidsHub::SEASON) for the month, in its order; for each, its pack, its coloring set
     * and its bingo page in turn, so the row never shows one family only.
     */
    public static function inSeason(\DateTimeInterface $day, int $max = 4): array
    {
        $packs = array_column(self::MAP, null, 2);
        $found = [];
        foreach (KidsHub::seasonal($day) as $it) {
            $occasion = isset($packs[$it['key']]) ? self::find('pack', $it['key']) : null;
            if ($occasion !== null) {
                $found[$occasion] = true;
            }
        }
        $cards = [];
        $turn = ['pack', 'coloring', 'bingo'];
        foreach (array_keys($found) as $i => $occasion) {
            $taken = 0;   // two an occasion at most, so a second occasion gets its place
            foreach ([$turn[$i % 3], $turn[($i + 1) % 3], $turn[($i + 2) % 3]] as $kind) {
                if (count($cards) >= $max || $taken >= 2) {
                    break;
                }
                if ($card = self::card($occasion, $kind)) {
                    $cards[$card['url']] ??= $card;
                    $taken++;
                }
            }
        }

        return array_values($cards);
    }
}
