<?php

namespace App\Support;

use App\Models\Author;
use App\Models\Certificate;
use App\Models\Issue;
use App\Models\Post;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * লেখকের ঘর (D337): what the writer's own page is made of.
 *  - the writer's chosen line, which must be word for word in one of their own published pieces;
 *  - জীবনপথ, the timeline, built only from Hatpakha's own records (first piece, counts, years, readers' choice,
 *    honours, contest places) and cached as plain values (models are never cached, D18);
 *  - the list of published pieces as citations (ISSN, issue, date, address, certificate code);
 *  - the Bengali date in the calendar the writer chose (Bangladesh's, or West Bengal's where it is confirmed).
 */
final class WriterHome
{
    public const LOOKS = ['day' => 'দিনের কাগজ', 'night' => 'রাতের খাতা'];

    public const CALENDARS = ['bd' => 'বাংলাদেশের মতো', 'wb' => 'পশ্চিমবঙ্গের মতো'];

    public const ISSN = '2321-3035';

    /** The milestones counted in জীবনপথ (the same steps as D78). */
    public const PIECES = [10, 25, 50, 100, 200, 300];

    public const YEARS = [5, 10, 15, 20];

    /** A piece's readable text, one line per line of the piece (paragraphs and poem lines kept apart). */
    public static function plain(Post $post): string
    {
        $html = preg_replace(['~<br\s*/?>~i', '~</(p|div|li|h[1-6]|blockquote)>~i'], ["\n", "\n"], (string) $post->body_html);
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace("/[ \t\x{00A0}\x{200B}]+/u", ' ', $text));
    }

    /** Spaces folded, Unicode composed, outer quotes taken off: the form two texts are compared in. */
    public static function norm(string $s): string
    {
        $s = class_exists(\Normalizer::class) ? (\Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s) : $s;

        return trim((string) preg_replace('/\s+/u', ' ', $s), " \t\n\"“”‘’'");
    }

    /** True when the line is word for word in the piece (and short enough to be a line). */
    public static function lineFits(Post $post, string $line): bool
    {
        $line = self::norm($line);

        return mb_strlen($line) >= 2 && mb_strlen($line) <= 300 && str_contains(self::norm(self::plain($post)), $line);
    }

    /**
     * The piece cut into lines a writer can tap: poem lines as they are; long prose lines cut after । ? ! so a
     * story offers sentences. Optionally only those containing the search words. @return list<string>
     */
    /** The longest line a writer can put on top of their page: one or two sentences, readable at a glance (owner, 2026-11-29). */
    public const LINE_MAX = 200;

    /** Hatpakha's first two years (it began in 2012): a writer whose first piece is from then is "শুরুর দিনের লেখক". */
    public const FOUNDING_UNTIL = 2013;

    /**
     * How the writer's own line is set on their page (D340, owner chose "picture 1"): from what they write most, so
     * every page looks like its writer without a setting. verse: broken like a poem, hand-lettered, a red bar;
     * story: the opening of a story, a big first letter; essay: a quotation under a red rule.
     */
    public static function lineStyle(?string $mainSection): string
    {
        return match ($mainSection) {
            'short-stories', 'anugolpo', 'translated' => 'story',
            'literature', 'travel' => 'essay',
            default => 'verse',
        };
    }

    /**
     * The marks of a writer's history on their cover (D340): only what is true, nothing for a new writer.
     *
     * @return list<string>
     */
    public static function marks(?string $since, ?string $calendar, ?\DateTimeInterface $now = null): array
    {
        if (! $since) {
            return [];
        }
        $first = \Illuminate\Support\Carbon::parse($since);
        $now = $now ? \Illuminate\Support\Carbon::instance($now) : now();
        $years = (int) floor($first->diffInYears($now));
        $marks = [];
        if ($years >= 1) {
            $marks[] = 'হাতপাখায় '.\App\Support\Bn::num((string) $years).' বছর';
        }
        if ($first->year <= self::FOUNDING_UNTIL) {
            $marks[] = 'শুরুর দিনের লেখক';
        }
        // the first piece's Bengali year, only for a writer who chose to see Bengali dates (and a day we can name)
        $bn = $calendar === 'bd' ? \App\Support\BanglaDate::bd($first) : ($calendar === 'wb' ? \App\Support\BanglaDate::wb($first) : null);
        if ($bn) {
            $marks[] = 'প্রথম লেখা '.\App\Support\Bn::num((string) $bn[0]).' সনে';
        }

        return $marks;
    }

    public static function lines(Post $post, ?string $search = null, int $limit = 300): array
    {
        $out = [];
        foreach (preg_split('/\n+/u', self::plain($post)) ?: [] as $raw) {
            $raw = trim($raw);
            $parts = mb_strlen($raw) > 160 ? (preg_split('/(?<=[।?!])\s+/u', $raw) ?: [$raw]) : [$raw];
            foreach ($parts as $p) {
                $p = trim($p);
                if (mb_strlen($p) >= 4 && mb_strlen($p) <= self::LINE_MAX && ! in_array($p, $out, true)) {
                    $out[] = $p;
                }
            }
        }
        if ($search !== null && trim($search) !== '') {
            $needle = mb_strtolower(self::norm($search));
            $out = array_values(array_filter($out, fn ($l) => str_contains(mb_strtolower($l), $needle)));
        }

        return array_slice($out, 0, $limit);
    }

    /** The day in the writer's chosen Bengali calendar, or null (not chosen, or a West Bengal day not yet confirmed). */
    public static function banglaDate(?string $calendar, ?\DateTimeInterface $day): ?string
    {
        if (! $day || ! in_array($calendar, ['bd', 'wb'], true)) {
            return null;
        }
        $ymd = rescue(fn () => $calendar === 'bd' ? BanglaDate::bd($day) : BanglaDate::wb($day), null, false);
        $text = $ymd ? BanglaDate::text($ymd) : '';

        return $text !== '' ? $text : null;
    }

    public static function key(int $authorId): string
    {
        return 'hp.ghor.'.$authorId.'.v1';
    }

    public static function forget(?int $authorId): void
    {
        if ($authorId) {
            Cache::forget(self::key($authorId));
        }
    }

    /**
     * জীবনপথ and the issues shelf, as plain values (cached a day, and forgotten when the writer's pieces, honours,
     * certificates or books change). @return array{events: list<array>, issues: list<array>, count: int, first: ?string}
     */
    public static function story(Author $author): array
    {
        $story = Cache::remember(self::key($author->id), 86400, fn () => self::build($author));
        // D482: the cache keeps paths; the host is this request's
        foreach (['events', 'issues'] as $k) {
            $story[$k] = array_map(fn (array $e) => ['url' => filled($e['url'] ?? null) ? Url::here((string) $e['url']) : null] + $e, $story[$k]);
        }

        return $story;
    }

    private static function build(Author $author): array
    {
        $pieces = Post::published()->whereHas('authors', fn ($q) => $q->whereKey($author->id))
            ->orderBy('published_at')->orderBy('id')->get(['posts.id', 'posts.title', 'posts.slug', 'posts.published_at', 'posts.issue_id', 'posts.readers_choice']);
        $events = [];
        $url = fn (Post $p) => Url::path($p->url());
        if ($first = $pieces->first()) {
            $events[] = ['at' => $first->published_at->toDateString(), 'kind' => 'start', 'text' => 'হাতপাখায় প্রথম লেখা ছাপা হল', 'title' => (string) $first->title, 'url' => $url($first)];
            foreach (self::PIECES as $n) {
                if ($pieces->count() >= $n) {
                    $p = $pieces[$n - 1];
                    $events[] = ['at' => $p->published_at->toDateString(), 'kind' => 'count', 'text' => Bn::num((string) $n).'তম লেখা', 'title' => (string) $p->title, 'url' => $url($p)];
                }
            }
            foreach (self::YEARS as $y) {
                $at = $first->published_at->copy()->addYears($y);
                if ($at->lte(now())) {
                    $events[] = ['at' => $at->toDateString(), 'kind' => 'years', 'text' => 'হাতপাখায় '.Bn::num((string) $y).' বছর', 'title' => null, 'url' => null];
                }
            }
        }
        foreach ($pieces->whereNotNull('readers_choice') as $p) {
            $events[] = ['at' => $p->readers_choice.'-28', 'kind' => 'choice', 'text' => 'পাঠকের পছন্দ, '.Feelings::monthLabel($p->readers_choice), 'title' => (string) $p->title, 'url' => $url($p)];
        }
        // Honours and contest places, from their certificates (the record that cannot be changed quietly)
        foreach (Certificate::where('author_id', $author->id)->whereIn('kind', ['honour', 'contest'])->whereNull('revoked_at')->orderBy('issued_at')->get() as $c) {
            if ($c->kind === 'honour') {
                $events[] = ['at' => optional($c->issued_at)->toDateString() ?? '', 'kind' => 'honour', 'text' => (string) $c->title_snapshot, 'title' => null, 'url' => null];
            } else {
                [$contest, $place] = $c->contestParts();
                $events[] = ['at' => optional($c->issued_at)->toDateString() ?? '', 'kind' => 'honour', 'text' => trim($place.($place && $contest ? ', ' : '').$contest), 'title' => (string) $c->title_snapshot, 'url' => null];
            }
        }
        // the current honour, when no certificate carries it (older honours were given before certificates)
        if ($author->honour_label && ! collect($events)->contains(fn ($e) => $e['kind'] === 'honour' && $e['text'] === $author->honour_label)) {
            $events[] = ['at' => optional($author->honoured_at)->toDateString() ?? now()->toDateString(), 'kind' => 'honour', 'text' => (string) $author->honour_label, 'title' => null, 'url' => null];
        }
        $events = array_values(array_filter($events, fn ($e) => $e['at'] !== ''));
        usort($events, fn ($a, $b) => [$b['kind'] === 'start' ? 0 : 1, $b['at']] <=> [$a['kind'] === 'start' ? 0 : 1, $a['at']]);

        $issueIds = $pieces->pluck('issue_id')->filter()->unique()->all();
        $issues = $issueIds ? Issue::live()->whereIn('id', $issueIds)->orderByDesc('published_at')->get()
            ->map(fn (Issue $i) => ['title' => (string) $i->title, 'url' => Url::path($i->url()), 'at' => optional($i->published_at)->format('Y-m'),
                'n' => $pieces->where('issue_id', $i->id)->count()])->values()->all() : [];

        return ['events' => $events, 'issues' => $issues, 'count' => $pieces->count(), 'first' => $first ? $first->published_at->toDateString() : null];
    }

    /** "অক্টোবর ২০২৫" from "2025-10-12". */
    public static function month(string $date): string
    {
        return Feelings::monthLabel(substr($date, 0, 7));
    }

    /**
     * The published pieces as citations, newest first. @return list<array{id: int, bn: string, en: string, url: string, cert: ?string}>
     */
    public static function citations(Author $author, int $limit = 500): array
    {
        $pieces = Post::published()->whereHas('authors', fn ($q) => $q->whereKey($author->id))->with('issue')
            ->latest('published_at')->limit($limit)->get();
        $certs = Certificate::where('author_id', $author->id)->where('kind', 'publication')->whereNull('revoked_at')
            ->whereIn('post_id', $pieces->pluck('id'))->pluck('code', 'post_id');
        $bnName = $author->publicName();
        $enName = self::latinName($author);
        $out = [];
        foreach ($pieces as $p) {
            $issue = $p->issue && $p->issue->isLive() ? (string) $p->issue->title : '';
            $url = $p->url();
            $out[] = [
                'id' => $p->id, 'url' => $url, 'cert' => $certs[$p->id] ?? null,
                'bn' => $bnName.'। “'.$p->title.'”। হাতপাখা (ISSN '.self::ISSN.')'.($issue !== '' ? ', '.$issue : '').', '.Bn::date($p->published_at).'।',
                'en' => $enName.'. “'.$p->title.'”. Hatpakha (ISSN '.self::ISSN.')'.($issue !== '' ? ', '.$issue : '').', '.$p->published_at->timezone('Asia/Kolkata')->format('j F Y').'.',
            ];
        }

        return $out;
    }

    /** The name as the writer spells it in Latin letters (never made up from the Bengali). */
    public static function latinName(Author $author): string
    {
        $n = trim((string) $author->display_name);

        return $n !== '' && ! preg_match('/[\x{0980}-\x{09FF}]/u', $n) && ! str_contains($n, '@') ? $n : $author->publicName();
    }

    /** True when a Latin spelling of the name exists, to show beside the Bengali one. */
    public static function hasLatinName(Author $author): bool
    {
        return $author->display_name_bn && self::latinName($author) !== $author->publicName();
    }

    /** A QR code as rows of 0/1 (dark modules), for drawing it in the browser on the share pictures. @return list<string> */
    public static function qrRows(string $url): array
    {
        return rescue(function () use ($url) {
            $qr = new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions(['addQuietzone' => false]));
            $qr->addByteSegment($url);

            return array_map(fn (array $row) => implode('', array_map(fn ($b) => $b ? '1' : '0', $row)), $qr->getQRMatrix()->getMatrix(true));
        }, [], false);
    }

    /** Links a writer may give for a book or a piece elsewhere: https only, never ours, no short-link services. */
    public static function okLink(?string $url): bool
    {
        if ($url === null || $url === '') {
            return true;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_starts_with($url, 'https://') && mb_strlen($url) <= 200 && $host !== '' && filter_var($url, FILTER_VALIDATE_URL)
            && ! in_array($host, ['bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'is.gd', 'cutt.ly', 'rb.gy', 'shorturl.at', 'ow.ly'], true)
            && $host !== strtolower((string) parse_url(config('app.url'), PHP_URL_HOST)) && ! str_ends_with($host, 'hatpakha.com');
    }

    /** ISBN-10 or ISBN-13 with a correct check digit (hyphens and spaces ignored). */
    public static function okIsbn(?string $isbn): bool
    {
        $d = strtoupper((string) preg_replace('/[\s-]/', '', (string) $isbn));
        if ($d === '') {
            return true;
        }
        if (preg_match('/^\d{13}$/', $d)) {
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += (int) $d[$i] * ($i % 2 ? 3 : 1);
            }

            return (10 - $sum % 10) % 10 === (int) $d[12];
        }
        if (preg_match('/^\d{9}[\dX]$/', $d)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $sum += ($d[$i] === 'X' ? 10 : (int) $d[$i]) * (10 - $i);
            }

            return $sum % 11 === 0;
        }

        return false;
    }
}
