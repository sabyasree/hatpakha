<?php

namespace App\Http\Controllers;

use App\Models\JanunPage;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\FestivalPlan;
use App\Support\JanunPlan;
use App\Support\Url;

/** D301: /janun/ (all), /janun/{section}/ and /janun/{section}/{slug}/. Only published pages exist for readers. */
class JanunController extends Controller
{
    /** @return array<string, \Illuminate\Support\Collection> section => its live pages */
    public static function live(): array
    {
        $pages = JanunPage::live()->orderBy('publish_at')->get(['id', 'section', 'slug', 'title', 'kind', 'seo_description', 'publish_at', 'checked_at', 'body']);

        return collect(JanunPlan::SECTIONS)->keys()->mapWithKeys(fn ($s) => [$s => $pages->where('section', $s)->values()])->all();
    }

    /** Whether any page is live (cached ten minutes; the footer and other pages link only then). */
    public static function anyLive(): bool
    {
        return (bool) cache()->remember('janun:any', 600, fn () => JanunPage::live()->exists());
    }

    /** D413: whether a part has a live page, so a link may go straight to it (cached ten minutes, a scalar). */
    public static function sectionLive(string $section): bool
    {
        return (bool) rescue(fn () => cache()->remember('janun:live:'.$section, 600, fn () => JanunPage::live()->where('section', $section)->exists()), false, false);
    }

    /** The live page for a plan key, or null (for links from other pages). */
    public static function liveUrl(string $key): ?string
    {
        if (! self::anyLive()) {
            return null;
        }
        $p = JanunPage::live()->where('key', $key)->first(['id', 'section', 'slug']);

        return $p?->url();
    }

    /**
     * The hub (redesigned 2026-12-11 with a UX panel: findability, phone and accessibility, brand). Every query is made
     * here, none in the template; the hub never loads page bodies. A search (?q=) is answered on the server, so it
     * works without JavaScript; its result page is noindex and points to /janun/.
     */
    public function index(\Illuminate\Http\Request $request)
    {
        $order = array_flip(JanunPlan::order(\Carbon\CarbonImmutable::now('Asia/Kolkata')));   // pages that went live together: the season's first (D383)
        $pages = JanunPage::live()->get(['id', 'key', 'section', 'slug', 'title', 'seo_description', 'publish_at'])
            ->sortBy(fn ($p) => [-$p->publish_at->getTimestamp(), $order[$p->key] ?? PHP_INT_MAX])->values();
        $tools = self::tools();
        $q = trim(mb_substr(preg_replace('/\s+/u', ' ', (string) $request->query('q', '')), 0, 60));
        $results = null;
        if ($q !== '') {
            $needle = mb_strtolower($q);
            $hit = fn (string $text) => str_contains(mb_strtolower($text), $needle);
            $results = collect($tools)->filter(fn ($t) => $hit($t['kicker'].' '.$t['label']))->map(fn ($t) => ['title' => $t['kicker'].': '.$t['label'], 'url' => $t['url'], 'where' => 'কাজের জিনিস'])
                ->concat($pages->filter(fn ($p) => $hit($p->title.' '.$p->seo_description))->sortByDesc(fn ($p) => $hit($p->title))
                    ->map(fn ($p) => ['title' => $p->title, 'url' => $p->url(), 'where' => $p->sectionName()]))
                ->take(40)->values();
        }
        $seo = new Seo(image: asset('images/og/card-janun.jpg'), title: 'জেনে রাখুন: বাংলা ক্যালেন্ডার, বাংলা শিখি, প্রবাদ, পুজোর মন্ত্র',
            description: 'বাংলা ক্যালেন্ডার ও তিথি, ছোটদের বাংলা শিখি, প্রবাদ-প্রবচন ও বাগধারার অর্থ, শুদ্ধ বানান, পুজোর নিয়ম ও মন্ত্র অর্থসহ, ছাত্রছাত্রীদের ভাবসম্প্রসারণ ও রচনা।',
            canonical: Url::to('/janun'), noindex: $q !== '',
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')]]),
                ...($q !== '' ? [] : [JsonLd::listPage('জেনে রাখুন', Url::to('/janun'), 'বাংলা প্রবাদ, বাগধারা, বানান, পুজোর নিয়ম ও মন্ত্র, আর ছাত্রছাত্রীদের পাঠ।', $pages->take(100)->map(fn ($p) => ['name' => (string) $p->title, 'url' => $p->url()])->all(), 'bn')])]);   // D482: the newest hundred pages, in the order shown
        Ads::allow();

