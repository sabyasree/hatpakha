<?php

namespace App\Support;

use App\Http\Controllers\JanunController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * D487: what each of the six doors (App\Support\Doors) lists. One place for the computer's header panels, the phone's
 * "আরও" sheet, the English "All of Hatpakha" list and the /explore/ page, so they never disagree.
 *
 * A group is [heading, [[name, address, lang], …]]; a live item is ['kicker', 'title', 'sub', 'url', 'lang'] or null.
 * Every link is a page that opens today: a page that exists only once its content is live is listed only then
 * (liveFlags()). Only scalars and arrays of them are cached, as paths (D18, D482); the host is put on at each request.
 */
class DoorsMenu
{
    /** One link: [name, address, lang]. */
    private static function l(string $name, string $path, string $lang = 'bn'): array
    {
        return [$name, str_starts_with($path, 'http') ? $path : Url::to($path), $lang];
    }

    /** Groups without their missing links (null) and without empty groups. */
    private static function tidy(array $groups): array
    {
        $out = [];
        foreach ($groups as [$head, $links]) {
            $links = array_values(array_filter($links));
            if ($links) {
                $out[] = [$head, $links];
            }
        }

        return $out;
    }

    /**
     * Pages that exist only once their checked content is live (they answer 404 before): linked only then (D336).
     * Cached an hour, booleans only. /hatpakhay-ki-ache/ reads the same list.
     *
     * @return array<string,bool>
     */
    public static function liveFlags(): array
    {
        return Cache::remember('hp.features.live', 3600, fn () => [
            'greetings' => (bool) rescue(fn () => \App\Http\Controllers\GreetingController::live()->isNotEmpty(), false, false),
            'names' => (bool) rescue(fn () => \App\Models\NamePage::where('status', 'live')->get()->contains->isLive(), false, false),
            'babyNames' => (bool) rescue(fn () => NameEnglish::pages()->isNotEmpty(), false, false),
            'festivals' => (bool) rescue(fn () => FestivalPlan::livePages()->isNotEmpty(), false, false),
            'pujaTimes' => (bool) rescue(fn () => FestivalPlan::pageLive(), false, false),
            'english' => (bool) rescue(fn () => EnglishHome::any(), false, false),
        ]);
    }

