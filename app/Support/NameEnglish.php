<?php

namespace App\Support;

use App\Models\NamePage;
use Illuminate\Support\Collection;

/**
 * US readers plan, item 3 (owner, 2026-12-05: "Do 1,2,3"): the checked baby names (D316) in English for parents who
 * search in English: /bengali-baby-names/ and /bengali-baby-names/{boy|girl}-names-{a-z}/.
 *
 * A page is one ENGLISH first letter of the English spelling ("starting with A" is what people search), so it can
 * draw on more than one Bengali letter page (অ and আ names are both written with A; শ and স names both start with S).
 * Only Bengali pages that are live and have NamePlan::MIN_NAMES checked names are used, and an English page needs that
 * many names itself; otherwise it is a 404 and not in the sitemap. Nothing is added to the data: the English spelling,
 * the Bengali script, the English meaning and the origin are the ones already printed on the Bengali page.
 *
 * hreflang: an English page and a Bengali page name each other only when each is the other's main twin (the Bengali
 * page that gives the English page most of its names, and the English page that gets most of the Bengali page's names).
 */
final class NameEnglish
{
    public const BASE = '/bengali-baby-names';

    /** The origin label as the Bengali page prints it => in English. */
    public const ORIGIN = ['সংস্কৃত' => 'Sanskrit', 'বাংলা' => 'Bengali', 'আরবি' => 'Arabic', 'ফারসি' => 'Persian', 'অন্য' => 'Other'];

    public static function url(?string $gender = null, ?string $letter = null): string
    {
        return Url::to(self::BASE.($gender ? '/'.$gender.'-names-'.$letter : ''));
    }

    public static function title(string $gender, string $letter): string
    {
        return 'Bengali '.NamePlan::GENDERS[$gender][1].' Names Starting with '.strtoupper($letter).', with Meanings';
    }

    /** The English first letter of a name's English spelling ('' when it has none). */
    public static function initial(array $n): string
    {
        return preg_match('/[A-Za-z]/', (string) ($n['roman'] ?? ''), $m) ? strtolower($m[0]) : '';
    }

    /** Bengali letter pages that may feed the English pages: live, with at least MIN_NAMES checked names. */
    public static function sources(): Collection
    {
        return NamePage::where('status', 'live')->get()->filter(fn ($p) => $p->isLive() && count($p->checked()) >= NamePlan::MIN_NAMES)
            ->sortBy(fn ($p) => array_search($p->letter, array_keys(NamePlan::LETTERS), true))->values();
    }

    /**
     * Every English page that has enough names: "gender|letter" => [gender, letter, names (sorted by English
     * spelling, each with 'from' = its Bengali page), main Bengali page], ordered boys then girls, A to Z.
     *
     * @return Collection<string, array{gender: string, letter: string, names: array, main: NamePage}>
     */
    public static function pages(?Collection $sources = null): Collection
    {
        $sources ??= self::sources();
        $out = collect();
        foreach (array_keys(NamePlan::GENDERS) as $g) {
            $byLetter = [];
            foreach ($sources->where('gender', $g) as $p) {
                foreach ($p->checked() as $n) {
                    if (($l = self::initial($n)) !== '') {
                        $byLetter[$l][] = $n + ['from' => $p];
                    }
                }
            }
            ksort($byLetter);
            foreach ($byLetter as $l => $names) {
                if (count($names) < NamePlan::MIN_NAMES) {
                    continue;
                }
                $names = collect($names)->sort(fn ($x, $y) => strnatcasecmp($x['roman'], $y['roman']) ?: strcmp($x['bn'], $y['bn']))->values()->all();
                $counts = collect($names)->countBy(fn ($n) => $n['from']->letter);
                $main = $counts->keys()->sortBy(fn ($k) => [-$counts[$k], array_search($k, array_keys(NamePlan::LETTERS), true)])->first();
                $out->put($g.'|'.$l, ['gender' => $g, 'letter' => (string) $l, 'names' => $names,
                    'main' => $sources->first(fn ($p) => $p->gender === $g && $p->letter === $main)]);
            }
        }

        return $out;
    }

    /** The English page most of this Bengali page's names go to, if it exists; [url, title, mutual hreflang pair?]. */
    public static function twinOf(NamePage $p, ?Collection $pages = null): ?array
    {
        $pages ??= self::pages();
        $mine = $pages->filter(fn ($e) => $e['gender'] === $p->gender)
            ->map(fn ($e) => collect($e['names'])->filter(fn ($n) => $n['from']->is($p))->count())->filter()->sortDesc();
        if ($mine->isEmpty()) {
            return null;
        }
        $e = $pages[$mine->keys()->first()];

        return [self::url($e['gender'], $e['letter']), self::title($e['gender'], $e['letter']), $e['main']?->is($p) ?? false];
    }
}
