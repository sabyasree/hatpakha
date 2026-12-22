<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * "First Lines" (/first-lines/): an English daily game for readers in the USA. One puzzle a day, the same for everyone:
 * the opening line of a classic book, five guesses, a clue after each miss. The day changes at midnight in New York.
 * The puzzles live in database/content/first-lines.php: every line was copied from a fetched public-domain text (the
 * source address is kept beside it) and every work was first published before 1929.
 *
 * The answer is in the page only "sealed" (shifted bytes in base64), so that it cannot be read in the page source or
 * found with Ctrl+F. That is light obfuscation and nothing more: this is a game, not a secret.
 */
final class FirstLines
{
    public const SLUG = 'first-lines';

    public const TZ = 'America/New_York';

    public const GUESSES = 5;

    /** "N% of players got it in 3 or fewer" is shown only once this many results exist for a puzzle. */
    public const TELL_FROM = 20;

    private static ?array $data = null;

    /** ['epoch' => 'Y-m-d' (the New York day of puzzle 1), 'puzzles' => [...], 'titles' => [[title, author], ...]] */
    public static function data(): array
    {
        return self::$data ??= require database_path('content/first-lines.php');
    }

    public static function count(): int
    {
        return count(self::data()['puzzles']);
    }

    /** Today's puzzle number: 1 on the first day, one more each midnight in New York. Never below 1. */
    public static function today(?\DateTimeInterface $now = null): int
    {
        $day = CarbonImmutable::instance($now ?? now())->setTimezone(self::TZ)->toDateString();
        $days = (int) round((strtotime($day.' 00:00:00 UTC') - strtotime(self::data()['epoch'].' 00:00:00 UTC')) / 86400);

        return max(1, $days + 1);
    }

    /** The New York day a puzzle is (or was) the day's puzzle. */
    public static function dateOf(int $no): CarbonImmutable
    {
        return CarbonImmutable::parse(self::data()['epoch'], self::TZ)->addDays($no - 1);
    }

    /** A puzzle by its number; when the list has been played through, it starts again from the first. */
    public static function puzzle(int $no): array
    {
        $all = self::data()['puzzles'];
        $p = $all[($no - 1) % count($all)];

        return $p + ['no' => $no, 'date' => self::dateOf($no), 'initials' => self::initials($p['author']), 'also' => [], 'when' => (string) $p['year']];
    }

    /** "Jane Austen" → "J. A."; "F. Scott Fitzgerald" → "F. S. F."; "Homer" → "H."; two authors keep their "and". */
    public static function initials(string $author): string
    {
        return implode(' and ', array_map(
            fn ($name) => implode(' ', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)).'.', preg_split('/[\s.]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY))),
            explode(' and ', $author)));
    }

    /** Every title the guess box suggests: the puzzles' own and the extra ones, A to Z ("The" ignored), each once. */
    public static function titles(): array
    {
        $titles = array_values(array_unique(array_merge(array_column(self::data()['puzzles'], 'title'), array_column(self::data()['titles'], 0))));
        usort($titles, fn ($a, $b) => strcasecmp(preg_replace('/^(the|a|an) /i', '', $a), preg_replace('/^(the|a|an) /i', '', $b)));

        return $titles;
    }

    /** What the game needs to check a guess and show the clues and the answer; goes into the page sealed. */
    public static function answer(array $p): array
    {
        return array_filter([
            'title' => $p['title'], 'also' => $p['also'], 'author' => $p['author'], 'initials' => $p['initials'], 'when' => $p['when'],
            'kind' => $p['kind'], 'country' => $p['country'], 'fact' => $p['fact'], 'note' => $p['note'] ?? null,
            'translation' => $p['translation'] ?? null, 'source' => $p['source'], 'more' => isset($p['more']) ? Url::to('/'.$p['more']) : null,
        ], fn ($v) => $v !== null);
    }

    /**
     * Light obfuscation, not encryption: the JSON's bytes, each moved on by an offset that changes with the puzzle number
     * and the byte's place, then base64. resources/js/tools/first-lines.js (unseal) does the reverse.
     */
    public static function seal(array $answer, int $no): string
    {
        $json = json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $out = '';
        for ($i = 0, $n = strlen($json); $i < $n; $i++) {
            $out .= chr((ord($json[$i]) + $no * 7 + $i * 13 + 41) % 256);
        }

        return base64_encode($out);
    }

    public static function url(?int $no = null): string
    {
        return Url::to('/'.self::SLUG.($no ? '/'.$no : ''));
    }

    /** For the sitemap: the puzzles of past days (today's lives at /first-lines/, which the printables list adds). */
    public static function sitemapUrls(): array
    {
        $today = self::today();

        return $today > 1 ? array_map(fn ($n) => self::url($n), range(1, $today - 1)) : [];
    }

    /** One finished game: in how many guesses (1 to 5), or 6 for "not solved". A total only: no person, no address. */
    public static function add(int $no, int $guesses): void
    {
        $key = ['puzzle' => $no, 'guesses' => $guesses];
        DB::table('first_line_tallies')->insertOrIgnore($key + ['n' => 0]);
        DB::table('first_line_tallies')->where($key)->increment('n');
    }

    /** How a puzzle's players did: [1 => n, …, 6 => n]. */
    public static function tally(int $no): array
    {
        $got = DB::table('first_line_tallies')->where('puzzle', $no)->pluck('n', 'guesses');
        $out = [];
        for ($g = 1; $g <= self::GUESSES + 1; $g++) {
            $out[$g] = (int) ($got[$g] ?? 0);
        }

        return $out;
    }
}
