<?php

namespace App\Arcade;

use App\Support\Akshorjal;
use App\Support\ArcadeDeal;
use App\Support\WordGame;

/**
 * D494: পাখা-শব্দ (Fan Words): the day's Bengali অক্ষর on a fan; make words from them, each অক্ষর as often as you like.
 * Only real words: the list অক্ষরজাল uses (Akshorjal::dictionary(): the শব্দ-খেলা lists and
 * database/content/akshorjal-words.php), nothing invented. An অক্ষর is a whole cluster (প্র, জা, ক্ষ), split as
 * WordGame::letters() splits it everywhere on the site.
 *
 * The day's fan grows from one word dealt through ArcadeDeal (so the same seed word does not come back for 180 days in
 * any word game), then the অক্ষর that open the most words are added until the fan is full.
 *
 * What honestly changes with the level:
 *   সহজ    five অক্ষর, any of them may be left out; half of the day's points is full marks
 *   মাঝারি  six অক্ষর, the middle one must be in every word; six tenths is full marks
 *   কঠিন   seven অক্ষর grown from a longer word, the middle one must be in every word; seven tenths is full marks
 */
final class FanWords
{
    public const SLUG = 'pakha-shobdo';

    public const LEVELS = [
        'sohoj' => ['tiles' => 5, 'centre' => false, 'min' => 2, 'seed' => 3, 'full' => 0.5],
        'majhari' => ['tiles' => 6, 'centre' => true, 'min' => 2, 'seed' => 3, 'full' => 0.6],
        'kothin' => ['tiles' => 7, 'centre' => true, 'min' => 2, 'seed' => 4, 'full' => 0.7],
    ];

    /** A puzzle never asks for more words than this (the longest and the shortest are kept). */
    public const MAX_WORDS = 40;

    /** word => its অক্ষর, only words whose every অক্ষর is a plain Bengali cluster. @return array<string, list<string>> */
    public static function dictionary(?string $day = null): array
    {
        return Akshorjal::dictionary($day);
    }

    /** The words a day's fan may grow from: words of exactly this many different অক্ষর. @return list<string> */
    public static function seeds(string $level, ?string $day = null): array
    {
        $want = self::LEVELS[$level]['seed'];
        $out = [];
        foreach (self::dictionary($day) as $word => $tiles) {
            if (count($tiles) === $want && count(array_unique($tiles)) === $want) {
                $out[] = $word;
            }
        }
        sort($out);

        return $out;
    }

    /** @return array{tiles: list<string>, centre: ?string, min: int, words: string, count: int, total: int, full: int} */
    public static function day(string $day, string $level): array
    {
        $seed = ArcadeDeal::daily(self::SLUG, $level, $day, 'word', self::seeds($level, $day))[0] ?? null;

        return self::build((string) $seed, $level, ArcadeDeal::seed(self::SLUG, $level, $day), $day);
    }

    public static function build(string $seedWord, string $level, int $seed, ?string $day = null): array
    {
        $rule = self::LEVELS[$level];
        $dict = self::dictionary($day);
        $sets = [];
        foreach ($dict as $word => $tiles) {
            if (count($tiles) >= $rule['min']) {
                $sets[$word] = array_values(array_unique($tiles));
            }
        }
        $start = array_values(array_unique($dict[$seedWord] ?? WordGame::letters($seedWord)));
        $r = new Rand($seed);
        // three fans are grown from the word (each begins with a different one of the three best next অক্ষর, then
        // always takes the অক্ষর that completes the most words); the fan with the most words is the day's
        $best = null;
        for ($path = 0; $path < 3; $path++) {
            $have = $start;
            for ($step = 0; count($have) < $rule['tiles']; $step++) {
                $gain = [];
                foreach ($sets as $tiles) {
                    $missing = array_diff($tiles, $have);
                    if (count($missing) === 1) {
                        $gain[reset($missing)] = ($gain[reset($missing)] ?? 0) + 1;
                    }
                }
                if (! $gain) {
                    foreach ($sets as $tiles) {
                        foreach (array_diff($tiles, $have) as $m) {
                            $gain[$m] = ($gain[$m] ?? 0) + 1;
                        }
                    }
                }
                $keys = array_keys($gain);
                usort($keys, fn ($x, $y) => [$gain[$y], $x] <=> [$gain[$x], $y]);
                $have[] = $keys[$step === 0 ? min($path, count($keys) - 1) : 0];
            }
            $can = array_filter($sets, fn ($tiles) => ! array_diff($tiles, $have));
            $centre = null;
            if ($rule['centre']) {
                // the middle অক্ষর: the one of the first word's own that is in the most words (so that word always counts)
                $most = -1;
                foreach ($start as $tile) {
                    $n = count(array_filter($can, fn ($tiles) => in_array($tile, $tiles, true)));
                    if ($n > $most) {
                        [$most, $centre] = [$n, $tile];
                    }
                }
                $can = array_filter($can, fn ($tiles) => in_array($centre, $tiles, true));
            }
            if ($best === null || count($can) > count($best[2])) {
                $best = [$have, $centre, $can];
            }
        }
        [$have, $centre, $can] = $best;
        $words = array_keys($can);
        // a long list is cut to the words most worth finding: the longest first, then the shortest
        usort($words, fn ($a, $b) => [count($dict[$b]), $a] <=> [count($dict[$a]), $b]);
        $words = array_slice($words, 0, self::MAX_WORDS);
        sort($words);
        $total = 0;
        foreach ($words as $w) {
            $total += self::points($dict[$w], count($have));
        }
        $outer = $r->shuffle(array_values(array_diff($have, [$centre])));

        return ['tiles' => $outer, 'centre' => $centre, 'min' => $rule['min'], 'count' => count($words), 'total' => $total, 'full' => (int) ceil($total * $rule['full']),
            // not for reading over a shoulder: the list travels packed, as the older games' answers do
            'words' => base64_encode(json_encode(array_map(fn ($w) => $dict[$w], $words), JSON_UNESCAPED_UNICODE))];
    }

    /** Two অক্ষর: 2 points, three: 4, four: 7, five or more: 10; a word that uses every অক্ষর of the fan: 10 more. */
    public static function points(array $tiles, int $fan): int
    {
        $n = count($tiles);

        return [2 => 2, 3 => 4, 4 => 7][$n] ?? ($n >= 5 ? 10 : 0) + (count(array_unique($tiles)) >= $fan ? 10 : 0);
    }
}
