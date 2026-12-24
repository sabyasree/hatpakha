<?php

namespace App\Http\Controllers;

use App\Models\BanglaMonth;
use App\Models\FestivalTime;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\BanglaDate;
use App\Support\Bn;
use App\Support\FestivalPlan;
use App\Support\Url;
use Carbon\CarbonImmutable;

/** D303: বাংলা ক্যালেন্ডার: today, a month, a year; West Bengal (checked months only) and Bangladesh side by side. */
class BanglaCalendarController extends Controller
{
    public const FIRST_YEAR = 1433;   // the first year with pages (launch); earlier years are not offered

    private const EN_MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    public static function today(): CarbonImmutable
    {
        $t = CarbonImmutable::now('Asia/Kolkata');

        return CarbonImmutable::create($t->year, $t->month, $t->day);
    }

    /** ["আজ ১০ অগ্রহায়ণ ১৪৩৩", "(বাংলাদেশে ১১ অগ্রহায়ণ ১৪৩৩)"] for the home page (cached for the day). */
    public static function todayLine(): array
    {
        $d = self::today();

        return cache()->remember('bangla:today2:'.$d->toDateString(), 3600, function () use ($d) {
            $wb = BanglaDate::wb($d);
            $bd = BanglaDate::bd($d);

            // whose date it is shows on every screen; the other Bengal's date only where there is room (UX review)
            return $wb ? ($wb !== $bd ? ['আজ '.BanglaDate::text($wb).' (পশ্চিমবঙ্গ)', '· বাংলাদেশে '.BanglaDate::text($bd)] : ['আজ '.BanglaDate::text($wb), ''])
                : ['আজ '.BanglaDate::text($bd).' (বাংলাদেশ)', ''];   // until West Bengal is checked, say whose date it is on every screen
        });
    }

    public function index()
    {
        $d = self::today();
        $wb = BanglaDate::wb($d);
        $bd = BanglaDate::bd($d);
        [$y, $m] = $wb ? [$wb[0], $wb[1]] : [$bd[0], $bd[1]];
        $title = 'বাংলা ক্যালেন্ডার '.Bn::num((string) $bd[0]).': আজ বাংলা কত তারিখ, আজকের তিথি';
        // each calendar shows its own current month (on the days they fall in different months, the review found the Bangladesh tab a month behind)
        $grids = ['wb' => $wb ? self::grids($wb[0], $wb[1])['wb'] : null, 'bd' => self::grids($bd[0], $bd[1])['bd']];
        // timeless: Google keeps a snippet for days (SEO review)
        $seo = new Seo(image: asset('images/og/card-calendar.jpg'), title: $title,
            description: 'আজ বাংলা কত তারিখ: পশ্চিমবঙ্গ আর বাংলাদেশের বাংলা ক্যালেন্ডার পাশাপাশি, মাস, ঋতু আর পুজো-পার্বণ। Bangla calendar '.$bd[0].' ('.($bd[0] + 593).'-'.substr((string) ($bd[0] + 594), 2).').',
            jsonLd: array_values(array_filter([JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')], ['বাংলা ক্যালেন্ডার', BanglaDate::url()]]),
                // D482: the years that have a page
                JsonLd::itemList(array_map(fn ($yr) => ['name' => 'বাংলা ক্যালেন্ডার '.Bn::num((string) $yr), 'url' => BanglaDate::url($yr)], range(self::FIRST_YEAR, $bd[0] + 1)), 'বাংলা ক্যালেন্ডার')])));
        Ads::allow();

        $tithi = \App\Models\TithiDay::where('status', 'verified')->whereDate('day', $d->toDateString())->first();

        return view('janun.calendar.index', ['tithi' => $tithi,'nextFestival' => self::nextFestival(), 'd' => $d, 'wb' => $wb, 'bd' => $bd, 'grids' => $grids, 'year' => $y, 'month' => $m, 'seo' => $seo]);
    }