    /**
     * The link groups of a Bengali door. পড়ুন and লেখা ও আড্ডা keep their own drawn panels and sheets (D369, D370);
     * here they give the short lists the "আরও" sheet, the band and the tests use.
     *
     * @return list<array{0:string,1:list<array{0:string,1:string,2:string}>}>
     */
    public static function groups(string $door): array
    {
        $live = self::liveFlags();
        $l = fn (string $name, string $path, string $lang = 'bn') => self::l($name, $path, $lang);
        $has = fn (string $route) => Route::has($route);
        $choice = (bool) rescue(fn () => WordChoice::open(), false, false);
        $coloring = EnglishMenu::live('/'.ColoringPages::HUB);
        $kidsHome = EnglishMenu::KIDS_HOME && EnglishMenu::live(EnglishMenu::KIDS_HOME);
        $janun = (bool) rescue(fn () => JanunController::anyLive(), false, false);

        return self::tidy(match ($door) {
            'read' => [
                ['নতুন', [$l('নতুন লেখা', '/notun-lekha'), $l('আজকের হাতপাখা', '/aaj'), $l('পত্রিকার সংখ্যা', '/sonkha'), $l('ধারাবাহিক', '/dharabahik')]],
                ['বিভাগ', [$l('গল্প', '/category/short-stories'), $l('কবিতা', '/category/poetry'), Topics::live() !== [] ? $l('বিষয় ধরে', '/bishoy') : null, $l('লেখক পরিচিতি', '/lekhok')]],
                ['বাছাই ও পুরনো', [\App\Models\Collection::live() ? $l('সংকলন', '/sonkolon') : null, $l('পাঠকের পছন্দ', '/pathoker-pochhondo'), $l('পুরোনো লেখার ভাণ্ডার', '/archive')]],
                ['English', [$live['english'] ? $l('English writing', EnglishMenu::englishHome(), 'en') : null, $l('Gitanjali, song by song', Gitanjali::url(), 'en')]],
            ],
            'write' => [
                ['লেখা পাঠান', [$l('লেখা পাঠান', '/submit'), $l('লেখা পাঠানোর নিয়ম', '/submissions'), $l('লেখার ডাক', '/lekhar-dak'), $l('গল্প-কবিতা লিখুন', '/golpo-kobita-likhun'), $l('লেখকদের প্রতি আমাদের বার্তা', WriterPromise::PATH)]],
                ['সবাই মিলে', [$l('পাঠকের কলম', '/kolom'), $l('হাতপাখা আড্ডা', '/adda'), $l('আড্ডার নিয়ম', '/adda/niyom'), $l('পরিবারের হাতপাখা', '/poribar')]],
                ['লেখকের জন্য', [$l('লেখকের ব্যক্তিগত পাতা', '/lekhoker-pata'), $l('বাংলা টাইপিং', '/bangla-typing'), $l('লেখক পরিচিতি', '/lekhok'), $l('লেখক সম্মাননা', WallOfHonour::PATH)]],
            ],
            'play' => [
                ['আজকের আয়োজন', [$l('আজকের খেলা', '/khela/aaj'), $l('শব্দের খেলা', '/khela'), $l('ধাঁধা', '/khela/dhadha'), $l('শব্দজব্দ', WordGame::crosswordUrl('medium')), $l('পত্রিকার কুইজ', '/khela/quiz')]],
                ['আরও খেলা', [$l('প্রবাদ পূরণ', '/khela/probad'), $choice ? $l('বানান যাচাই', '/khela/banan') : null, $choice ? $l('এক শব্দে প্রকাশ', '/khela/ek-shobde') : null,
                    $choice ? $l('অক্ষরজাল', '/khela/akshorjal') : null, $l('First Lines: a daily book puzzle', Printables::link('first-lines'), 'en')]],
                ['প্রতিযোগিতা ও ফলাফল', [$l('সাপ্তাহিক লড়াই', '/khela/lorai'), $l('দল', '/khela/dol'), $l('সেরাদের তালিকা', '/khela/board'),
                    $has('game.practice') ? $l('খেলার সংগ্রহশালা', '/khela/purono') : null, $l('ধাঁধার উত্তর', '/khela/dhadha/uttor')]],
            ],
            'learn' => [
                ['বাংলা শেখার আসর', [$l('বাংলা শিখি', '/janun/learn-bengali'), $l('বর্ণমালা', '/bornomala'), $l('বাংলা অনুশীলনপত্র', '/janun/learn-bengali/worksheets'),
                    $l('বাবা-মায়ের জন্য', '/janun/learn-bengali/parents'), $l('Learn Bengali (in English)', '/janun/learn-bengali/english', 'en')]],
                ['দিনপঞ্জি ও উৎসব', [$l('বাংলা ক্যালেন্ডার ও তিথি', BanglaDate::url()), $live['pujaTimes'] ? $l('পুজোর তিথি ও সময়', '/janun/puja/pujor-somoy') : null,
                    JanunController::sectionLive('puja') || $live['pujaTimes'] || $live['festivals'] ? $l('পুজো-পার্বণ', '/janun/puja') : null,
                    $live['greetings'] ? $l('শুভেচ্ছা বার্তা', '/janun/greetings') : null, $l('আজকের হাতপাখা', '/aaj')]],
                ['জ্ঞান ও সাহিত্য', [$janun ? $l('জেনে রাখুন', '/janun') : null,
                    ...array_map(fn ($s) => JanunController::sectionLive($s) ? $l(JanunPlan::SECTIONS[$s][0], '/janun/'.$s) : null, ['bhasha', 'sahityo', 'pathshala']),
                    $live['names'] ? $l('নাম ও অর্থ', '/janun/names') : null]],
            ],
            'make' => [
                ['বাংলা টুলস', [...array_map(fn ($s) => $l(Doors::menuWord(Tools::LIST[$s]['short']), Tools::url($s)), ['bangla-typing', 'bijoy-converter', 'bangla-number-to-words', 'land-measurement-converter']), $l('সব বাংলা টুলস', Tools::url())]],
                ['ছাপার উপকরণ', array_map(fn ($s) => $l(Doors::menuWord(Tools::LIST[$s]['short']), Tools::url($s)), ['bangla-invitation-card', 'bangla-application-letter', 'bangla-calendar-pdf', 'bangla-handwriting-sheet', 'bangla-text-on-photo'])],
                ['Printables (English)', [$l('All free printables', Printables::url(), 'en'), $l('Bingo cards', Printables::link('bingo-card-generator'), 'en'),
                    $l('Printable calendar', Printables::link('printable-calendar'), 'en'), EnglishMenu::live('/teacher-printables') ? $l('Teacher printables', '/teacher-printables', 'en') : null]],
            ],
            'kids' => [
                ['গল্প ও ছড়া', [...array_map(fn ($x) => [$x[0], $x[1], $x[2] ?? 'bn'], array_slice(self::kidsSections(), 0, 5)),
                    JanunController::sectionLive('chhora') ? $l(JanunPlan::SECTIONS['chhora'][0], '/janun/chhora') : null]],
                ['ছাপার পাতা', [$kidsHome ? $l('ছোটদের ছাপার পাতা', KidsHub::url()) : null, $coloring ? $l('রং করার পাতা', ColoringPages::url()) : null,
                    $l('বাংলা অনুশীলনপত্র', '/janun/learn-bengali/worksheets'), $l('হাতের লেখার পাতা', Tools::url('bangla-handwriting-sheet')), $l('Activity Packs', ActivityPacks::url(), 'en')]],
                ['খেলতে খেলতে শেখা', [$l('বাংলা শিখি', '/janun/learn-bengali'), $l('বর্ণমালা', '/bornomala'), $l('পরিবারের হাতপাখা', '/poribar'), $l('ধাঁধা', '/khela/dhadha')]],
            ],
            default => [],
        });
    }

