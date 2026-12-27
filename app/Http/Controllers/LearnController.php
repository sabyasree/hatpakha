<?php

namespace App\Http\Controllers;

use App\Models\LearnAudio;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\BengaliWords;
use App\Support\Bn;
use App\Support\JanunPlan;
use App\Support\LearnCourse;
use App\Support\Url;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * বাংলা শিখি (D317, D321). Two kinds of page:
 *   - for parents and older learners (the course home, each unit's overview, worksheets, the parents' page, the reference
 *     charts): indexed, with ads (owner, 2026-11-27: "parent pages only");
 *   - for children (the map, each lesson, the certificate) and print pages: no ads, no analytics, not indexed (D101).
 */
class LearnController extends Controller
{
    /** The reference pages (database/content/learn-bengali.php): full charts and lists, for looking things up. */
    public const LESSONS = ['kar', 'phola', 'juktakkhor', 'first-words'];

    public const SIZES = ['a4' => 'A4', 'letter' => 'US Letter'];

    /** Each unit's full reference chart, and back (SEO review: the two link each other). */
    public const CHART_OF = ['kar-1' => 'kar', 'kar-2' => 'kar', 'kar-3' => 'kar', 'phola-and-ref' => 'phola', 'juktakkhor-1' => 'juktakkhor', 'juktakkhor-2' => 'juktakkhor', 'sentences' => 'first-words'];

    public static function lessons(): array
    {
        return require database_path('content/learn-bengali.php');
    }

    private static function crumbs(array $more = []): array
    {
        return array_merge([['হাতপাখা', Url::to('/')], ['জেনে রাখুন', Url::to('/janun')], ['বাংলা শিখি', LearnCourse::url()]], $more);
    }

    private static function forChildren(): void
    {
        request()->attributes->set('hp.no_ads', true);   // D101: no ads and no analytics where children read
    }

    public function index()
    {
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: 'বাংলা শিখি: ছোটদের বাংলা পড়া · Learn Bengali for Kids',
            description: JanunPlan::clip('অক্ষর থেকে প্রথম গল্প: '.Bn::num((string) LearnCourse::count()).'টি ছোট পাঠ, খেলা, তারা আর স্টিকার, প্রতিটি পাঠের ছাপার ওয়ার্কশিট (A4, Letter)। বাবা-মায়ের জন্য ইংরেজি সাহায্য। Free.', 155),
            jsonLd: [JsonLd::breadcrumbs(self::crumbs()), JsonLd::course(LearnCourse::units())]);
        Ads::allow();

