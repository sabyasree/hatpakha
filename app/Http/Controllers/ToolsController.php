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
    /** The first and last Gregorian days the Bangladesh date is given for (from 1 বৈশাখ 1395, the 1987 rule, D377). */
    public const BD_FROM = '1988-04-14';

    public const BD_TO = '2100-04-13';

    public function index()
    {
        $seo = new Seo(
            title: 'বাংলা টুলস: বিজয় কনভার্টার, টাইপিং, জিপিএ · Bangla Tools',
            description: 'বিনামূল্যে বাংলা টুলস: বিজয় থেকে ইউনিকোড, বাংলা টাইপিং ও টাইপিং টেস্ট, জিপিএ, জমির মাপ, বয়স ক্যালকুলেটর, টাকার অঙ্ক কথায়, বাংলা তারিখ, হাতের লেখার শিট।',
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

        return $this->tool('bangla-number-to-words', 'টাকার অঙ্ক কথায় লিখুন (Taka in Words) · সংখ্যা কথায়',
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
                $error = '১৪ এপ্রিল ১৯৮৮ থেকে ১৩ এপ্রিল ২১০০-এর মধ্যে একটা তারিখ বেছে নিন।';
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
            if ($m < 1 || $m > 12 || $d < 1 || $y < BanglaDate::BD_FIRST_YEAR || $y > 1506) {
                $reverse['error'] = 'সন ১৩৯৫ থেকে ১৫০৬-এর মধ্যে, আর মাস ও তারিখ ঠিকঠাক দিন।';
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
        $description = 'ইংরেজি তারিখ থেকে বাংলা তারিখ, বার আর ঋতু, বাংলাদেশ ও পশ্চিমবঙ্গ দুই ক্যালেন্ডারে (১৯৮৮–২১০০); বাংলা থেকে ইংরেজিও। Date converter.';
        // an answer page (?date=…) is for the reader, not for search: one indexed page, the tool itself
        $noindex = $request->hasAny(['date', 'sal', 'mas', 'din', 'where']);   // not ?fbclid= or ?utm_

        return $this->tool('bangla-date-converter', $title, $description, compact('forward', 'reverse', 'error', 'today', 'day') + ['asked' => $asked], $noindex);
    }

    /** D377 বয়স ক্যালকুলেটর: a plain GET form, worked out here (App\Support\Age); an answer page is noindex. */
    public function age(Request $request)
    {
        $today = BanglaCalendarController::today();
        $read = function (string $key) use ($request): ?CarbonImmutable {
            $v = $request->query($key);

            return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4))
                ? CarbonImmutable::createFromFormat('!Y-m-d', $v) : null;
        };
        $born = $read('dob');
        $on = $read('on') ?? $today;
        $error = null;
        $result = null;
        if ($request->filled('dob')) {
            if (! $born || ($request->filled('on') && ! $read('on'))) {
                $error = 'তারিখটা বোঝা গেল না। ক্যালেন্ডার থেকে বেছে নিন।';
            } elseif ($born->year < 1900 || $on->year > 2100) {
                $error = '১৯০০ থেকে ২১০০ সালের মধ্যে তারিখ দিন।';
            } elseif ($born->gt($on)) {
                $error = 'জন্মতারিখ “কোন তারিখে বয়স”-এর পরে হতে পারে না।';
            } else {
                $age = \App\Support\Age::between($born, $on);
                $next = \App\Support\Age::nextBirthday($born, $on);
                $bd = $born->toDateString() >= self::BD_FROM ? BanglaDate::bd($born) : null;
                $wb = BanglaDate::wb($born);
                // D379 (competitor review): a job circular's age limit. Only facts: the day the reader turns that age; the circular's own rule decides
                $limit = (int) $request->query('limit');
                $limitRow = null;
                if ($limit >= 10 && $limit <= 80) {
                    $turns = $born->addYears($limit);
                    $limitRow = ['years' => $limit, 'date' => $this->english($turns), 'reached' => $turns->lte($on), 'gap' => (int) abs($on->diffInDays($turns))];
                }
                $result = $age + [
                    'limit' => $limitRow,
                    'bornText' => $this->english($born), 'onText' => $this->english($on), 'isToday' => $on->equalTo($today),
                    'weeks' => intdiv($age['days'], 7), 'weekDays' => $age['days'] % 7, 'months' => $age['y'] * 12 + $age['m'],
                    'next' => $this->english($next), 'nextIn' => (int) $on->diffInDays($next), 'nextAge' => $next->year - $born->year,
                    'bd' => $bd ? BanglaDate::text($bd) : null, 'wb' => $wb ? BanglaDate::text($wb) : null,
                ];
            }
        }

        return $this->tool('bangla-age-calculator', 'বয়স ক্যালকুলেটর: আজ বয়স কত (Age Calculator)',
            'জন্মতারিখ দিন, বয়স কত বছর, মাস আর দিন দেখুন: আজ বা চাকরির বিজ্ঞপ্তির যেকোনো তারিখে। বাংলা জন্মতারিখ, জন্মের বার, পরের জন্মদিন। Age calculator.',
            ['born' => $born, 'on' => $on, 'error' => $error, 'r' => $result, 'today' => $today], $request->hasAny(['dob', 'on']));
    }

    /** D377 টাইপিং স্পিড টেস্ট: the test runs in the browser (resources/js/tools.js); passages from App\Support\TypingPassages. */
    public function typingTest()
    {
        return $this->tool('bangla-typing-test', 'বাংলা টাইপিং টেস্ট অনলাইন: ১, ৫, ১০ মিনিট · Bangla Typing Test',
            'অনলাইনে বাংলা টাইপিং টেস্ট, ১ থেকে ১০ মিনিটের: মিনিটে কটা শব্দ টাইপ করেন দেখুন, অভ্র, বিজয় বা ফোনের কিবোর্ডে। নির্ভুলতা, ভুল শব্দ আর সরকারি চাকরির টাইপিং পরীক্ষার অনুশীলন।',
            ['passages' => \App\Support\TypingPassages::LIST, 'passagesJson' => json_encode(
                collect(\App\Support\TypingPassages::LIST)->map(fn ($p, $k) => ['key' => $k, 'title' => $p[0], 'level' => $p[1], 'text' => $p[2]])->values(),
                JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)]);
    }

    /** D377 ছবিতে বাংলা লেখা: drawn on a canvas in the reader's browser; their photo never leaves it. */
    public function photo()
    {
        return $this->tool('bangla-text-on-photo', 'ছবিতে বাংলা লেখা: স্ট্যাটাস ছবি বানান · Bangla Text on Photo',
            'বাংলা লেখা দিয়ে ফেসবুক, WhatsApp আর ইনস্টাগ্রামের ছবি বানান, নিজের ছবির ওপরেও। যুক্তাক্ষর ঠিকঠাক, তিন মাপ, বিনামূল্যে, অ্যাকাউন্ট লাগে না।');
    }

    /** D378 ভাঙা বাংলা লেখা ঠিক করা: in the browser (resources/js/tools/fixer.js). */
    public function fixer()
    {
        return $this->tool('bangla-text-fixer', 'PDF থেকে কপি করা ভাঙা বাংলা ঠিক করুন · Fix Bangla Text',
            'PDF থেকে বাংলা কপি করলে ি-কার আগে চলে আসে, অক্ষর ভাঙে, লাইন ছিঁড়ে যায়? পেস্ট করুন, একবারে ঠিক হয়ে যাবে। বিনামূল্যে, লেখা কোথাও যায় না।');
    }

    /** D378 হাতের লেখার পাতা: drawn and printed in the browser (resources/js/tools/sheet.js). */
    public function sheet()
    {
        return $this->tool('bangla-handwriting-sheet', 'বাংলা হাতের লেখা অনুশীলন শিট (PDF) · Handwriting Worksheet',
            'যেকোনো বাংলা অক্ষর, শব্দ বা নাম দিয়ে হাতের লেখা অনুশীলনের পাতা: দেখে লেখা, বোলানো, নিজে লেখা। A4 বা US Letter, ছাপুন বা PDF রাখুন। বিনামূল্যে।');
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
            'bdOld' => $bd[0] < 1426,   // the 1987 rule (D377): said under the date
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

    /** D380 ইউনিকোড থেকে বিজয়: the same converter as /bijoy-converter/, opened the other way round (its own search). */
    public function unicodeToBijoy()
    {
        return $this->tool('unicode-to-bijoy', 'ইউনিকোড থেকে বিজয় কনভার্টার · Unicode to Bijoy',
            'ইউনিকোড বাংলা (অভ্র, ফোন, ফেসবুক) থেকে বিজয় SutonnyMJ: লেখা পেস্ট করুন বা পুরো Word ফাইল দিন, সাজসজ্জা ঠিক থাকে। ছাপাখানা আর ইলাস্ট্রেটরের জন্য।',
            ['start' => 'unicode'], false, 'tools.bijoy-converter');
    }

    /**
     * D380 বাংলা ক্যালেন্ডার PDF: a whole Bengali year, month by month, drawn here from the calendar's own data
     * (BanglaCalendarController::grids: Bangladesh by rule, West Bengal only for months checked against a পঞ্জিকা, D303)
     * and printed or saved as PDF in the browser. ?sal= and ?cal= pages are the same page with a choice made: noindex.
     */
    public function calendarPdf(Request $request)
    {
        $now = BanglaDate::bd(BanglaCalendarController::today())[0];
        $years = array_values(array_filter(range(BanglaCalendarController::FIRST_YEAR, $now + 1), [BanglaCalendarController::class, 'offered']));
        $asked = (int) strtr((string) $request->query('sal', ''), ['০' => 0, '১' => 1, '২' => 2, '৩' => 3, '৪' => 4, '৫' => 5, '৬' => 6, '৭' => 7, '৮' => 8, '৯' => 9]);
        $year = in_array($asked, $years, true) ? $asked : $now;
        // D389: West Bengal unless Bangladesh is asked for (a reader in Bangladesh is sent to ?cal=bd by tools.js)
        $cal = $request->query('cal') === 'bd' ? 'bd' : 'wb';
        $months = collect(range(1, 12))->map(fn ($m) => ['month' => $m, 'grid' => BanglaCalendarController::grids($year, $m)[$cal]])->all();
        $gy = ($year + 593).'-'.substr((string) ($year + 594), 2);

        return $this->tool('bangla-calendar-pdf', 'বাংলা ক্যালেন্ডার '.Bn::num((string) $now).' PDF ('.($now + 593).'-'.substr((string) ($now + 594), 2).') · Printable',
            'বঙ্গাব্দ '.Bn::num((string) $now).'-এর পুরো বাংলা ক্যালেন্ডার ছেপে নিন বা PDF রাখুন: ইংরেজি তারিখের পাশে বাংলা তারিখ, পুজো-পার্বণ। বাংলাদেশ বা পশ্চিমবঙ্গ, A4 বা Letter।',
            ['years' => $years, 'year' => $year, 'cal' => $cal, 'months' => $months, 'gy' => $gy], $request->hasAny(['sal', 'cal']));
    }

    /** D380 ছবি ও স্বাক্ষর রিসাইজ: cropped, resized and squeezed under a size limit in the browser (resources/js/tools/resizer-page.js). */
    public function resizer()
    {
        return $this->tool('photo-signature-resizer', 'ছবি ও স্বাক্ষর রিসাইজ: যেকোনো মাপ, KB কমান · Photo Resizer',
            'ছবি বা স্বাক্ষর যে পিক্সেল মাপে আর যত KB-র মধ্যে চান: মাপ লিখুন বা চেনা মাপ বেছে নিন, কেটে নামিয়ে নিন। ছবি আপনার ফোনেই থাকে।');
    }

    /** D380 জমির মাপ: worked out in the browser from App\Support\LandUnits (the units and their sources). */
    public function land()
    {
        return $this->tool('land-measurement-converter', 'জমির হিসাব: শতক, কাঠা, বিঘা, ছটাক, একর · Land Converter',
            'কত শতকে এক কাঠা, কত ছটাকে এক কাঠা, কত কাঠায় এক বিঘা: শতক, কাঠা, বিঘা, একর, বর্গফুট, যেকোনো একটা মাপ দিন, বাকি সব সঙ্গে সঙ্গে। এলাকাভেদে বিঘা ও কানির মাপ নিজে বসান।',
            ['units' => \App\Support\LandUnits::UNITS]);
    }

    /** D380 জিপিএ ক্যালকুলেটর: SSC/HSC (with the 4th subject) and the UGC university scale, in the browser (resources/js/tools/gpa.js). */
    public function gpa()
    {
        return $this->tool('gpa-calculator', 'জিপিএ ক্যালকুলেটর: SSC, HSC ও CGPA · GPA Calculator',
            'এসএসসি ও এইচএসসির জিপিএ হিসাব করুন, চতুর্থ বিষয়ের বাড়তি পয়েন্টসহ; বিশ্ববিদ্যালয়ের সিজিপিএ, ক্রেডিট ধরে (ইউজিসির গ্রেড)। নম্বর বা গ্রেড দিন।');
    }

    /** D380 নিমন্ত্রণপত্র: drawn on a canvas in the reader's browser (resources/js/tools/invitation-page.js); nothing is sent. */
    public function invitation()
    {
        return $this->tool('bangla-invitation-card', 'নিমন্ত্রণপত্র বানান: বিয়ে, অন্নপ্রাশন · Invitation Card',
            'বাংলায় বিয়ে, বৌভাত, অন্নপ্রাশন, জন্মদিন, পুজো বা গৃহপ্রবেশের নিমন্ত্রণপত্র: নাম, দিন, সময়, ঠিকানা লিখুন; ছবি হিসেবে WhatsApp-এ পাঠান বা ছাপুন।');
    }

    /**
     * D432 দরখাস্ত ও চিঠি: the main page (the rules, every purpose) and one page per purpose (its own sample in both
     * styles, its own rules and questions), all with the same tool. The letters come from App\Support\Dorkhasto.
     */
    public function application(?string $purpose = null)
    {
        $slug = 'bangla-application-letter';
        $t = Tools::LIST[$slug];
        $p = $purpose ? \App\Support\Dorkhasto::PURPOSES[$purpose] : null;
        $url = \App\Support\Dorkhasto::url($purpose);
        $faq = $p['faq'] ?? \App\Support\Dorkhasto::FAQ;
        $crumbs = [['হাতপাখা', Url::to('/')], ['বাংলা টুলস', Tools::url()], [$t['short'], Tools::url($slug)]];
        if ($p) {
            $crumbs[] = [$p['name'], $url];
        }
        $card = 'images/og/tool-'.$slug.'.jpg';
        $seo = new Seo(
            title: $p['title'] ?? \App\Support\Dorkhasto::TITLE,
            description: $p['description'] ?? \App\Support\Dorkhasto::DESCRIPTION,
            canonical: $url,
            image: asset(is_file(public_path($card)) ? $card : 'images/og/card-learn.jpg'),
            jsonLd: [
                JsonLd::breadcrumbs($crumbs),
                JsonLd::webApp($p['name'] ?? $t['name'], $url, $p ? $p['lead'] : $t['what'], $t['en']),
                JsonLd::faq($faq),
                // D482: the main page lists every kind of letter
                ...($p ? [] : array_filter([JsonLd::itemList(array_map(fn ($s) => ['name' => \App\Support\Dorkhasto::PURPOSES[$s]['name'], 'url' => \App\Support\Dorkhasto::url($s)], \App\Support\Dorkhasto::slugs()), $t['name'])])),
            ],
        );
        Ads::allow();

        return view('tools.bangla-application-letter', [
            'seo' => $seo, 'slug' => $slug, 'tool' => $t, 'purpose' => $purpose, 'p' => $p, 'faq' => $faq,
            'steps' => $p ? [] : \App\Support\Dorkhasto::STEPS,   // the how-to once, on the main page (review)
            'today' => BanglaCalendarController::today(),
            'data' => \App\Support\Dorkhasto::forPage($purpose ?? \App\Support\Dorkhasto::FIRST),
        ]);
    }

    private function tool(string $slug, string $title, string $description, array $data = [], bool $noindex = false, ?string $view = null)
    {
        $t = Tools::LIST[$slug];
        $v = \App\Support\ToolPage::$now;   // D455: another page of the same tool (English, or one occasion, unit pair, exam)
        $en = ($v['lang'] ?? 'bn') === 'en';
        $url = $v['url'] ?? Tools::url($slug);
        $faq = $v['faq'] ?? Tools::faq($slug);
        $steps = $v['steps'] ?? Tools::steps($slug);
        $crumbs = $en
            ? [['Hatpakha', Url::to('/')], ['Bangla tools', Tools::url()], [$t['en'], $url]]
            : [['হাতপাখা', Url::to('/')], ['বাংলা টুলস', Tools::url()], [$t['short'], Tools::url($slug)]];   // as the visible breadcrumb
        if (! $en && isset($v['crumb'])) {
            $crumbs[] = [$v['crumb'], $url];
        }
        $alternates = $v ? ($v['alternates'] ?? []) : (\App\Support\ToolsEnglish::has($slug) ? ['en' => \App\Support\ToolsEnglish::url($slug)] : []);
        $card = 'images/og/tool-'.$slug.'.jpg';   // D377: each tool's own share picture (scripts/make-tool-og.cjs)
        $seo = new Seo(title: $en ? $v['title'].' | Hatpakha' : ($v['title'] ?? $title), description: $v['description'] ?? $description, canonical: $url, noindex: $noindex,
            image: asset(is_file(public_path($card)) ? $card : 'images/og/card-learn.jpg'), lang: $en ? 'en' : 'bn', usa: $en, alternates: $alternates,
            // D482: a Bengali tool page whose English page carries the English title keeps the Bengali part in a title over 60;
            // a page with no English twin (one occasion, unit pair or exam) keeps both, or the English words would be in no title at all
            oneLanguage: ! $en && isset($alternates['en']),
            jsonLd: array_values(array_filter([
                JsonLd::breadcrumbs($crumbs),
                JsonLd::webApp($v['h1'] ?? $t['name'], $url, $v['lead'] ?? $t['what'], $en ? $t['name'] : $t['en']),
                $faq ? JsonLd::faq($faq) : null,
                // D482: a tool's own page lists its pages (one per occasion, unit pair or exam)
                $v ? null : JsonLd::itemList(array_map(fn ($l) => ['name' => $l[0], 'url' => $l[1]], \App\Support\ToolLandings::links($slug)), $t['name']),
            ])));
        Ads::allow();

        return view($view ?? 'tools.'.$slug, $data + ['seo' => $seo, 'slug' => $slug, 'tool' => $t, 'steps' => $steps, 'faq' => $faq,
            'variant' => $v, 'crumbs' => $crumbs, 'preset' => $v['preset'] ?? []]);
    }
}
