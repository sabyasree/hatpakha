<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Issue;
use App\Models\Page;
use App\Models\Post;
use App\Models\Section;
use App\Support\Url;

/** Sitemaps (docs/SEO.md §4): an index plus ≤5,000-URL children. Cached by the full-page cache. */
class SitemapController extends Controller
{
    private const PER_FILE = 5000;

    public function robots()
    {
        if (! config('seo.indexable')) {
            // Staging: no search engine, but link previews (Facebook, WhatsApp, X, Telegram…) may read pages and
            // pictures, or shared links show no picture (D88). Pages still say noindex, so nothing is listed.
            $preview = ['facebookexternalhit', 'Facebot', 'WhatsApp', 'Twitterbot', 'TelegramBot', 'LinkedInBot', 'Slackbot', 'Discordbot'];
            $lines = collect($preview)->map(fn ($bot) => "User-agent: {$bot}\nAllow: /\nDisallow: /desk\nDisallow: /account\nDisallow: /submit\n")->implode("\n");

            return response($lines."\nUser-agent: *\nDisallow: /\n")->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        // D126: AI assistants may find and quote pieces with a link (search, answers); nobody may train models on
        // the writers' work. Content Signals (contentsignals.org) say so to everyone; known training-only crawlers are shut out.
        $lines = [
            '# Hatpakha (হাতপাখা): pieces belong to their writers.',
            '# Content signals (https://contentsignals.org/): search = list and link pages in search results;',
            '# ai-input = use a page to answer a question, with a link; ai-train = train or fine-tune AI models.',
            '',
            'User-agent: *',
            'Content-Signal: search=yes, ai-input=yes, ai-train=no',
            'Disallow: /desk',
            'Disallow: /submit',
            'Disallow: /account',
            'Disallow: /search',
            'Disallow: /livewire',
            // D263: sign-in pages and the বাংলা/English switch are no reading (they were thousands of crawler hits a day)
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /email/',
            'Disallow: /language/',
            'Disallow: /csrf-token',
            // 2026-12-18 (live log): crawlers opened the print sheet of every piece, the same text a second time, in bursts
            // that used up the database's connections. The sheet is not indexed and its link is nofollow.
            'Disallow: /print/',
            'Allow: /',
            '',
            '# Crawlers that only collect training data',
            ...collect(self::TRAINING_ONLY)->map(fn ($bot) => 'User-agent: '.$bot)->all(),
            'Disallow: /',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** Crawlers whose only job is collecting AI training data (D126). Search and answer crawlers are not listed. */
    public const TRAINING_ONLY = ['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Meta-ExternalAgent', 'Bytespider', 'cohere-training-data-crawler'];

    /** A short guide to the site for AI agents (llmstxt.org, D126). Only real titles and links from the database. */
    public function llms()
    {
        $md = fn (string $t, string $u, string $note = '') => '- ['.str_replace(['[', ']'], '', $t).']('.$u.')'.($note !== '' ? ': '.$note : '');
        $recent = Post::published()->with('authors')->where('noindex', false)->latest('published_at')->limit(25)->get()
            ->map(fn (Post $p) => $md($p->title, $p->url(), $p->authors->pluck('display_name')->implode(', ')));

        $out = [
            '# হাতপাখা (Hatpakha)',
            '',
            '> Hatpakha is a Bengali literary web magazine, published since 2012 (ISSN '.\App\Seo\JsonLd::ISSN.'). It publishes poems, short stories, essays and travel writing, mostly in Bengali, with an English section. Writers submit for free and are never charged. Around the magazine there are daily Bengali word games, a free course for learning to read Bengali, Bengali writing tools, and free printables in English for parents, teachers and daycares.',
            '',
            'Every piece belongs to its writer. You may find, quote briefly and link to pieces when answering questions; please always link to the piece and name its writer. Training AI models on these pieces is not allowed (see Content-Signal in /robots.txt).',
            '',
            'Any page is available as Markdown: send the request with the header `Accept: text/markdown`.',
            '',
            ...self::llmsDoors($md),   // D490: the six doors, in both languages, from App\Support\Doors
            '## Sections',
            ...collect(Section::allLinks())->map(fn ($l) => $md($l[0], $l[1]))->all(),
            '',
            '## About the magazine',
            ...collect(Page::footerLinks())->map(fn ($l) => $md($l[0], $l[1]))->all(),
            $md('আর্কাইভ (archive, by year)', Url::to('/archive')),
            $md('সব সংখ্যা (all issues)', Url::to('/sonkha')),
            ...(JanunController::anyLive() ? [$md('জেনে রাখুন (reference: Bengali proverbs, spelling, puja rules and mantras with meaning, school essays, writing guides and literary terms)', Url::to('/janun'))] : []),   // D301
            $md('বাংলা ক্যালেন্ডার (today\'s Bengali date in West Bengal and Bangladesh, months and festivals)', \App\Support\BanglaDate::url()),   // D303
            '',
            '## Free printables and tools (in English, for parents and teachers; free, made in the browser; an e-mail address is asked before the first print or download)',
            $md('Free printables', \App\Support\Printables::url(), 'calendars, bingo cards, word searches, activity packs'),
            ...(\App\Support\KidsHub::live(\App\Support\KidsHub::url()) ? [$md('Free printables for kids', \App\Support\KidsHub::url(), 'tracing, alphabet and number worksheets, math sheets with answer keys, reward and chore charts, teacher and daycare forms; USA and India (Nursery, LKG, UKG, Class 1)')] : []),
            ...(\App\Support\ColoringPages::listed() !== [] ? [$md('Coloring pages', \App\Support\ColoringPages::url(), 'original black-and-white line art, one picture to a page, to print or download')] : []),
            $md('বাংলা টুলস (Bengali tools)', \App\Support\Tools::url(), 'Bijoy to Unicode, typing, date and number converters'),
            ...self::llmsKids($md),   // D488: the children's printables by grade, kind and season, and how they may be used
            '',
            '## Recent pieces',
            ...$recent->all(),
            '',
            '## Optional',
            $md('Sitemap', url('/sitemap.xml'), 'every public page'),
            $md('RSS feed', Url::to('/feed'), 'newest pieces'),
        ];

        return response(implode("\n", $out)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * D490: what is on Hatpakha, for an AI assistant: the six doors (names, hubs and lines from App\Support\Doors, Bengali
     * and English side by side), then the pages a question is most often about. Only pages that open today.
     */
    private static function llmsDoors(\Closure $md): array
    {
        return (array) rescue(function () use ($md) {
            $en = array_column(\App\Support\Doors::list('en'), null, 'key');
            $out = ['## What is on Hatpakha (six doors)'];
            foreach (\App\Support\Doors::list('bn') as $d) {
                $e = $en[$d['key']];
                $out[] = $md($d['name'], $d['url'], $d['line']).' · in English: ['.$e['name'].']('.$e['url'].'): '.$e['line'];
            }
            $out[] = $md('What is on Hatpakha, in English', Url::to(\App\Support\EnglishMenu::EXPLORE), 'the six doors on one page');
            $out[] = $md('হাতপাখায় কী কী আছে', Url::to('/hatpakhay-ki-ache'), 'the same in Bengali');
            $out[] = '';
            $out[] = '## Games, learning Bengali, writers and readers';
            $out[] = $md('খেলাঘর (the games arcade)', Url::to('/khela/aaj'), 'every Hatpakha game in one place: the day\'s Bengali word game, riddle and crossword, math puzzles and quick games; free, in the browser');
            foreach (\App\Support\Arcade::playable() as $g) {   // D494: the new games that can be played now
                $out[] = $md($g['bn'].' ('.$g['en'].')', $g['url'], rtrim($g['pitch_en'], '.').'; '.strtolower(\App\Support\Arcade::chip($g, 'en')).', free');
            }
            $out[] = $md('First Lines', \App\Support\Printables::url('first-lines'), 'a daily puzzle in English: guess the classic book from its opening line');
            $out[] = $md('বাংলা শিখি', \App\Support\LearnCourse::url(), 'a free course for children learning to read Bengali, from the letters to a first story');
            $out[] = $md('Learn Bengali, in English', Url::to('/janun/learn-bengali/english'), 'the same course with a guide in English: letter sounds, numbers, everyday phrases');
            $out[] = $md('Gitanjali, song by song', \App\Support\Gitanjali::url(), 'Tagore\'s Gitanjali in English');
            $out[] = $md('লেখকদের কাছে আমাদের কথা', \App\Support\WriterPromise::url(), 'what Hatpakha promises its writers: a reply '.\App\Support\Review::REPLY_TEXT.', the writer keeps the rights, no fee');
            $out[] = $md('Your free author profile page', Url::to('/author-profile'), 'in English: how to send a piece and what a published writer gets');
            $out[] = $md('পাঠকের কলম', Url::to('/kolom'), 'a question for readers every week; short answers, no account needed');
            $out[] = $md('হাতপাখা আড্ডা', Url::to('/adda'), 'the open room for readers and writers to talk, in Bengali');
            $out[] = '';

            return $out;
        }, [], false);
    }

    /**
     * D488: the children's printables for an AI assistant answering a parent or a teacher: the hubs by age and class, the
     * main kinds, the forms for teachers and daycare, the seasons, and the page that says how the sheets may be used.
     * Only pages that open today (App\Support\KidsHub, App\Support\KidsDoor); empty when the section cannot be read.
     */
    private static function llmsKids(\Closure $md): array
    {
        return (array) rescue(function () use ($md) {
            $K = \App\Support\KidsHub::class;
            if (! $K::live($K::url())) {
                return [];
            }
            $all = collect($K::catalogue())->keyBy('key');
            $out = ['', '## Printables for kids, by age and grade (English; free to print for home, classroom and daycare; US Letter or A4)'];
            foreach ($K::ageRow() as $band) {
                foreach ($band['links'] as $l) {
                    $out[] = $md($l['name'], $l['url'], 'ages '.$band['ages'][0].' to '.$band['ages'][1].($l['country'] === 'in' ? ' (India)' : ($l['country'] === 'us' ? ' (USA)' : '')));
                }
            }
            $out[] = '';
            $out[] = '## Printables for kids, by kind';
            foreach (['alphabet-tracing-worksheets', 'number-tracing-worksheets', 'pre-writing-worksheets', 'cutting-practice-worksheets', 'name-tracing-worksheet', 'kindergarten-math-worksheets', 'counting-worksheets', 'addition-worksheets',
                'count-and-clip-cards', 'dot-marker-printables', 'i-spy-printables', 'roll-and-cover-printables', 'dot-to-dot-printables', 'color-by-number', 'printable-mazes', 'reward-chart-printable'] as $key) {
                if (isset($all[$key])) {
                    $out[] = $md($all[$key]['title'], $all[$key]['url'], rtrim($all[$key]['blurb'], '.'));
                }
            }
            foreach (['tracing-worksheets', 'math-worksheets-for-kids'] as $hub) {
                if ($h = $K::hub($hub)) {
                    $out[] = $md($h['name'], $h['url'], 'the whole list');
                }
            }
            if ($daycare = \App\Support\KidsDoor::daycare()) {
                $out[] = '';
                $out[] = '## For teachers, daycare and preschool (forms to print)';
                foreach ($daycare as [$name, $href]) {
                    $out[] = $md($name, $href);
                }
            }
            if ($seasons = \App\Support\KidsDoor::seasons(now('America/New_York'))) {
                $out[] = '';
                $out[] = '## Printables by season and holiday (the next one first)';
                foreach ($seasons as $s) {
                    // D490: each page by its full name ("Christmas bingo", not "bingo"); a name that starts with the season keeps its capital
                    $say = fn (array $l) => str_starts_with($l[2], $s['name']) ? $l[2] : lcfirst($l[2]);
                    $out[] = $md($s['links'][0][2], $s['links'][0][1], count($s['links']) > 1 ? 'also '.implode(', ', array_map($say, array_slice($s['links'], 1, 3))).'; all listed at '.$K::url().'#browse' : '');
                }
            }
            $out[] = '';
            $out[] = '## Using the printables';
            $out[] = $md('About these printables', \App\Support\KidsDoor::termsUrl(), 'free for home, classroom and daycare use; an e-mail address is asked before the first print; no resale or re-hosting of the files; ads are never on the printed sheet');

            return $out;
        }, [], false);
    }

    /** D348: ids of live pieces that are only a picture (short bodies are checked, long ones always have words). */
    public static function textless(): array
    {
        return Post::published()->whereRaw('LENGTH(body_html) < 1500')->get(['id', 'body_html', 'excerpt'])->filter->isTextless()->pluck('id')->all();
    }

    public function index()
    {
        $pages = max(1, (int) ceil(Post::published()->count() / self::PER_FILE));
        $max = fn (...$dates) => collect($dates)->filter()->map(fn ($d) => \Illuminate\Support\Carbon::parse($d))->max();
        $files = collect(range(1, $pages))->map(fn ($n) => ['sitemap-posts-'.$n.'.xml', $max(Post::published()->orderBy('id')->forPage($n, self::PER_FILE)->get(['id', 'published_at', 'content_modified_at', 'updated_at'])->map->contentDate()->max())])
            ->merge([
                ['sitemap-sections.xml', $max(Section::where('is_active', true)->max('updated_at'), Post::published()->max('published_at'))],
                ['sitemap-authors.xml', $max(Author::where('published_count', '>=', 3)->max('updated_at'))],
                ['sitemap-issues.xml', $max(Issue::live()->max('updated_at'))],
                ['sitemap-pages.xml', $max(Page::published()->max('updated_at'), \App\Models\Collection::where('status', 'approved')->max('updated_at'), \App\Models\Serial::live()->max('updated_at'), \App\Models\JanunPage::live()->max('publish_at'))],
            ]);

        return response()->view('sitemap.index', ['files' => $files])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function show(string $type)
    {
        $textless = str_starts_with($type, 'posts-') ? self::textless() : [];
        $urls = match (true) {
            str_starts_with($type, 'posts-') => Post::published()->orderBy('id')
                ->forPage((int) substr($type, 6), self::PER_FILE)
                ->get(['id', 'slug', 'updated_at', 'published_at', 'content_modified_at', 'featured_image_path', 'featured_image_width', 'noindex'])
                ->reject->noindex
                ->reject(fn (Post $p) => in_array($p->id, $textless, true))   // D348: kept out of Google, so out of the sitemap
                ->map(fn (Post $p) => ['loc' => $p->url(), 'lastmod' => $p->contentDate(), 'image' => $p->featured_image_path && $p->featured_image_width >= 400 ? asset($p->featured_image_path) : null]),
            $type === 'sections' => Section::where('is_active', true)->where('slug', '!=', 'dharabahik')->withPieces()->get()->toBase()->map(fn ($s) => ['loc' => $s->url(), 'lastmod' => $s->updated_at, 'image' => null])   // toBase: with no section yet, merging plain rows into a model collection fails
                ->when(\App\Support\EnglishHome::any(), fn ($c) => $c->push(['loc' => \App\Support\EnglishHome::url(), 'lastmod' => ($at = \App\Support\EnglishHome::pieces()->max('published_at')) ? \Illuminate\Support\Carbon::parse($at) : null, 'image' => null]))   // the English home page, once there is a piece in English
                ->push(['loc' => Url::to('/archive'), 'lastmod' => now(), 'image' => null])
                ->push(['loc' => Url::to('/notun-lekha'), 'lastmod' => now()->startOfDay(), 'image' => null])   // D382, D383
                ->when(\App\Models\Serial::live()->exists(), fn ($c) => $c->push(['loc' => Url::to('/dharabahik'), 'lastmod' => ($at = Post::published()->whereNotNull('serial_id')->max('published_at')) ? \Illuminate\Support\Carbon::parse($at) : null, 'image' => null]))   // D383: all serials; D436: with the day of the newest episode
                ->concat(\App\Support\Genres::sitemapUrls())   // D435: the genre pages that have something to read
                ->when(ArchiveController::liveIssues()->isNotEmpty(), fn ($c) => $c->push(['loc' => Url::to('/sonkha'), 'lastmod' => now(), 'image' => null]))   // all issues (2026-11-12)
                ->push(['loc' => Url::to('/khela'), 'lastmod' => now()->startOfDay(), 'image' => null])   // D174: the daily word game
                ->push(['loc' => Url::to('/khela/dhadha'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/khela/dhadha/kothin'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/khela/dhadha/uttor'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/khela/probad'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/khela/aaj'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/aaj'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/poribar'), 'lastmod' => now()->startOfWeek(), 'image' => null])->push(['loc' => Url::to('/khela/shobdojobdo'), 'lastmod' => now()->startOfDay(), 'image' => null])   // D177
                ->push(['loc' => Url::to('/khela/shobdojobdo/sohoj'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/khela/shobdojobdo/kothin'), 'lastmod' => now()->startOfDay(), 'image' => null])   // D201
                ->when(\App\Support\WordChoice::open(), fn ($c) => $c->push(['loc' => Url::to('/khela/banan'), 'lastmod' => now()->startOfDay(), 'image' => null])
                    ->push(['loc' => Url::to('/khela/ek-shobde'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/khela/akshorjal'), 'lastmod' => now()->startOfDay(), 'image' => null]))
                ->push(['loc' => Url::to('/khela/quiz'), 'lastmod' => now()->startOfWeek(\Carbon\Carbon::SUNDAY), 'image' => null])->push(['loc' => Url::to('/khela/lorai'), 'lastmod' => now()->startOfWeek(\Carbon\Carbon::SUNDAY), 'image' => null])
                ->push(['loc' => Url::to('/khela/dol'), 'lastmod' => now()->startOfDay(), 'image' => null])   // D328
                // D494: the খেলাঘর's new games, only those that can be played now
                ->concat(array_map(fn ($g) => ['loc' => $g['url'], 'lastmod' => $g['kind'] === 'daily' ? now()->startOfDay() : (filled($g['since']) ? \Illuminate\Support\Carbon::parse($g['since']) : null), 'image' => null], array_values(\App\Support\Arcade::playable())))
                // D486: menu pages the list had missed
                ->push(['loc' => Url::to('/khela/purono'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/khela/board'), 'lastmod' => now()->startOfDay(), 'image' => null])
                ->when(\App\Models\Collection::where('status', 'approved')->exists(), fn ($c) => $c->push(['loc' => Url::to('/sonkolon'), 'lastmod' => null, 'image' => null]))->when(preg_match('/^[A-Za-z0-9._-]{2,80}@[A-Za-z0-9.-]{2,40}$/', trim((string) config('services.support.upi'))) === 1, fn ($c) => $c->push(['loc' => Url::to('/pashe-thakun'), 'lastmod' => null, 'image' => null]))
                ->push(['loc' => Url::to('/kolom'), 'lastmod' => now()->startOfDay(), 'image' => null])   // D175: পাঠকের কলম
                // D453: হাতপাখা আড্ডা, its rules, and the talks with enough replies (never the writers' room)
                ->push(['loc' => Url::to('/adda'), 'lastmod' => now()->startOfDay(), 'image' => null])->push(['loc' => Url::to('/adda/niyom'), 'lastmod' => null, 'image' => null])
                ->concat(\App\Support\OpenAdda::sitemap()->toBase()->map(fn ($t) => ['loc' => $t->url(), 'lastmod' => $t->last_at, 'image' => null]))
                ->when(WritersController::index() !== [], fn ($c) => $c->push(['loc' => Url::to('/lekhok'), 'lastmod' => null, 'image' => null]))   // A2: all writers
                ->when(\App\Support\Topics::live() !== [], fn ($c) => $c->push(['loc' => Url::to('/bishoy'), 'lastmod' => null, 'image' => null]))   // D293: topic pages
                ->merge(collect(array_keys(\App\Support\Topics::live()))->map(fn ($slug) => ['loc' => \App\Support\Topics::url($slug), 'lastmod' => null, 'image' => null]))
                ->merge(collect(array_keys(ShelfController::live()))->map(fn ($slug) => ['loc' => Url::to('/tak/'.$slug), 'lastmod' => null, 'image' => null]))   // C4: shelves
                ->merge(\App\Models\ReaderPrompt::where('status', 'published')->get()->map(fn ($p) => ['loc' => $p->url(), 'lastmod' => $p->published_at, 'image' => null]))
                ->merge(collect(array_keys(ArchiveController::yearCounts()))->map(fn ($y) => ['loc' => Url::to("/archive/{$y}"), 'lastmod' => null, 'image' => null])),
            $type === 'authors' => Author::where('published_count', '>=', 3)->get()->map(fn ($a) => ['loc' => $a->url(), 'lastmod' => $a->updated_at, 'image' => null]),
            $type === 'pages' => Page::published()->where('noindex', false)->get()->toBase()->map(fn ($p) => ['loc' => $p->url(), 'lastmod' => $p->updated_at, 'image' => null])
                // D482: the home page itself (it was in no sitemap), dated by the newest piece
                ->prepend(['loc' => Url::to('/'), 'lastmod' => ($at = Post::published()->max('published_at')) ? \Illuminate\Support\Carbon::parse($at) : null, 'image' => null])
                // D97: collection pages live with the pages
                ->concat(\App\Models\Collection::where('status', 'approved')->whereNotNull('slug')->get()->map(fn ($c) => ['loc' => $c->url(), 'lastmod' => $c->updated_at, 'image' => null]))
                ->concat(\App\Models\Serial::live()->get()->map(fn ($s) => ['loc' => $s->url(), 'lastmod' => $s->last_episode_at ? \Illuminate\Support\Carbon::parse($s->last_episode_at) : null, 'image' => null]))
                ->push(['loc' => Url::to('/app'), 'lastmod' => null, 'image' => null])   // D128
                ->push(['loc' => Url::to('/lekhar-dak'), 'lastmod' => now()->startOfDay(), 'image' => null])   // লেখার ডাক (2026-11-24)
                ->push(['loc' => Url::to('/golpo-kobita-likhun'), 'lastmod' => null, 'image' => null])   // for writers who search (2026-11-28)
                ->push(['loc' => Url::to('/hatpakhay-ki-ache'), 'lastmod' => null, 'image' => null])   // what Hatpakha offers (2026-11-29)
                ->push(['loc' => Url::to('/lekhoker-pata'), 'lastmod' => null, 'image' => null])   // D422
                ->push(['loc' => Url::to('/author-profile'), 'lastmod' => null, 'image' => null])   // D422, English
                ->push(['loc' => Url::to(\App\Support\EnglishMenu::EXPLORE), 'lastmod' => null, 'image' => null])   // D487: what is on Hatpakha, in English
                ->push(['loc' => \App\Support\WriterPromise::url(), 'lastmod' => null, 'image' => null])   // part D: the promise to writers
                ->when(\App\Support\WallOfHonour::groups() !== [], fn ($c) => $c->push(['loc' => \App\Support\WallOfHonour::url(), 'lastmod' => null, 'image' => null]))   // part D: the wall of honour, while it has names
                ->concat(\App\Support\Gitanjali::sitemap())   // the Gitanjali study pages, in English
                ->concat(self::janun()),   // D301: জেনে রাখুন, only what is live
            $type === 'issues' => Issue::live()->get()->map(fn ($i) => ['loc' => $i->url(), 'lastmod' => $i->updated_at, 'image' => null]),
        };

        return response()->view('sitemap.urls', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** D301: the জেনে রাখুন hub, its sections and pages, once something there is live. */
    private static function janun(): \Illuminate\Support\Collection
    {
        $times = \App\Support\FestivalPlan::pageLive()
            ? [['loc' => Url::to('/janun/puja/pujor-somoy'), 'lastmod' => \App\Models\FestivalTime::where('status', 'verified')->max('updated_at'), 'image' => null]] : [];   // D302
        // D308: each festival's yearly page and each year's list
        $fest = \App\Support\FestivalPlan::livePages();
        foreach ($fest as [$k, $y]) {
            $times[] = ['loc' => \App\Support\FestivalPlan::pageUrl($k, $y), 'lastmod' => \App\Models\FestivalTime::where(['festival' => $k, 'cycle' => $y, 'status' => 'verified'])->max('updated_at'), 'image' => null];
        }
        $other = [];   // pages outside /janun/puja/: they never make the puja section count as live
        // D359: the English festival pages (twins of the Bengali ones) and the name tool
        foreach ($fest as [$k, $y]) {
            $other[] = ['loc' => \App\Support\FestivalEnglish::url($k, $y), 'lastmod' => \App\Models\FestivalTime::where(['festival' => $k, 'cycle' => $y, 'status' => 'verified'])->max('updated_at'), 'image' => null];
        }
        if ($fest->isNotEmpty()) {
            $other[] = ['loc' => \App\Support\FestivalEnglish::url(), 'lastmod' => \App\Models\FestivalTime::where('status', 'verified')->max('updated_at'), 'image' => null];
        }
        // US readers plan, item 2: the festivals in US time zones, and the English twin of the times page
        if (\App\Support\FestivalEnglish::usaPages()->isNotEmpty()) {
            $other[] = ['loc' => Url::to('/festivals/usa'), 'lastmod' => \App\Models\FestivalTime::where('status', 'verified')->max('updated_at'), 'image' => null];
        }
        if (\App\Support\FestivalPlan::pageLive()) {
            $other[] = ['loc' => Url::to('/festivals/puja-time'), 'lastmod' => \App\Models\FestivalTime::where('status', 'verified')->max('updated_at'), 'image' => null];
        }
        $other[] = ['loc' => Url::to('/your-name-in-bengali'), 'lastmod' => null, 'image' => null];
        $other[] = ['loc' => Url::to('/bangla-typing'), 'lastmod' => null, 'image' => null];   // D360
        foreach (array_merge([null], array_diff(array_keys(\App\Support\Tools::LIST), ['bangla-typing'])) as $tool) {   // D376
            $other[] = ['loc' => \App\Support\Tools::url($tool), 'lastmod' => null, 'image' => null];
        }
        foreach (\App\Support\ToolsEnglish::SLUGS as $tool) {   // D455: the tools' English pages
            $other[] = ['loc' => \App\Support\ToolsEnglish::url($tool), 'lastmod' => null, 'image' => null];
        }
        foreach (\App\Support\ToolLandings::sitemapUrls() as $loc) {   // D455: a page per occasion, unit pair and exam
            $other[] = ['loc' => $loc, 'lastmod' => null, 'image' => null];
        }
        foreach (\App\Support\Dorkhasto::sitemapUrls() as $loc) {   // D432: one page per kind of letter
            $other[] = ['loc' => $loc, 'lastmod' => null, 'image' => null];
        }
        $pin = fn (string $loc) => \App\Support\PinterestPrintables::picture(trim((string) parse_url($loc, PHP_URL_PATH), '/'));   // D488: the page's own picture (the 1000 x 1500 pin), where one is made
        foreach (\App\Support\ActivityPacks::sitemapUrls() as $loc) {   // the English activity packs and their hub
            $other[] = ['loc' => $loc, 'lastmod' => null, 'image' => $pin($loc), 'images' => \App\Support\SheetPictures::urls($loc)];
        }
        foreach (\App\Support\KidsPreviews::sitemap(\App\Support\DotsAndDays::sitemapUrls()) as $entry) {   // dot-to-dot printables and India's two national-day drawing kits; each with the picture of its sheet
            if ($entry['loc'] === \App\Support\DotsAndDays::url(\App\Support\DotsAndDays::REPUBLIC)) {
                $entry['images'] = [...\App\Support\DrawingLessons::pictures(\App\Support\DotsAndDays::REPUBLIC), ...$entry['images']];   // D525: and its finished drawings
            }
            $other[] = $entry;
        }
        foreach (\App\Support\KidsPreviews::sitemap(\App\Support\ChartMakers::sitemapUrls()) as $entry) {   // the printable makers: charts, certificates, signs, name tags, labels; each with the picture of its sheet
            $other[] = $entry;
        }
        foreach (\App\Support\ColoringPages::sitemap() as $entry) {   // illustrated coloring pages: listed categories and their approved pictures, with the picture
            $other[] = $entry;
        }
        foreach (\App\Support\KidsPreviews::sitemap(\App\Support\TracingSheets::sitemapUrls()) as $entry) {   // tracing and script practice sheets (alphabet, letters, numbers, Hindi, Bengali); each with the picture of its sheet
            $other[] = $entry;
        }
        foreach (\App\Support\KidsPreviews::sitemap(\App\Support\KidsLearning::sitemapUrls()) as $entry) {   // the maths worksheets and teachers' forms; each with the picture of its sheet
            $other[] = $entry;
        }
        foreach (\App\Support\KidsPreviews::sitemap(\App\Support\KidsPlay::sitemapUrls()) as $entry) {   // D483: the print-and-play pages (dice mats, mini-book, clip cards …); each with the picture of its sheet
            $other[] = $entry;
        }
        $other[] = ['loc' => \App\Support\KidsDoor::termsUrl(), 'lastmod' => null, 'image' => null];   // D488: about these printables (who makes them, how they may be used)
        foreach (\App\Support\KidsHub::sitemapUrls() as $loc) {   // the children's section: /kids/ and the hubs that have enough real items today
            $other[] = ['loc' => $loc, 'lastmod' => null, 'image' => null];
        }
        foreach (\App\Support\Printables::sitemapUrls() as $loc) {   // D393: the English printables, for the USA
            $other[] = ['loc' => $loc, 'lastmod' => null, 'image' => $pin($loc), 'images' => \App\Support\SheetPictures::urls($loc)];
        }
        $namePages = \App\Models\NamePage::where('status', 'live')->get()->filter->isLive();   // D316
        foreach ($namePages as $np) {
            $other[] = ['loc' => $np->url(), 'lastmod' => $np->checked_at, 'image' => null];
        }
        if ($namePages->isNotEmpty()) {
            $other[] = ['loc' => Url::to('/janun/names'), 'lastmod' => $namePages->max('checked_at'), 'image' => null];
        }
        $enNames = \App\Support\NameEnglish::pages();   // US readers plan, item 3: only letters with 25+ names from full live pages
        foreach ($enNames as $e) {
            $other[] = ['loc' => \App\Support\NameEnglish::url($e['gender'], $e['letter']), 'lastmod' => collect($e['names'])->max(fn ($n) => $n['from']->checked_at), 'image' => null];
        }
        if ($enNames->isNotEmpty()) {
            $other[] = ['loc' => \App\Support\NameEnglish::url(), 'lastmod' => $enNames->flatMap(fn ($e) => $e['names'])->max(fn ($n) => $n['from']->checked_at), 'image' => null];
        }
        $greet = \App\Http\Controllers\GreetingController::live();   // D315
        foreach ($greet as $gs) {
            $other[] = ['loc' => $gs->url(), 'lastmod' => $gs->checked_at, 'image' => null];
        }
        if ($greet->count() >= 3) {   // the hub is indexed once it has three sets
            $other[] = ['loc' => Url::to('/janun/greetings'), 'lastmod' => $greet->max('checked_at'), 'image' => null];
        }
        $liveLists = \App\Models\HolidayList::all()->filter->isLive();   // D314
        foreach ($liveLists as $hl) {
            $other[] = ['loc' => $hl->url(), 'lastmod' => $hl->checked_at, 'image' => null];
        }
        foreach ($liveLists->pluck('year')->unique() as $hy) {
            $other[] = ['loc' => Url::to('/janun/holidays/'.$hy), 'lastmod' => null, 'image' => null];
        }
        foreach ([now()->year, now()->year + 1] as $y) {   // D313: পূর্ণিমা / অমাবস্যা / একাদশী of a year, once six are known
            foreach (array_keys(\App\Support\LunarDays::TYPES) as $t) {
                if (count(\App\Support\LunarDays::year($t, $y)) >= 6) {
                    $times[] = ['loc' => \App\Support\LunarDays::url($t, $y), 'lastmod' => null, 'image' => null];
                }
            }
        }
        foreach ($fest->groupBy(1)->filter(fn ($g) => $g->count() >= 2)->keys() as $y) {
            $times[] = ['loc' => Url::to('/janun/puja/'.$y), 'lastmod' => null, 'image' => null];
        }
        // D303: the calendar (hub, this year and next, their months) is always there, and so is the জেনে রাখুন hub
        $cal = collect([['loc' => Url::to('/janun'), 'lastmod' => null, 'image' => null], ['loc' => \App\Support\BanglaDate::url(), 'lastmod' => now()->startOfDay(), 'image' => null]]);
        foreach (range(BanglaCalendarController::FIRST_YEAR, \App\Support\BanglaDate::bd(BanglaCalendarController::today())[0] + 1) as $y) {
            $cal->push(['loc' => \App\Support\BanglaDate::url($y), 'lastmod' => null, 'image' => null]);
            foreach (range(1, 12) as $m) {
                $cal->push(['loc' => \App\Support\BanglaDate::url($y, $m), 'lastmod' => null, 'image' => null]);
            }
        }
        $learnMod = \Illuminate\Support\Carbon::parse(\App\Http\Controllers\LearnController::VERSION);
        foreach (array_merge(['', '/parents', '/worksheets', '/english', '/numbers', '/phrases'], array_map(fn ($k) => '/'.$k, \App\Http\Controllers\LearnController::LESSONS),
            array_map(fn ($k) => '/'.$k, array_keys(\App\Support\LearnCourse::units()))) as $lk) {   // D317/D321: the parent pages (lessons and the map are not indexed)
            $img = $lk === '/worksheets' ? \App\Http\Controllers\LearnController::preview('chart-alphabet')
                : (isset(\App\Support\LearnCourse::units()[ltrim($lk, '/')]) ? \App\Http\Controllers\LearnController::preview(ltrim($lk, '/').'-1') : null);   // D324: worksheet pictures
            $cal->push(['loc' => Url::to('/janun/learn-bengali'.$lk), 'lastmod' => $learnMod, 'image' => $img]);
        }
        foreach (array_merge([null], array_keys(\App\Support\BengaliWords::TOPICS)) as $topic) {   // the English word lists by topic
            $cal->push(['loc' => \App\Support\BengaliWords::url($topic), 'lastmod' => $learnMod, 'image' => null]);
        }
        foreach (['alphabet-chart' => 'chart-alphabet-english', 'flashcards' => 'chart-flashcards'] as $lk => $pre) {   // US readers plan, item 1: the English printables
            $cal->push(['loc' => \App\Support\LearnCourse::url($lk), 'lastmod' => $learnMod, 'image' => \App\Http\Controllers\LearnController::preview($pre)]);
        }
        $live = array_filter(JanunController::live(), fn ($pages, $s) => $pages->isNotEmpty() || ($s === 'puja' && $times !== []), ARRAY_FILTER_USE_BOTH);
        if ($live === []) {
            return $cal->concat($times)->concat($other);
        }
        $out = $cal;
        foreach ($live as $section => $pages) {
            $out->push(['loc' => Url::to('/janun/'.$section), 'lastmod' => null, 'image' => null]);
            foreach ($pages as $p) {
                $out->push(['loc' => $p->url(), 'lastmod' => $p->modifiedAt(), 'image' => null]);
            }
        }

        return $out->concat($times)->concat($other);
    }
}