    /** The children's sections of the magazine (Section::menu's kids group), without the links the door lists itself. */
    private static function kidsSections(): array
    {
        $group = collect(\App\Models\Section::menu()['groups'])->firstWhere('label', \App\Models\Section::GROUPS['kids']);
        $own = [rtrim(Url::to('/bornomala'), '/'), rtrim(KidsHub::url(), '/')];

        return array_values(array_filter($group['links'] ?? [], fn ($x) => ! in_array(rtrim($x[1], '/'), $own, true)));
    }

    /**
     * The one live thing of a door, from real data; null when there is none today (the panel then shows no card).
     * Cached ten minutes as scalars and paths.
     *
     * @return array{kicker:string,title:string,sub:string,url:string,lang:string}|null
     */
    public static function liveItem(string $door): ?array
    {
        // D492: a Bengali card always has Bengali digits and month names. The read and write items are cached: one made
        // while an English page was being drawn (Bn::$latin) used to say "পর্ব 9 · 25 December 2026" to everyone.
        $latin = Bn::$latin;
        Bn::$latin = false;
        try {
            return self::liveItemNow($door);
        } finally {
            Bn::$latin = $latin;
        }
    }

    private static function liveItemNow(string $door): ?array
    {
        $item = match ($door) {
            // the serial with the newest episode. It leads to the serial's own page, never into the middle of it: a guest
            // is not sent to an episode they would have to sign in for (SerialGate), and the page lists every episode
            'read' => Cache::remember('doors.live.read.v2', 600, fn () => rescue(function () {
                $serial = \App\Models\Serial::live()->first();
                $ep = $serial?->latestEpisode();

                return $ep ? ['kicker' => 'ধারাবাহিকের নতুন পর্ব', 'title' => (string) $serial->title,
                    'sub' => ($ep->episode_no ? 'পর্ব '.Bn::num((string) $ep->episode_no).' · ' : '').Bn::date($ep->published_at?->timezone('Asia/Kolkata')), 'path' => Url::path($serial->url()), 'lang' => 'bn'] : false;
            }, false, false)),
            // this week's পাঠকের কলম question, while it takes entries
            'write' => Cache::remember('doors.live.write', 600, fn () => rescue(function () {
                $p = \App\Models\ReaderPrompt::current();

                return $p && $p->isOpen() ? ['kicker' => 'এ সপ্তাহের প্রশ্ন · পাঠকের কলম', 'title' => (string) $p->title, 'sub' => 'এক মিনিটে লিখুন, সাইন ইন ছাড়াই', 'path' => '/kolom/', 'lang' => 'bn'] : false;
            }, false, false)),
            // today's games: the day and the number of today's word game
            'play' => rescue(function () {
                $day = now('Asia/Kolkata');
                $n = (int) WordGame::number();

                return ['kicker' => 'আজকের খেলা', 'title' => 'শব্দ-খেলা, ধাঁধা, শব্দজব্দ', 'sub' => Bn::date($day).($n > 0 ? ' · খেলা নম্বর '.Bn::num((string) $n) : ''), 'path' => '/khela/aaj/', 'lang' => 'bn'];
            }, false, false),
            // today's Bengali date
            'learn' => rescue(function () {
                $line = \App\Http\Controllers\BanglaCalendarController::todayLine();

                return ['kicker' => 'আজ', 'title' => trim((string) preg_replace('/^আজ\s*/u', '', (string) $line[0])), 'sub' => trim(Bn::ltrim((string) ($line[1] ?? ''), '· ')), 'path' => Url::path(BanglaDate::url()), 'lang' => 'bn'];
            }, false, false),
            // what is in season among the children's printables (the pages are in English)
            'kids' => rescue(function () {
                $it = KidsHub::seasonal(now('America/New_York'))[0] ?? null;

                return $it ? ['kicker' => 'বিশেষ আয়োজন', 'title' => Doors::menuWord((string) $it['label']), 'sub' => 'ছেপে নিন, বিনামূল্যে', 'path' => Url::path((string) $it['url']), 'lang' => isset(Doors::MENU_WORDS[(string) $it['label']]) ? 'bn' : 'en'] : false;
            }, false, false),
            default => false,
        };
        if (! is_array($item) || ($item['title'] ?? '') === '') {
            return null;
        }

        return ['kicker' => $item['kicker'], 'title' => $item['title'], 'sub' => $item['sub'], 'url' => Url::here($item['path']), 'lang' => $item['lang']];
    }

