<?php

namespace App\Support;

use App\Http\Controllers\BanglaCalendarController;
use App\Models\Post;
use App\Models\Section;

/**
 * D443 (owner: "The magazine for the whole house"): /poribar/, one door for a family, above all a family abroad whose
 * children are growing up in another language. Each week it puts together, from what the site already has, a small
 * pack: one lesson of বাংলা শিখি with its print sheet, one children's poem and one children's story to read aloud,
 * and the grown-ups' reading. The week's choice follows the calendar (the same for everyone, a new one each Monday);
 * nothing is written for the page.
 */
final class FamilyPack
{
    public const PATH = '/poribar';

    public static function url(): string
    {
        return Url::to(self::PATH);
    }

    /** A number that changes every Monday (India's date). */
    public static function week(): int
    {
        $d = BanglaCalendarController::today();

        return (int) $d->isoWeekYear * 53 + (int) $d->isoWeek;
    }

    /** @return array{slug: string, n: int, unit: string, unitEn: string, title: string, url: string, sheet: string}|null */
    public static function lesson(?int $week = null): ?array
    {
        $all = LearnCourse::all();
        if ($all === []) {
            return null;
        }
        [$slug, $n] = $all[($week ?? self::week()) % count($all)];
        $unit = LearnCourse::unit($slug);
        $lesson = LearnCourse::lesson($slug, $n);

        return ['slug' => $slug, 'n' => $n, 'unit' => (string) ($unit['title'] ?? ''), 'unitEn' => (string) ($unit['en'] ?? ''), 'title' => (string) ($lesson['title'] ?? ''),
            'url' => LearnCourse::url($slug, $n), 'sheet' => LearnCourse::url($slug, null, '/print')];
    }

    /** One of the children's pieces, a poem or not, by the week. */
    public static function kids(bool $poem, ?int $week = null): ?Post
    {
        $ids = Post::published()->whereNull('serial_id')->where('noindex', false)
            ->whereHas('section', fn ($q) => $q->where('slug', Section::KIDS))
            ->when($poem, fn ($q) => $q->where('format', 'poem'), fn ($q) => $q->where('format', '!=', 'poem'))
            ->orderBy('id')->limit(300)->pluck('id');

        return $ids->isEmpty() ? null : Post::with(['authors', 'section'])->find($ids[($week ?? self::week()) % $ids->count()]);
    }

    /** @return array<string, mixed> */
    public static function thisWeek(): array
    {
        return [
            'lesson' => self::lesson(),
            'poem' => self::kids(true),
            'story' => self::kids(false),
            'piece' => rescue(fn () => Morning::piece(), null, false),
            'line' => rescue(fn () => BanglaCalendarController::todayLine(), null, false),
            'festival' => rescue(fn () => BanglaCalendarController::nextFestival(), null, false),
            'kidsUrl' => Section::where('slug', Section::KIDS)->first()?->url(),
            'lessons' => LearnCourse::count(),
        ];
    }
}