        return view('janun.index', [
            'seo' => $seo, 'q' => $q, 'results' => $results, 'tools' => $tools, 'total' => $pages->count(),
            'sections' => collect(JanunPlan::SECTIONS)->map(fn ($s, $key) => ['name' => $s[0], 'kicker' => $s[1], 'pages' => $pages->where('section', $key)->values()])
                ->filter(fn ($s) => $s['pages']->isNotEmpty())->all(),
            'fresh' => ($fresh = $pages->filter(fn ($p) => $p->publish_at->greaterThanOrEqualTo(now()->subDays(7)))->take(5)->values())
                ->pluck('section')->unique()->count() > 1 ? $fresh : collect(),   // from one part only, it would repeat that part's first rows
            'today' => BanglaCalendarController::todayLine(), 'next' => BanglaCalendarController::nextFestival(),
        ]);
    }

    /** The always-useful tools of the hub, only those that are live: kicker, label, address. */
    private static function tools(): array
    {
        $t = [];
        foreach (\App\Models\HolidayList::where('year', '>=', now()->year)->get()->filter->isLive()->sortBy('year')->take(2) as $hl) {   // D314
            $t[] = ['kicker' => 'সরকারি ছুটি '.\App\Support\Bn::num((string) $hl->year), 'label' => $hl->name(), 'url' => $hl->url()];
        }
        if ($gs = GreetingController::live()->first()) {   // D315
            $t[] = ['kicker' => 'শুভেচ্ছা বার্তা, ছবিসহ', 'label' => $gs->name(), 'url' => Url::to('/janun/greetings')];
        }
        if (\App\Models\NamePage::where('status', 'live')->get()->contains->isLive()) {   // D316
            $t[] = ['kicker' => 'নাম ও অর্থ', 'label' => 'ছেলে ও মেয়েদের বাংলা নাম', 'url' => Url::to('/janun/names')];
        }
        $t[] = ['kicker' => 'বাংলা শিখি · বিনা পয়সায়', 'label' => 'কার, ফলা, যুক্তাক্ষর', 'url' => Url::to('/janun/learn-bengali')];   // D317
        if (FestivalPlan::pageLive()) {   // D302
            $t[] = ['kicker' => 'পুজোর তিথি ও সময়', 'label' => 'আপনার দেশের ঘড়িতে', 'url' => Url::to('/janun/puja/pujor-somoy')];
        }

        return $t;
    }

    public function section(string $section)
    {
        $pages = self::live()[$section] ?? collect();
        // the puja part opens as soon as the times page does (that page links here), even before its first guide is live
        abort_if($pages->isEmpty() && ! ($section === 'puja' && (FestivalPlan::pageLive() || FestivalPlan::livePages()->isNotEmpty())), 404);
        [$name, $kicker, $intro] = JanunPlan::SECTIONS[$section];
        $seo = new Seo(image: asset('images/og/card-janun.jpg'), alternates: $section === 'puja' ? ['en' => Url::to('/festivals')] : [], title: $name.': '.$kicker, description: JanunPlan::clip($intro),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')], [$name, Url::to('/janun/'.$section)]]),
                JsonLd::listPage($name, Url::to('/janun/'.$section), JanunPlan::clip($intro), $pages->take(200)->map(fn ($p) => ['name' => (string) $p->title, 'url' => $p->url()])->values()->all(), 'bn')]);   // D482
        Ads::allow();

        return view('janun.section', ['section' => $section, 'name' => $name, 'intro' => $intro, 'pages' => $pages, 'live' => self::live(), 'seo' => $seo]);
    }

    /** D302: the coming festivals' checked times, live once two festivals have them. */
    public function times()
    {
        $festivals = FestivalPlan::upcoming();
        abort_unless(FestivalPlan::pageLive(), 404);
        $url = Url::to('/janun/puja/pujor-somoy');
        $seo = new Seo(image: asset('images/og/card-puja.jpg'), alternates: ['en' => Url::to('/festivals/puja-time')], title: 'পুজোর তিথি ও সময়: পৃথিবীর যে কোনো দেশের ঘড়িতে',
            description: JanunPlan::clip('দুর্গাপুজো, সরস্বতী পুজো, কালীপুজো, লক্ষ্মী পুজোর তিথি শুরু ও শেষের সময়, আমেরিকা, ব্রিটেন, জাপান বা যে কোনো দেশের নিজের সময়ে, প্রকাশিত সূত্রে মিলিয়ে।'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')], ['পুজো-পার্বণ', Url::to('/janun/puja')], ['পুজোর তিথি ও সময়', $url]])]);
        Ads::allow();

        return view('janun.times', ['festivals' => $festivals, 'seo' => $seo]);
    }

    /** D302: a free printable booklet of a puja page (steps, checked mantras, times, QR), for homes and associations. */
    public function booklet(string $slug)
    {
        $p = JanunPage::live()->where('section', 'puja')->where('slug', $slug)->where('kind', 'guide')->firstOrFail();
        $b = (array) $p->body;
        $sections = collect((array) ($b['sections'] ?? []))->filter(fn ($s) => ! empty($s['steps']) || ! empty($s['mantras']))->values();
        abort_if($sections->isEmpty(), 404);
        $festival = collect(FestivalPlan::FESTIVALS)->search(fn ($f) => $f[1] === $p->key);

        return response()->view('janun.booklet', ['p' => $p, 'b' => $b, 'sections' => $sections,
            'times' => $festival ? FestivalPlan::upcoming($festival)->take(1) : collect(), 'qr' => \App\Support\IssueBook::qr($p->url())])
            ->header('X-Robots-Tag', 'noindex, follow');
    }

    public function page(string $section, string $slug)
    {
        $p = JanunPage::live()->where('section', $section)->where('slug', $slug)->first();
        if (! $p) {
            // 2026-12-01: a page taken off while its mantra waits for a check or the owner: its part of জেনে রাখুন, for now (302, it comes back)
            $off = JanunPage::where('section', $section)->where('slug', $slug)->where('status', 'held')->whereNotNull('check')->get()
                ->first(fn ($x) => ! empty(((array) $x->check)['taken_down']));
            abort_unless($off, 404);

            return redirect(Url::to('/janun/'.$section), 302);
        }

        return $this->render($p);
    }

    /** The owner reads a held page in /desk before deciding (the mantras that did not pass are shown, marked). */
    public function preview(\Illuminate\Http\Request $request, JanunPage $page)
    {
        abort_unless($request->user()?->hasRole(\App\Enums\Role::Admin), 403);

        return response($this->render($page, true)->render())
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function render(JanunPage $p, bool $preview = false)
    {
        $section = $p->section;
        $seo = new Seo(image: asset('images/og/card-janun.jpg'), title: $p->seo_title ?: $p->title, description: (string) $p->seo_description, type: 'article',
            jsonLd: array_merge([JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')], [$p->sectionName(), Url::to('/janun/'.$section)], [$p->title, $p->url()]])], JsonLd::janunPage($p)),
            publishedAt: $p->publish_at?->toIso8601String(), canonical: $p->url(), noindex: $preview);
        if (! $preview) {
            Ads::allow();
        }
        // pages on the same subject first, from any part (SEO review), then the newest of this part
        $related = JanunPlan::related($p->key);
        $siblings = JanunPage::live()->whereIn('key', $related)->get(['id', 'key', 'section', 'slug', 'title'])->sortBy(fn ($x) => array_search($x->key, $related, true))
            ->concat(JanunPage::live()->where('section', $section)->whereKeyNot($p->id)->whereNotIn('key', $related)->orderByDesc('publish_at')->limit(4)->get(['id', 'key', 'section', 'slug', 'title']))
            ->take(5)->values();
        $desk = \App\Models\Author::where('is_desk', true)->where('slug', 'hatpakha-desk')->first();
        $festival = collect(FestivalPlan::FESTIVALS)->search(fn ($f) => $f[1] === $p->key);
        $times = $festival ? FestivalPlan::upcoming($festival)->take(1) : collect();
        $printable = $section === 'puja' && $p->kind === 'guide' && collect((array) ($p->body['sections'] ?? []))->contains(fn ($s) => ! empty($s['steps']) || ! empty($s['mantras']));

        return view('janun.page', ['preview' => $preview, 'times' => $times, 'printable' => $printable && ! $preview, 'p' => $p, 'b' => (array) $p->body, 'siblings' => $siblings, 'seo' => $seo, 'deskUrl' => $desk?->url() ?? Url::to('/about')]);
    }
}
