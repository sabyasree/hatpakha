<?php

namespace App\Support;

use App\Http\Controllers\BanglaCalendarController;
use App\Models\Post;
use App\Models\ReaderPrompt;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * D487: "আজ হাতপাখায়", the four picture cards under the home page's banner: today's piece, today's games, this week's
 * পাঠকের কলম and the day's lesson of বাংলা শিখি. Everything is read from what the site already has; nothing is written
 * for the cards. The games and পাঠকের কলম cards carry what the two separate boxes on the home page said before
 * (D174, D175, D266, D330, D449), so nothing a reader relied on is lost.
 */
final class HomeToday
{
    /** The heading's date in parts: the Bengali date as the calendar strip said it (D303, D310), then the weekday and the day. */
    public static function dateLine(): array
    {
        $d = BanglaCalendarController::today();
        $line = rescue(fn () => BanglaCalendarController::todayLine(), null, false);

        return [
            'bn' => $line ? (string) $line[0] : '',            // "আজ ১০ অগ্রহায়ণ ১৪৩৩ (পশ্চিমবঙ্গ)": whose date it is, on every screen
            'other' => $line ? (string) ($line[1] ?? '') : '',  // "· বাংলাদেশে …": only where there is room (D310's UX review)
            'day' => BanglaDate::WEEKDAYS[$d->dayOfWeek].', '.Bn::num((string) $d->day).' '.Bn::MONTHS[$d->month - 1],
        ];
    }

    /**
     * The piece card. D490 (UX review: "আজকের লেখা" named two pieces): the piece of the day, the same one /aaj/ and the
     * box under a piece name (Morning::piece: the owner's pick, else the day's rotation). The card says "আজকের লেখা"
     * only when that piece came out today (India's day); for an older piece it says "আজ পড়ুন". With no piece of the
     * day: the newest piece that came out today, a piece of its own before a serial episode; on a day with nothing
     * new yet, the newest piece, and the card says "নতুন লেখা", never "আজকের".
     *
     * @param  Collection<int, Post>  $newest  the newest pieces, newest first
     * @return array{post: Post, today: bool, label: string}|null
     */
    public static function piece(Collection $newest): ?array
    {
        $start = BanglaCalendarController::today()->shiftTimezone('Asia/Kolkata')->utc();
        if ($day = rescue(fn () => Morning::piece(), null, false)) {
            $today = (bool) ($day->published_at && $day->published_at->gte($start));

            return ['post' => $day, 'today' => $today, 'label' => $today ? 'আজকের লেখা' : 'আজ পড়ুন'];
        }
        if ($newest->isEmpty()) {
            return null;
        }
        $ofToday = $newest->filter(fn (Post $p) => $p->published_at && $p->published_at->gte($start))->values();
        $own = fn (Collection $c) => $c->first(fn (Post $p) => ! $p->serial_id) ?? $c->first();
        if ($ofToday->isNotEmpty()) {
            return ['post' => $own($ofToday), 'today' => true, 'label' => 'আজকের লেখা'];
        }

        return ['post' => $own($newest), 'today' => false, 'label' => 'নতুন লেখা'];
    }

    /** "২৮ ডিসেম্বর": a day in India's time, without the year and the hour. */
    private static function dayOnly(\DateTimeInterface $at): string
    {
        $d = \Illuminate\Support\Carbon::instance($at)->setTimezone('Asia/Kolkata');

        return Bn::num((string) $d->day).' '.Bn::MONTHS[$d->month - 1];
    }

    /**
     * The games card: the three games the day suggests (for a signed-in player, the ones they play) and how the
     * player's day stands (D330).
     *
     * @return array{names: list<string>, total: ?int, done: int}
     */
    public static function games(?User $user): array
    {
        $names = collect(rescue(fn () => GameScores::suggest($user), ['word', 'banan', 'riddle'], false))
            ->map(fn ($k) => GameScores::GROUPS[$k][0] ?? GameScores::GAMES[$k] ?? null)->filter()
            ->map(fn ($name) => Doors::menuWord($name))->values()->all();   // D493: a card names a game as the menu does
        $today = $user ? rescue(fn () => GameScores::today($user), null, false) : null;

        return [
            'names' => $names ?: [Doors::nav('/khela'), 'ধাঁধা', 'শব্দজব্দ'],
            'total' => $today ? (int) $today['total'] : null,
            'done' => $today ? collect($today['groups'])->where('done', true)->count() : 0,
        ];
    }