    public function year(int $year)
    {
        abort_unless(self::offered($year), 404);
        $rows = collect(range(1, 12))->map(function ($m) use ($year) {
            [$wbStart, $wbLen] = self::wbMonth($year, $m);
            $bdStart = BanglaDate::bdStart($year, $m);

            return ['month' => $m, 'wb' => $wbStart, 'wbLen' => $wbLen, 'bd' => $bdStart, 'bdLen' => BanglaDate::bdLengths($year + 594)[$m - 1]];
        });
        $from = $rows->first()['bd']->min($rows->first()['wb'] ?? $rows->first()['bd']);
        $to = BanglaDate::bdStart($year + 1, 1)->addDays(2);
        $gy = Bn::num((string) ($year + 593)).'-'.Bn::num(substr((string) ($year + 594), 2));
        // English years first: people search "bengali calendar 2027" (SEO review, 2026-11-27)
        $seo = new Seo(image: asset('images/og/card-calendar.jpg'), title: 'Bengali Calendar '.($year + 593).'-'.substr((string) ($year + 594), 2).' · বাংলা ক্যালেন্ডার '.Bn::num((string) $year).': মাস ও পার্বণ',
            description: 'বঙ্গাব্দ '.Bn::num((string) $year).': বৈশাখ থেকে চৈত্র, প্রতিটি মাস কবে শুরু, কত দিনের, পশ্চিমবঙ্গ আর বাংলাদেশে; পুজো-পার্বণ। Bangla Calendar '.$year.' ('.($year + 593).'-'.substr((string) ($year + 594), 2).').',
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')], ['বাংলা ক্যালেন্ডার', BanglaDate::url()], ['বঙ্গাব্দ '.Bn::num((string) $year), BanglaDate::url($year)]])]);
        Ads::allow();

        return view('janun.calendar.year', ['latin' => 'Bangla Calendar '.$year.' ('.($year + 593).'-'.substr((string) ($year + 594), 2).')', 'year' => $year, 'rows' => $rows, 'days' => self::events($from, $to), 'seo' => $seo]);
    }

    public function month(int $year, string $slug)
    {
        $m = array_search($slug, BanglaDate::SLUGS, true);
        abort_unless(self::offered($year) && $m !== false, 404);
        $m++;
        $name = BanglaDate::MONTHS[$m - 1];
        $bdStart = BanglaDate::bdStart($year, $m);
        $span = self::EN_MONTHS[$bdStart->month - 1].'-'.self::EN_MONTHS[$bdStart->addDays(29)->month - 1].' '.Bn::num((string) $bdStart->addDays(29)->year);
        $grids = self::grids($year, $m);
        // the month's own facts, so no two month pages read alike (SEO review)
        $range = fn ($g) => self::short($g['days'][0]['g']).'–'.self::short(end($g['days'])['g']).' ('.Bn::num((string) count($g['days'])).' দিন)';
        $first = collect($grids['wb']['days'] ?? [])->concat($grids['bd']['days'])->filter(fn ($d) => $d['events'])->sortBy(fn ($d) => $d['g']->toDateString())->first();
        $latin = BanglaDate::EN[$m - 1].' '.$year.' Bengali calendar';
        $desc = $name.' '.Bn::num((string) $year).' বাংলা ক্যালেন্ডার: '.($grids['wb'] ? 'পশ্চিমবঙ্গে '.$range($grids['wb']).', ' : '').'বাংলাদেশে '.$range($grids['bd']).', ঋতু '.BanglaDate::SEASONS[$m - 1].'।'
            .($first ? ' '.$first['events'][0][0].'।' : '').' '.$latin.'.';
        // D456: people ask "ফাল্গুন মাস কত দিনে"; the title and the page's first line answer it, per region when they differ
        $nBd = count($grids['bd']['days']);
        $nWb = $grids['wb'] ? count($grids['wb']['days']) : null;
        $days = $nWb !== null && $nWb !== $nBd ? 'বাংলাদেশে '.Bn::num((string) $nBd).', পশ্চিমবঙ্গে '.Bn::num((string) $nWb).' দিন' : Bn::num((string) $nBd).' দিন';
        $answer = $name.' '.Bn::num((string) $year).' '.($grids['wb'] ? 'পশ্চিমবঙ্গে '.$range($grids['wb']).', ' : '').'বাংলাদেশে '.$range($grids['bd']).'।';
        $seo = new Seo(image: asset('images/og/card-calendar.jpg'), title: $name.' মাস কত দিনে? '.Bn::num((string) $year).' সালে '.$days.' ('.strtr($span, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']).')',   // D383: people type the year as 2027
            description: \App\Support\JanunPlan::clip($desc, 160),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')], ['বাংলা ক্যালেন্ডার', BanglaDate::url()], ['বঙ্গাব্দ '.Bn::num((string) $year), BanglaDate::url($year)], [$name, BanglaDate::url($year, $m)]])]);
        Ads::allow();

        return view('janun.calendar.month', ['nextFestival' => self::nextFestival(), 'span' => $span, 'latin' => $latin, 'year' => $year, 'month' => $m, 'grids' => $grids, 'answer' => $answer, 'seo' => $seo]);
    }

    /** The next festival with a checked day: [name, day (Carbon), link to its page or the times page], or null. */
    public static function nextFestival(): ?array
    {
        // cached for a quarter of an hour, scalars only (D18): the home page and the calendar ask on every visit (code review)
        $c = cache()->remember('janun:next:'.self::today()->toDateString(), 900, fn () => ($n = self::nextFestivalNow()) ? [$n[0], $n[1]->toDateString(), Url::path((string) $n[2])] : false);

        return $c ? [$c[0], CarbonImmutable::parse($c[1]), Url::here((string) $c[2])] : null;   // D482: the cache keeps the path
    }

    private static function nextFestivalNow(): ?array
    {
        $f = FestivalPlan::upcoming()->first();
        if (! $f) {
            return null;
        }
        [$key, $name, , $rows] = $f;
        $day = $rows->map(fn ($t) => $t->day)->filter()->min();
        $page = \App\Models\JanunPage::live()->where('key', FestivalPlan::FESTIVALS[$key][1] ?? '')->first(['id', 'section', 'slug']);

        $link = FestivalPlan::yearRows($key, $f[2]) ? FestivalPlan::pageUrl($key, $f[2]) : ($page?->url() ?? Url::to('/janun/puja/pujor-somoy'));   // D308

        return $day ? [$name, CarbonImmutable::parse($day->toDateString()), $link] : null;
    }

    /** Years with pages: from launch to next year. */
    public static function offered(int $year): bool
    {
        return $year >= self::FIRST_YEAR && $year <= BanglaDate::bd(self::today())[0] + 1;
    }

    /** West Bengal month: [first day, length] when the month and the next are checked, else [null, null]. */
    public static function wbMonth(int $year, int $month): array
    {
        $rows = BanglaMonth::where('status', 'verified')->where(fn ($q) => $q->where(['year' => $year, 'month' => $month])
            ->orWhere(fn ($n) => $n->where(['year' => $month === 12 ? $year + 1 : $year, 'month' => $month === 12 ? 1 : $month + 1])))->orderBy('starts_on')->get();
        if ($rows->count() < 2) {
            return [null, null];
        }

        return [CarbonImmutable::parse($rows[0]->starts_on->toDateString()), (int) $rows[0]->starts_on->diffInDays($rows[1]->starts_on)];
    }

    /** One month in both calendars: ['wb' => grid|null, 'bd' => grid]. */
    public static function grids(int $year, int $month): array
    {
        [$wbStart, $wbLen] = self::wbMonth($year, $month);
        $bdStart = BanglaDate::bdStart($year, $month);
        $bdLen = BanglaDate::bdLengths($year + 594)[$month - 1];
        $events = self::events(($wbStart ?? $bdStart)->min($bdStart), ($wbStart ?? $bdStart)->max($bdStart)->addDays(32));
        // D310: each day's checked tithi (Kolkata)
        $tithis = \App\Models\TithiDay::where('status', 'verified')->whereDate('day', '>=', ($wbStart ?? $bdStart)->min($bdStart)->toDateString())->whereDate('day', '<=', ($wbStart ?? $bdStart)->max($bdStart)->addDays(32)->toDateString())
            ->get()->keyBy(fn ($t) => $t->day->toDateString());
        $grid = fn (CarbonImmutable $start, int $len, string $other) => ['year' => $year, 'month' => $month, 'lead' => $start->dayOfWeek, 'days' => collect(range(0, $len - 1))->map(function ($i) use ($start, $other, $events, $tithis) {
            $g = $start->addDays($i);

            $cal = $other === 'bd' ? 'wb' : 'bd';   // a calendar shows its own days and the shared ones

            return ['n' => $i + 1, 'g' => $g, 'today' => $g->equalTo(self::today()), 'other' => $other === 'bd' ? BanglaDate::bd($g) : BanglaDate::wb($g),
                'tithi' => isset($tithis[$g->toDateString()]) ? $tithis[$g->toDateString()]->text() : null,
                'events' => array_values(array_filter($events[$g->toDateString()] ?? [], fn ($e) => in_array($e[2], ['both', $cal], true)))];
        })->all()];

        return ['wb' => $wbStart ? $grid($wbStart, $wbLen, 'bd') : null, 'bd' => $grid($bdStart, $bdLen, 'wb')];
    }

    /** date => list of [name, link|null, where (both|wb|bd)] between two days: checked festival days (by the Kolkata পঞ্জিকা: wb) and the fixed days. */
    public static function events(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $out = [];
        $pages = \App\Models\JanunPage::live()->whereIn('key', collect(FestivalPlan::FESTIVALS)->pluck(1)->filter()->all())->get(['id', 'key', 'section', 'slug'])->keyBy('key');
        $livePages = FestivalPlan::livePages()->map(fn ($p) => $p[0].'|'.$p[1])->flip();   // once, not per row (code review)
        foreach (FestivalTime::where('status', 'verified')->whereDate('day', '>=', $from->toDateString())->whereDate('day', '<=', $to->toDateString())->orderBy('position')->get() as $t) {
            [$name, $pageKey] = FestivalPlan::FESTIVALS[$t->festival] ?? [null, null];
            if ($name) {
                $label = $t->festival === 'durga' || count(FestivalPlan::FESTIVALS[$t->festival][2]) > 1 ? $name.': '.$t->label : $name;
                $link = isset($livePages[$t->festival.'|'.$t->cycle]) ? FestivalPlan::pageUrl($t->festival, $t->cycle) : (isset($pages[$pageKey]) ? $pages[$pageKey]->url() : null);   // D308
                $out[$t->day->toDateString()][] = [$label, $link, 'wb'];
            }
        }
        for ($g = $from; $g->lte($to); $g = $g->addDay()) {
            foreach (BanglaDate::fixedDays($g, BanglaDate::wb($g), BanglaDate::bd($g)) as [$name, $where]) {
                $out[$g->toDateString()][] = [$name, null, $where];
            }
        }

        return $out;
    }

    /** "২৬ নভেম্বর" */
    public static function short(CarbonImmutable $g): string
    {
        return Bn::num((string) $g->day).' '.self::EN_MONTHS[$g->month - 1];
    }
}