    /**
     * The six doors in English, each with a few pages that open today: the English "All of Hatpakha" list and /explore/.
     *
     * @return list<array{key:string,name:string,url:string,line:string,links:list<array{0:string,1:string,2:string}>}>
     */
    public static function english(): array
    {
        $live = self::liveFlags();
        $l = fn (string $name, string $path, string $lang = 'en') => self::l($name, $path, $lang);
        $kids = array_map(fn ($x) => [$x[0], $x[1], 'en'], array_slice(EnglishMenu::footer()['Kids and classroom'] ?? [], 0, 5));
        $links = [
            'read' => [$live['english'] ? $l('Poems, stories and essays', EnglishMenu::englishHome()) : null, $l('Tagore\'s Gitanjali, song by song', Gitanjali::url()),
                $l('Classic poems and stories', Printables::url('classic-poems-and-stories')), $l('The Bengali magazine', '/', 'en')],
            'write' => [$l('Writing for Hatpakha: how it works', '/author-profile'), $l('Send a piece (the form is in Bengali)', '/submit'), $l('The rules for sending writing (page in Bengali)', '/submissions')],
            'play' => [$l('First Lines: a daily book puzzle', Printables::link('first-lines')), $l('Bengali word games (in Bengali)', '/khela/aaj')],
            'learn' => [$l('Learn Bengali: lessons', '/janun/learn-bengali/english'), $l('Bengali numbers 1 to 100', '/janun/learn-bengali/numbers'), $l('Everyday Bengali phrases', '/janun/learn-bengali/phrases'),
                $l('Your name in Bengali', '/your-name-in-bengali'), $live['festivals'] ? $l('Festivals of Bengal: dates and times', '/festivals') : null, $live['babyNames'] ? $l('Bengali baby names', NameEnglish::url()) : null],
            'make' => [$l('All free printables', Printables::url()), $l('Bingo cards', Printables::link('bingo-card-generator')), $l('Printable calendar', Printables::link('printable-calendar')),
                EnglishMenu::live('/teacher-printables') ? $l('Teacher printables', '/teacher-printables') : null, $l('Bengali writing tools', ToolsEnglish::url(ToolsEnglish::SLUGS[0]))],
            'kids' => $kids ?: [$l('Activity packs', ActivityPacks::url())],
        ];

        return array_map(fn (array $d) => $d + ['links' => array_values(array_filter($links[$d['key']]))], Doors::list('en'));
    }
}