    /**
     * পাঠকের কলম, in the three states the home page has had since D266 and D449:
     *   picks   the week's picks came out in the last 30 hours: the best one is quoted
     *   open    a theme is open: its question and when it closes
     *   between no theme is open: when the next one comes and, when an earlier week has picks, the best of them
     *
     * @return array{state: string, url: string, label: string, pill: ?string, quote: ?string, title: string, cta: string}
     */
    public static function kolom(): array
    {
        $quote = fn (?string $body) => $body === null ? null : Str::limit(trim(preg_replace('/\s+/u', ' ', $body)), 70);
        $last = ReaderPrompt::where('status', 'published')->where('published_at', '>', now()->subHours(30))->latest('published_at')->first();
        if ($top = $last?->picked()->first()) {
            return ['state' => 'picks', 'url' => $last->url(), 'label' => 'পাঠকের কলম · এ সপ্তাহের সেরা', 'pill' => null,
                'quote' => $quote($top->body), 'title' => '— '.$top->shownName(), 'cta' => 'দশটি লেখা পড়ুন'];
        }
        $open = ReaderPrompt::current();
        if ($open && $open->isOpen()) {
            // D490: on a phone the pill names the day alone (pillShort: the full line was cut there); wider screens keep the hour
            return ['state' => 'open', 'url' => Url::to('/kolom').'#form', 'label' => 'এ সপ্তাহের প্রশ্ন · পাঠকের কলম',
                'pill' => $open->closes_at ? 'শেষ '.$open->deadlineLabel() : null, 'pillShort' => $open->closes_at ? 'শেষ '.self::dayOnly($open->closes_at) : null, 'quote' => $open->title,
                'title' => ReaderPrompt::KINDS[$open->kind].': এক মিনিটে লিখুন', 'cta' => 'লিখুন'];
        }
        $past = ReaderPrompt::where('status', 'published')->latest('published_at')->first();
        if ($pastTop = $past?->picked()->first()) {
            return ['state' => 'between', 'url' => $past->url(), 'label' => 'পাঠকের কলম', 'pill' => 'নতুন বিষয় সোমবার সকালে',
                'quote' => $quote($pastTop->body), 'title' => '— '.$pastTop->shownName().' · “'.$past->title.'”', 'cta' => 'পাঠকদের লেখা পড়ুন'];
        }

        return ['state' => 'between', 'url' => Url::to('/kolom'), 'label' => 'পাঠকের কলম', 'pill' => 'নতুন বিষয় সোমবার সকালে',
            'quote' => null, 'title' => 'এ সপ্তাহের লেখা নেওয়া শেষ', 'cta' => 'পাঠকের কলম দেখুন'];
    }

    /**
     * The day's lesson of বাংলা শিখি: the course in its own order, one lesson a day, round and round, so the card is
     * never the same two days running and a family that follows it walks the course from the first letter.
     *
     * @return array{url: string, unit: string, title: string, letters: list<string>}|null
     */
    public static function lesson(?\DateTimeInterface $day = null): ?array
    {
        return rescue(function () use ($day) {
            $all = LearnCourse::all();
            if (! $all) {
                return null;
            }
            $d = \Carbon\CarbonImmutable::instance($day ?? BanglaCalendarController::today());
            [$slug, $n] = $all[intdiv($d->getTimestamp() + $d->getOffset(), 86400) % count($all)];
            $unit = LearnCourse::unit($slug);
            $lesson = LearnCourse::lesson($slug, $n);

            return ['url' => LearnCourse::url($slug, $n), 'unit' => (string) $unit['title'], 'title' => (string) $lesson['title'],
                'letters' => array_slice(array_values(array_filter((array) ($lesson['new'] ?? []), fn ($l) => is_string($l) && $l !== '')), 0, 2)];
        }, null, false);
    }
}
