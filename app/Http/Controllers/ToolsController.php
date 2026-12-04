<?php

namespace App\Http\Controllers;

use App\Models\BanglaMonth;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\BanglaDate;
use App\Support\BengaliBasics;
use App\Support\Bn;
use App\Support\Tools;
use App\Support\Url;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** D376: হাতপাখার টুলস: a page per tool, each with its steps and questions; the writing never leaves the reader's browser. */
class ToolsController extends Controller
{
    /** The first and last Gregorian days the Bangladesh date is given for (the revised calendar starts with 1426). */
    public const BD_FROM = '2019-04-14';

    public const BD_TO = '2100-04-13';

    public function index()
    {
        $seo = new Seo(
            title: 'বাংলা টুলস: বাংলা লেখার বিনামূল্যের টুল · Bangla Tools',
            description: 'বাংলায় লেখার বিনামূল্যের টুল: বিজয় ⇄ ইউনিকোড (Word ফাইলসহ), বাংলা টাইপিং, টাকার অঙ্ক কথায়, শব্দ গণনা আর বাংলা তারিখ। লেখা কোথাও যায় না।',
            image: asset('images/og/card-learn.jpg'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['বাংলা টুলস', Tools::url()]]),
                ['@type' => 'ItemList', 'itemListElement' => collect(Tools::LIST)->keys()->values()->map(fn ($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => Tools::url($s), 'name' => Tools::LIST[$s]['name']])->all()]],
        );
        Ads::allow();

        return view('tools.index', compact('seo'));
    }

    public function bijoy()
    {
        return $this->tool('bijoy-converter', 'বিজয় থেকে ইউনিকোড কনভার্টার · Bijoy to Unicode Converter',
            'বিজয় থেকে ইউনিকোড, ইউনিকোড থেকে বিজয়: লেখা পেস্ট করুন বা পুরো Word ফাইল দিন, সাজসজ্জা ঠিক থাকে। বিনামূল্যে। Bijoy to Unicode, Unicode to Bijoy.');
    }

    public function numbers()
    {
        $ones = [0 => 'শূন্য'] + array_slice(BengaliBasics::NUMBERS, 0, 99, true);
        $onesBd = array_replace($ones, array_intersect_key(BengaliBasics::NUMBERS_BD, $ones));

        return $this->tool('bangla-number-to-words', 'সংখ্যা কথায়: টাকার অঙ্ক বাংলায় (Number to Words)',
            'টাকার অঙ্ক কথায়, চেক বা রসিদের মতো: ১২৫০০ → বারো হাজার পাঁচ শত টাকা মাত্র। লক্ষ-কোটি, পয়সা, ইংরেজিতেও (amount in words)।',
            ['ones' => array_values($ones), 'onesBd' => array_values($onesBd), 'hundred' => BengaliBasics::NUMBERS, 'bd' => BengaliBasics::NUMBERS_BD],
            request()->has('n'));   // ?n=… is the same page with a number filled in (a ?fbclid= visit stays indexable)
    }

    public function counter()
    {
        return $this->tool('bangla-word-counter', 'বাংলা শব্দ গণনা ও অক্ষর গণনা · Bangla Word Counter',
            'বাংলা লেখায় কটা শব্দ, অক্ষর, ক্যারেক্টার, বাক্য আর লাইন, সঙ্গে সঙ্গে দেখুন। বারবার আসা শব্দও। বিনামূল্যে Bangla word counter.');
    }

    public function date(Request $request)
    {
        $today = BanglaCalendarController::today();
        $error = null;
        $forward = null;
        $reverse = null;

        // ইংরেজি → বাংলা (the reader's date, or today)
        $asked = $request->query('date');
        $day = $today;
        if (is_string($asked) && $asked !== '') {
            $parsed = preg_match('/^\d{4}-\d{2}-\d{2}$/', $asked) && checkdate((int) substr($asked, 5, 2), (int) substr($asked, 8, 2), (int) substr($asked, 0, 4))
                ? CarbonImmutable::createFromFormat('!Y-m-d', $asked) : null;
            if (! $parsed) {
                $error = 'তারিখটা বোঝা গেল না। ক্যালেন্ডার থেকে বেছে নিন।';
            } elseif ($asked < self::BD_FROM || $asked > self::BD_TO) {
                $error = '১৪ এপ্রিল ২০১৯ থেকে ১৩ এপ্রিল ২১০০-এর মধ্যে একটা তারিখ বেছে নিন।';
            } else {
                $day = $parsed;
            }
        }
        $forward = $this->describe($day);

        // বাংলা → ইংরেজি
        if ($request->filled('sal')) {
            $y = (int) self::ascii((string) $request->query('sal'));
            $m = (int) $request->query('mas');
            $d = (int) self::ascii((string) $request->query('din'));
            $where = $request->query('where') === 'wb' ? 'wb' : 'bd';
            $reverse = ['y' => $y, 'm' => $m, 'd' => $d, 'where' => $where, 'date' => null, 'error' => null];
            if ($m < 1 || $m > 12 || $d < 1 || $y < 1426 || $y > 1506) {
                $reverse['error'] = 'সন ১৪২৬ থেকে ১৫০৬-এর মধ্যে, আর মাস ও তারিখ ঠিকঠাক দিন।';
            } elseif ($where === 'bd') {
                $len = BanglaDate::bdLengths($y + 594)[$m - 1];
                $d > $len ? $reverse['error'] = BanglaDate::MONTHS[$m - 1].' '.Bn::num((string) $y).' (বাংলাদেশ) মাসে '.Bn::num((string) $len).' দিন।'
                    : $reverse['date'] = BanglaDate::bdStart($y, $m)->addDays($d - 1);
            } else {
                $rows = BanglaMonth::where('status', 'verified')->orderBy('starts_on')->get();
                $row = $rows->first(fn ($r) => $r->year === $y && $r->month === $m);
                $next = $row ? $rows->first(fn ($r) => $r->starts_on->gt($row->starts_on)) : null;
                if (! $row || ! $next) {
                    $reverse['error'] = 'পশ্চিমবঙ্গের এই মাসটা এখনও পঞ্জিকার সঙ্গে মেলানো হয়নি, তাই তারিখ দিচ্ছি না।';
                } else {
                    $len = (int) $row->starts_on->diffInDays($next->starts_on);
                    $d > $len ? $reverse['error'] = BanglaDate::MONTHS[$m - 1].' '.Bn::num((string) $y).' (পশ্চিমবঙ্গ) মাসে '.Bn::num((string) $len).' দিন।'
                        : $reverse['date'] = CarbonImmutable::parse($row->starts_on->toDateString())->addDays($d - 1);
                }
            }
            if ($reverse['date']) {
                $reverse['text'] = $this->english($reverse['date']);
            }
        }

        $title = 'ইংরেজি থেকে বাংলা তারিখ · English to Bangla Date Converter';
        $description = 'ইংরেজি তারিখ থেকে বাংলা তারিখ, বার আর ঋতু, বাংলাদেশ ও পশ্চিমবঙ্গ দুই ক্যালেন্ডারে (২০১৯–২১০০); বাংলা থেকে ইংরেজিও। Date converter.';
        // an answer page (?date=…) is for the reader, not for search: one indexed page, the tool itself
        $noindex = $request->hasAny(['date', 'sal', 'mas', 'din', 'where']);   // not ?fbclid= or ?utm_

        return $this->tool('bangla-date-converter', $title, $description, compact('forward', 'reverse', 'error', 'today', 'day') + ['asked' => $asked], $noindex);
    }

    /** One Gregorian day in both Bengali calendars. */
    private function describe(CarbonImmutable $g): array
    {
        $bd = BanglaDate::bd($g);
        $wb = BanglaDate::wb($g);

        return [
            'english' => $this->english($g),
            'weekday' => BanglaDate::WEEKDAYS[$g->dayOfWeek],
            'bd' => BanglaDate::text($bd), 'bdSeason' => BanglaDate::SEASONS[$bd[1] - 1], 'bdUrl' => BanglaCalendarController::offered($bd[0]) ? BanglaDate::url($bd[0], $bd[1]) : null,
            'wb' => $wb ? BanglaDate::text($wb) : null, 'wbSeason' => $wb ? BanglaDate::SEASONS[$wb[1] - 1] : null, 'wbUrl' => $wb && BanglaCalendarController::offered($wb[0]) ? BanglaDate::url($wb[0], $wb[1]) : null,
            'iso' => $g->toDateString(),
        ];
    }

    private static function ascii(string $s): string
    {
        return strtr(trim($s), ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
    }

    private function english(CarbonImmutable $g): string
    {
        $months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

        return Bn::num((string) $g->day).' '.$months[$g->month - 1].' '.Bn::num((string) $g->year).', '.BanglaDate::WEEKDAYS[$g->dayOfWeek];
    }

    /** D360 বাংলা টাইপিং, now with the same steps, questions and data as the other tools (SEO review). */
    public function typing()
    {
        return $this->tool('bangla-typing', 'বাংলা টাইপিং অনলাইন: ইংরেজি অক্ষরে বাংলা · Bangla Typing',
            'ইংরেজি অক্ষরে লিখুন, বাংলা হয়ে যাবে: ami → আমি। যুক্তাক্ষর, বানানের বিকল্প, বাংলা অঙ্ক। কিছু ইনস্টল করতে হয় না। Bangla typing online.', view: 'typing');
    }

    private function tool(string $slug, string $title, string $description, array $data = [], bool $noindex = false, ?string $view = null)
    {
        $t = Tools::LIST[$slug];
        $url = Tools::url($slug);
        $faq = Tools::faq($slug);
        $seo = new Seo(title: $title, description: $description, canonical: $url, noindex: $noindex, image: asset('images/og/card-learn.jpg'),
            jsonLd: array_values(array_filter([
                JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['বাংলা টুলস', Tools::url()], [$t['short'], $url]]),   // as the visible breadcrumb
                JsonLd::webApp($t['name'], $url, $t['what'], $t['en']),
                $faq ? JsonLd::faq($faq) : null,
            ])));
        Ads::allow();

        return view($view ?? 'tools.'.$slug, $data + ['seo' => $seo, 'slug' => $slug, 'tool' => $t, 'steps' => Tools::steps($slug), 'faq' => $faq]);
    }
}