        return view('learn.home', ['units' => LearnCourse::units(), 'refs' => self::lessons(), 'seo' => $seo]);
    }

    /** The children's map: units, lessons, stars. Progress lives on the device only. */
    public function map()
    {
        self::forChildren();

        return view('learn.map', ['units' => LearnCourse::units(), 'seo' => new Seo(title: 'বাংলা শিখি: আমার পাঠ', description: 'অক্ষর থেকে প্রথম গল্প: ছোটদের বাংলা পড়া শেখার বিনা পয়সার পাঠ, খেলতে খেলতে। Learn to read Bengali, free.', image: asset('images/og/card-learn.jpg'), noindex: true, canonical: LearnCourse::url())]);
    }

    public function unit(string $unit)
    {
        $u = LearnCourse::unit($unit);
        abort_unless($u, 404);
        $url = LearnCourse::url($unit);
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: $u['title'].' · '.$u['en'].' · বাংলা শিখি '.Bn::num((string) $u['n']),
            description: JanunPlan::clip($u['title'].': '.$u['intro'].' '.Bn::num((string) count($u['lessons'])).'টি পাঠ, ওয়ার্কশিট (A4, Letter)। '.$u['en'].' for children.', 155),
            jsonLd: [JsonLd::breadcrumbs(self::crumbs([[$u['title'], $url]])), JsonLd::learningResource($u['title'], $url, $u['en'], $u['intro'])]);
        Ads::allow();
        $read = \App\Models\Post::published()->whereNotNull('reading_unit')->where('reading_unit', '<=', $u['n'])->orderByDesc('reading_unit')->latest('published_at')->limit(4)->get();

        return view('learn.unit', ['chart' => self::CHART_OF[$unit] ?? null, 'slug' => $unit, 'u' => $u, 'units' => LearnCourse::units(), 'read' => $read, 'seo' => $seo]);
    }

    public function lesson(string $unit, int $n)
    {
        $u = LearnCourse::unit($unit);
        $l = LearnCourse::lesson($unit, $n);
        abort_unless($u && $l, 404);
        self::forChildren();

        return view('learn.lesson', ['data' => self::lessonData($unit, $n), 'u' => $u, 'l' => $l,
            'seo' => new Seo(title: $u['title'].': '.$l['title'].' · বাংলা শিখি', description: 'অক্ষর থেকে প্রথম গল্প: ছোটদের বাংলা পড়া শেখার বিনা পয়সার পাঠ, খেলতে খেলতে। Learn to read Bengali, free.', image: asset('images/og/card-learn.jpg'), noindex: true, canonical: LearnCourse::url($unit))]);
    }

    /** Everything the lesson player needs, as data (resources/js/learn.js builds the screens). */
    public static function lessonData(string $unit, int $n): array
    {
        $units = LearnCourse::units();
        $u = $units[$unit];
        $l = LearnCourse::lesson($unit, $n);
        $sounds = LearnCourse::data()['sounds'];
        $word = fn ($w) => ['w' => $w[0], 'r' => $w[1], 'e' => $w[2], 'p' => $w[3] ?? '', 'tiles' => LearnCourse::tiles($w[0])];
        $words = array_map($word, (array) ($l['words'] ?? []));
        $pool = [];   // earlier words, for wrong answers and review
        foreach (LearnCourse::all() as [$s, $i]) {
            if ($s === $unit && $i === $n) {
                break;
            }
            foreach ((array) (LearnCourse::lesson($s, $i)['words'] ?? []) as $w) {
                $pool[$w[0]] = $word($w);
            }
        }
        $new = array_map(function ($x) use ($sounds, $words) {
            $ex = collect($words)->first(fn ($w) => str_contains(LearnCourse::nfc($w['w']), LearnCourse::nfc($x)));

            $en = collect(LearnCourse::data()['sounds_en'])->flatMap(fn ($g) => $g)->all();

            return ['t' => $x, 'kind' => self::kind($x), 'sound' => $sounds[$x] ?? '', 'hint' => isset($en[$x]) ? 'Like '.$en[$x][1] : null, 'parts' => self::parts($x), 'ex' => $ex];
        }, (array) ($l['new'] ?? []));
        [$prev, $next] = LearnCourse::around($unit, $n);
        $texts = array_merge(array_column($words, 'w'), array_column((array) ($l['sentences'] ?? []), 0), array_column($new, 't'));
        $last = $n === count($u['lessons']);

        return [
            'id' => $unit.'/'.$n, 'unit' => $unit, 'n' => $n, 'title' => $l['title'], 'unitTitle' => $u['title'], 'unitN' => $u['n'], 'count' => count($u['lessons']),
            'new' => $new, 'words' => $words, 'sentences' => array_map(fn ($s) => ['w' => $s[0], 'r' => $s[1], 'e' => $s[2], 'p' => $s[3] ?? ''], (array) ($l['sentences'] ?? [])),
            'story' => $l['story'] ?? null, 'pairs' => $l['pairs'] ?? [], 'pool' => array_values($pool),
            'signs' => array_values(array_filter(LearnCourse::taught($unit, $n), fn ($t) => preg_match('/^[\x{09BE}-\x{09CC}]$/u', $t))),
            'tip' => $u['tip'], 'sticker' => $last ? $u['sticker'] : null,
            'audio' => LearnAudio::urls($texts),
            'strokes' => \App\Models\LearnStroke::approved(array_merge(array_column($new, 't'), array_map(fn ($x) => 'ক'.$x['t'], array_filter($new, fn ($x) => $x['kind'] === 'sign')))),   // D325
            'urls' => ['map' => LearnCourse::url('start'), 'next' => $next ? LearnCourse::url($next[0], $next[1]) : LearnCourse::url('start'),
                'nextId' => $next[2] ?? null, 'sheet' => LearnCourse::url($unit, $n, '/print'), 'parents' => LearnCourse::url('parents'),
                'certificate' => $last ? LearnCourse::url('certificate').'?unit='.$unit : null],
        ];
    }

    /** letter | sign | joined | phola */
    public static function kind(string $x): string
    {
        return match (true) {
            (bool) preg_match('/^[\x{0981}-\x{0983}\x{09BE}-\x{09CC}]$/u', $x) => 'sign',
            str_starts_with($x, "\u{09CD}") || $x === "র\u{09CD}" => 'phola',
            str_contains($x, "\u{09CD}") => 'joined',
            default => 'letter',
        };
    }

    /** ন্ত → [ন, ত]; ক্ষ্ম → [ক, ষ, ম] */
    public static function parts(string $x): array
    {
        return str_contains($x, "\u{09CD}") && ! str_starts_with($x, "\u{09CD}") && $x !== "র\u{09CD}" ? array_values(array_filter(explode("\u{09CD}", $x))) : [];
    }

    public function parents()
    {
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: 'বাবা-মায়ের জন্য: বাংলা শিখি · Helping your child read Bengali',
            description: JanunPlan::clip('বাংলা কম পড়লেও সন্তানকে বাংলা পড়া শেখাতে পারবেন: রোজ দশ মিনিট, কী বলবেন, কোথায় আটকায়, ছাপার ওয়ার্কশিট আর অগ্রগতি। For parents abroad.', 155),
            jsonLd: [JsonLd::breadcrumbs(self::crumbs([['বাবা-মায়ের জন্য', LearnCourse::url('parents')]]))]);
        Ads::allow();

        return view('learn.parents', ['units' => LearnCourse::units(), 'seo' => $seo]);
    }

    /** D322: for learners who do not read Bengali (parents, foreigners): how the script works and how each letter sounds, in English. */
    public function english()
    {
        $url = LearnCourse::url('english');
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: 'How to Read Bengali: Free Guide and Course for Kids',
            description: 'How Bengali writing works and how every letter sounds, compared with English, then a free step-by-step course. For parents and adult learners.',
            usa: true, jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Learn Bengali (English)', $url]])), JsonLd::learningResource('How to read Bengali: a beginner\'s guide', $url, 'Bengali script and pronunciation for English speakers', 'How Bengali writing works and how every letter sounds, compared with English.', 'en')]);
        Ads::allow();

        return view('learn.english', ['sounds' => LearnCourse::data()['sounds_en'], 'units' => LearnCourse::units(), 'seo' => $seo]);
    }

    /** D359: the numbers 1 to 100 in Bengali, for English speakers (grown-ups' reference page; ads allowed). */
    public function numbers()
    {
        $url = LearnCourse::url('numbers');
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: 'Bengali Numbers 1 to 100: Digits, Words and How to Say Them',
            description: 'Every Bengali number from 1 to 100: the digit (১, ২, ৩…), the word, and how it sounds, with the Bangladesh forms where they differ. Free and printable.',
            usa: true, jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Learn Bengali (English)', LearnCourse::url('english')], ['Numbers 1 to 100', $url]])),
                JsonLd::learningResource('Bengali numbers 1 to 100', $url, 'Bengali numerals and number words', 'Every Bengali number from 1 to 100: digit, word and pronunciation.', 'en')]);
        Ads::allow();

        return view('learn.numbers', ['seo' => $seo]);
    }

    /** D359: everyday Bengali phrases for English speakers. */
    public function phrases()
    {
        $url = LearnCourse::url('phrases');
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: 'Basic Bengali Phrases: Hello, Thank You and Everyday Words',
            description: 'Everyday Bengali phrases and how to say them: hello, how are you, thank you, my name is, and the customs behind them. West Bengal and Bangladesh forms.',
            usa: true, jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Learn Bengali (English)', LearnCourse::url('english')], ['Everyday phrases', $url]])),
                JsonLd::learningResource('Basic Bengali phrases', $url, 'Everyday spoken Bengali', 'Everyday Bengali phrases with pronunciation and notes.', 'en')]);
        Ads::allow();

        return view('learn.phrases', ['seo' => $seo]);
    }

    /** Bengali words by topic, for English speakers: the hub (BengaliWords). */
    public function words()
    {
        $url = BengaliWords::url();
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: 'Bengali Words by Topic: Free Vocabulary Lists',
            description: 'Learn Bengali words by topic: days of the week, months, colours, family members, body parts, fruits, animals, food and more, with how to say each word.',
            usa: true, jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Learn Bengali (English)', LearnCourse::url('english')], ['Bengali words', $url]])),
                JsonLd::learningResource('Bengali words by topic', $url, 'Bengali vocabulary', 'Bengali vocabulary lists by topic, with pronunciation for English speakers.', 'en'),
                ...array_filter([JsonLd::itemList(array_map(fn ($s) => ['name' => BengaliWords::TOPICS[$s]['h1'], 'url' => BengaliWords::url($s)], array_keys(BengaliWords::TOPICS)), 'Bengali words by topic')])]);   // D482
        Ads::allow();

        return view('learn.words', ['seo' => $seo]);
    }

    /** One topic's word list (the route only lets known topics in). */
    public function wordTopic(string $topic)
    {
        $t = BengaliWords::TOPICS[$topic] ?? abort(404);
        $url = BengaliWords::url($topic);
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: $t['title'], description: $t['description'],
            usa: true, jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Learn Bengali (English)', LearnCourse::url('english')], ['Bengali words', BengaliWords::url()], [$t['name'], $url]])),
                JsonLd::learningResource($t['h1'], $url, 'Bengali vocabulary: '.strtolower($t['name']), $t['description'], 'en')]);
        Ads::allow();

        return view('learn.word-topic', ['slug' => $topic, 't' => $t, 'seo' => $seo]);
    }

    public function worksheets()
    {
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: 'বাংলা ওয়ার্কশিট · Bengali Alphabet Worksheet PDF (Free)',
            description: JanunPlan::clip('বাংলা বর্ণমালা, কার, ফলা আর যুক্তাক্ষরের ওয়ার্কশিট, A4 আর US Letter মাপে। Free Bengali alphabet worksheet PDFs and practice sheets for kids and Bengali schools.', 155),
            jsonLd: [JsonLd::breadcrumbs(self::crumbs([['ওয়ার্কশিট', LearnCourse::url('worksheets')]])),
                ['@type' => 'ItemList', 'name' => 'বাংলা ওয়ার্কশিট / Bengali worksheets (PDF)', 'itemListElement' => collect(['alphabet' => 'বর্ণমালার চার্ট', 'alphabet-tracing' => 'বর্ণমালা লেখা অনুশীলন', 'kar' => 'কারের চার্ট', 'juktakkhor' => 'যুক্তাক্ষরের তালিকা'])
                    ->values()->map(fn ($name, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'item' => ['@type' => 'LearningResource', 'name' => $name, 'learningResourceType' => 'Worksheet', 'encodingFormat' => 'application/pdf', 'isAccessibleForFree' => true,
                        'url' => LearnCourse::url('pdf/chart-'.['alphabet', 'alphabet-tracing', 'kar', 'juktakkhor'][$i].'-a4')]])->all()]]);   // D326
        Ads::allow();

        return view('learn.worksheets', ['units' => LearnCourse::units(), 'seo' => $seo]);
    }

    /** US readers plan, item 1: the alphabet chart in English (each letter, its Roman reading and how it sounds), to print. */
    public function alphabetChart()
    {
        $url = LearnCourse::url('alphabet-chart');
        $seo = new Seo(image: self::preview('chart-alphabet-english') ?? asset('images/og/card-learn.jpg'), title: 'Bengali Alphabet Chart with English Pronunciation (Free PDF)',
            description: 'Every Bengali letter with its English reading and sound: vowels, consonants and vowel signs (kar). Free PDF, US Letter and A4, colour or black and white.',
            usa: true, jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Learn Bengali (English)', LearnCourse::url('english')], ['Alphabet chart', $url]])),
                JsonLd::learningResource('Bengali alphabet chart with English pronunciation', $url, 'The Bengali alphabet and its pronunciation', 'Every Bengali letter with its English reading and how it sounds, as a printable chart.', 'en')]);
        Ads::allow();

        return view('learn.alphabet-chart', ['sounds' => LearnCourse::data()['sounds_en'], 'kar' => self::karRows(), 'seo' => $seo]);
    }

    /** US readers plan, item 1: flashcards from the course's own letters, words and pictures, to print and cut. */
    public function flashcards()
    {
        $url = LearnCourse::url('flashcards');
        $seo = new Seo(image: self::preview('chart-flashcards') ?? asset('images/og/card-learn.jpg'), title: 'Bengali Alphabet Flashcards: Printable PDF',
            description: 'Free Bengali alphabet flashcards to print and cut: each letter big, with a word, its picture, its English meaning and how to say it. US Letter and A4.',
            usa: true, jsonLd: [JsonLd::breadcrumbs(self::crumbs([['Learn Bengali (English)', LearnCourse::url('english')], ['Flashcards', $url]])),
                JsonLd::learningResource('Bengali alphabet flashcards', $url, 'The Bengali alphabet', 'Printable Bengali alphabet flashcards with a word, picture, meaning and pronunciation for each letter.', 'en')]);
        Ads::allow();

        return view('learn.flashcards', ['cards' => LearnCourse::flashcards(), 'seo' => $seo]);
    }

    /** The vowel signs with ক, for English speakers: [vowel, sign, name, roman name, "ক"+sign, its reading, an example word]. */
    public static function karRows(): array
    {
        $vowels = LearnCourse::data()['sounds_en']['vowels'];

        return array_map(fn ($r) => [$r[0], $r[1], $r[2], $r[3], 'ক'.$r[1], 'k'.$vowels[$r[0]][0], $r[5][0]], self::lessons()['kar']['rows']);
    }

    public function certificate()
    {
        self::forChildren();
        $unit = (string) request()->query('unit', '');

        return view('learn.certificate', ['u' => LearnCourse::unit($unit), 'seo' => new Seo(title: 'বাংলা শিখি: শংসাপত্র', description: 'অক্ষর থেকে প্রথম গল্প: ছোটদের বাংলা পড়া শেখার বিনা পয়সার পাঠ, খেলতে খেলতে। Learn to read Bengali, free.', image: asset('images/og/card-learn.jpg'), noindex: true, canonical: LearnCourse::url())]);
    }

    /** A lesson's worksheet, ready to print or to save as PDF (the deploy job saves them as PDF files). */
    public function sheet(string $unit, int $n)
    {
        $u = LearnCourse::unit($unit);
        $l = LearnCourse::lesson($unit, $n);
        abort_unless($u && $l, 404);

        return view('learn.print', ['pages' => [[$unit, $n]], 'title' => $u['title'].': '.$l['title'], 'size' => self::size(), 'back' => LearnCourse::url($unit, $n),
            'seo' => new Seo(title: $l['title'].': ওয়ার্কশিট', noindex: true, canonical: LearnCourse::url($unit))]);
    }

    /** A unit's teacher's set: a cover, every lesson's sheet and an answer page. */
    public function teacher(string $unit)
    {
        $u = LearnCourse::unit($unit);
        abort_unless($u, 404);

        return view('learn.print', ['pages' => array_map(fn ($i) => [$unit, $i + 1], array_keys($u['lessons'])), 'teacher' => $u, 'slug' => $unit,
            'title' => $u['title'].': শিক্ষকের সেট', 'size' => self::size(), 'back' => LearnCourse::url($unit),
            'seo' => new Seo(title: $u['title'].': শিক্ষকের সেট', noindex: true, canonical: LearnCourse::url($unit))]);
    }

    public function chart(string $chart)
    {
        if (in_array($chart, ['alphabet-english', 'flashcards'], true)) {   // US readers plan, item 1: the English printables
            $bw = $chart === 'alphabet-english' && request()->query('ink') === 'bw';

            return view('learn.chart-en', ['chart' => $chart, 'size' => self::size(), 'bw' => $bw, 'sounds' => LearnCourse::data()['sounds_en'], 'kar' => self::karRows(), 'cards' => LearnCourse::flashcards(),
                'seo' => new Seo(title: $chart === 'flashcards' ? 'Bengali Alphabet Flashcards' : 'Bengali Alphabet Chart', noindex: true, lang: 'en', canonical: LearnCourse::url($chart === 'flashcards' ? 'flashcards' : 'alphabet-chart'))]);
        }

        return view('learn.chart', ['chart' => $chart, 'size' => self::size(), 'letters' => \App\Ai\KidsAlphabet::letters(), 'kar' => self::lessons()['kar'], 'jukta' => self::lessons()['juktakkhor'],
            'seo' => new Seo(title: (['kar' => 'কারের চার্ট', 'juktakkhor' => 'যুক্তাক্ষরের তালিকা', 'alphabet-tracing' => 'বর্ণমালা লেখা অনুশীলন'][$chart] ?? 'বর্ণমালার চার্ট').' · বাংলা শিখি', noindex: true, canonical: LearnCourse::url('worksheets'))]);
    }

    private static function size(): string
    {
        return array_key_exists((string) request()->query('size'), self::SIZES) ? (string) request()->query('size') : 'a4';
    }

    /** Every PDF the deploy job makes: file name => the print page. */
    public static function pdfs(): array
    {
        $out = [];
        foreach (self::SIZES as $size => $label) {
            foreach (LearnCourse::all() as [$unit, $n]) {
                $out["$unit-$n-$size"] = "/janun/learn-bengali/$unit/$n/print/?size=$size";
            }
            foreach (array_keys(LearnCourse::units()) as $unit) {
                $out["$unit-teacher-$size"] = "/janun/learn-bengali/$unit/print/?size=$size";
            }
            foreach (['alphabet', 'alphabet-tracing', 'kar', 'juktakkhor'] as $c) {
                $out["chart-$c-$size"] = "/janun/learn-bengali/charts/$c/print/?size=$size";
            }
            $out["chart-alphabet-english-$size"] = "/janun/learn-bengali/charts/alphabet-english/print/?size=$size";   // US readers plan, item 1
            $out["chart-alphabet-english-bw-$size"] = "/janun/learn-bengali/charts/alphabet-english/print/?size=$size&ink=bw";
            $out["chart-flashcards-$size"] = "/janun/learn-bengali/charts/flashcards/print/?size=$size";
        }

        return $out;
    }

    /** D324: the picture of a worksheet's first page, if the deploy job has made it (chart-alphabet, kar-1-1, …). */
    /** D326: the course's content date for sitemaps (changes only when the lessons or charts change, not on every deploy). */
    public const VERSION = '2026-11-28';

    public static function preview(string $name): ?string
    {
        return is_file(public_path('pdf/learn/preview-'.$name.'.jpg')) ? asset('pdf/learn/preview-'.$name.'.jpg') : null;
    }

    /** D521: the page a PDF belongs to: its unit, or the worksheets page (the two English charts have their own pages). */
    public static function home(string $file): string
    {
        $name = preg_replace('/-(a4|letter)$/', '', $file);
        if (str_starts_with($name, 'chart-alphabet-english')) {
            return '/janun/learn-bengali/alphabet-chart';
        }
        if ($name === 'chart-flashcards') {
            return '/janun/learn-bengali/flashcards';
        }
        if (str_starts_with($name, 'chart-')) {
            return '/janun/learn-bengali/worksheets';
        }

        return '/janun/learn-bengali/'.preg_replace('/-(teacher|\d+)$/', '', $name);
    }

    /** Did the visitor come to this address from a page of the site (a link there), or from the e-mail box (?ok=1)? */
    private static function fromInside(): bool
    {
        if (request()->query('ok') !== null) {
            return true;
        }
        $from = parse_url((string) request()->headers->get('referer'), PHP_URL_HOST);

        return is_string($from) && strcasecmp($from, request()->getHost()) === 0;
    }

    /**
     * D529: count people, not programs. A program that walks every link of the site took each of the 186 files again and
     * again (6,582 "downloads" in 30 days, the most wanted file 69), while Google sent about two people to a PDF. Not
     * counted: a program's name, a visitor without the Sec-Fetch-Site header every browser of today sends, the same file
     * twice in half an hour, and more than 12 files in an hour. The file is handed over all the same. The key is a one-way
     * hash kept in the cache for an hour (as in ViewController): no address is stored.
     */
    private static function byAPerson(string $file): bool
    {
        $ua = (string) request()->userAgent();
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse|curl|wget|python|java\/|go-http/i', $ua)
            || ! request()->headers->has('Sec-Fetch-Site')) {
            return false;
        }
        $who = hash('sha256', request()->ip().'|'.$ua);

        return RateLimiter::attempt('learn-pdf:'.$who.'|'.$file, 1, fn () => true, 1800)
            && RateLimiter::attempt('learn-pdf:'.$who, 12, fn () => true, 3600);
    }

    /**
     * A download: counted as a daily total (nothing about the person), then the PDF, or the print page if there is none.
     * D521 (owner): opened from outside the site (a search result, a link somewhere else, the address typed), the address
     * goes to the page the sheet belongs to, where the e-mail box opens and then hands the PDF over. The same for a
     * person and a program; only a download that is handed over is counted.
     */
    public function pdf(string $file)
    {
        $pdfs = self::pdfs();
        abort_unless(isset($pdfs[$file]), 404);
        if (! self::fromInside()) {
            return redirect(Url::to(self::home($file)).'#pdf='.$file);
        }
        rescue(function () use ($file) {
            if (! self::byAPerson($file)) {
                return;
            }
            DB::table('learn_downloads')->insertOrIgnore(['day' => now()->toDateString(), 'file' => $file, 'count' => 0]);
            DB::table('learn_downloads')->where(['day' => now()->toDateString(), 'file' => $file])->increment('count');
        }, null, false);
        $path = public_path('pdf/learn/'.$file.'.pdf');
        if (is_file($path)) {
            // only reached from a page of the site: the address answers a search with its page, so the file stays out of the index
            $headers = ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="hatpakha-'.$file.'.pdf"', 'X-Robots-Tag' => 'noindex'];

            return response()->file($path, $headers);
        }

        return redirect(Url::to($pdfs[$file]));   // the slash goes before the query (Url::to)
    }

    /** The reference pages: the full কার chart, ফলা, all যুক্তাক্ষর, first words with both Bengals' words. */
    public function show(string $lesson)
    {
        $all = self::lessons();
        abort_unless(isset($all[$lesson]), 404);
        $l = $all[$lesson];
        $url = Url::to('/janun/learn-bengali/'.$lesson);
        $seo = new Seo(image: asset('images/og/card-learn.jpg'), title: ($l['seo_title'] ?? $l['title']).' · '.$l['en'],
            description: JanunPlan::clip($l['intro'].' '.$l['en'].', with Roman readings and English meanings.', 155),
            jsonLd: [JsonLd::breadcrumbs(self::crumbs([[$l['title'], $url]])), JsonLd::learningResource($l['title'], $url, $l['en'], $l['intro'])]);
        Ads::allow();
        $i = array_search($lesson, self::LESSONS, true);

        return view('janun.learn-lesson', ['key' => $lesson, 'l' => $l, 'seo' => $seo,
            'prev' => $i > 0 ? self::LESSONS[$i - 1] : null, 'next' => self::LESSONS[$i + 1] ?? null, 'all' => $all]);
    }
}
