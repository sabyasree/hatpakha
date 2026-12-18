<?php

namespace App\Support;

use App\Http\Controllers\BanglaCalendarController;
use App\Http\Controllers\HomeController;
use App\Models\Post;
use App\Models\Setting;
use App\Models\TithiDay;

/**
 * D441 (owner: "One morning page"): everything Hatpakha has for today on one page, /aaj/: the date in both Bengals
 * and the tithi, the piece of the day, today's serial episodes, what else is new, the day's games, a piece from this
 * week in an earlier year. Nothing is written for this page: every part is something the site already shows
 * somewhere, so a day with no episode or no checked tithi simply has no such part.
 */
final class Morning
{
    public const PATH = '/aaj';

    public static function url(): string
    {
        return Url::to(self::PATH);
    }

    /** The piece of the day, the same one the home page shows (the owner's pick when there is one). */
    public static function piece(): ?Post
    {
        $ids = HomeController::dayIds();
        $pick = json_decode((string) Setting::get('home.pick'), true) ?: [];
        $picked = ! empty($pick['post_id']) ? Post::published()->with(['authors', 'section'])->find($pick['post_id']) : null;

        return $picked ?? ($ids['poemOfDay'] ? Post::published()->with(['authors', 'section'])->find($ids['poemOfDay']) : null);
    }

    /** @return array<string, mixed> */
    public static function today(): array
    {
        $d = BanglaCalendarController::today();
        $start = \Carbon\CarbonImmutable::parse($d->toDateString(), 'Asia/Kolkata')->utc();   // India's midnight, as the database keeps time
        $piece = self::piece();
        $episodes = Post::published()->with(['serial', 'authors'])->whereNotNull('serial_id')
            ->where('published_at', '>=', $start)->orderBy('published_at')->limit(12)->get()
            ->filter(fn (Post $p) => $p->serial !== null)->values();
        $fresh = Post::published()->with(['authors', 'section'])->whereNull('serial_id')->where('noindex', false)
            ->where('published_at', '>=', $start->subDay())->when($piece, fn ($q) => $q->whereKeyNot($piece->id))
            ->latest('published_at')->limit(5)->get();
        $ids = HomeController::dayIds();
        $otd = json_decode((string) Setting::get('home.on_this_day'), true) ?: [];
        $otdId = $otd[$d->toDateString()] ?? $ids['onThisDay'];
        $games = collect(GameScores::suggest(null))->map(fn ($k) => GameScores::GAMES[$k] ?? null)->filter()->values()->all();

        return [
            'day' => $d,
            'weekday' => BanglaDate::WEEKDAYS[$d->dayOfWeek],
            'line' => rescue(fn () => BanglaCalendarController::todayLine(), null, false),
            'tithi' => rescue(fn () => TithiDay::where('status', 'verified')->whereDate('day', $d->toDateString())->first(), null, false),
            'festival' => rescue(fn () => BanglaCalendarController::nextFestival(), null, false),
            'piece' => $piece,
            'episodes' => $episodes,
            'fresh' => $fresh,
            'onThisDay' => $otdId ? Post::published()->with('authors')->whereKeyNot($piece?->id ?? 0)->find($otdId) : null,
            'games' => $games,
        ];
    }
}
