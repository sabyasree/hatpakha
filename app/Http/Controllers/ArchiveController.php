<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Issue;
use App\Models\Post;
use App\Models\Section;
use App\Models\Tag;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Slug;
use Illuminate\Http\Request;

class ArchiveController extends Controller
{
    public function section(Request $request, string $slug)
    {
        $section = Section::where('slug', Slug::normalize($slug))->where('is_active', true)->first();
        if (! $section) {
            return app(LegacyController::class)->fallback($request);  // merged old categories → 301
        }
        if ($section->slug === 'dharabahik') {
            return redirect()->to(\App\Support\Url::to('/dharabahik'), 301);   // D108: serials have their own page
        }
        if (\App\Support\EnglishMenu::isEnglishSection($section->slug)) {
            \App\Support\EnglishMenu::speakEnglish();   // D485
        }
        // D101: the children's section can be narrowed by age (?age=6-8); filtered lists stay out of Google.
        $age = $section->slug === Section::KIDS && array_key_exists((string) $request->query('age'), \App\Ai\KidsTeacher::AGES) ? (string) $request->query('age') : null;
        $posts = $section->listed()->with(['authors', 'section'])->when($age, fn ($q) => $q->where('age_band', $age))
            ->latest('published_at')->paginate(24)->withQueryString();

        // D96: an empty new section still has a page: its introduction and an invitation to write (kept out of Google until it has a piece).
        return $this->list($request, $section->heading(), $section->searchDescription(), $posts, [
            JsonLd::breadcrumbs(self::sectionCrumbs($section)),
        ], noindex: $posts->total() === 0 || $age, kicker: 'বিভাগ', section: $section, age: $age, seoTitle: $section->searchTitle());
    }

    /**
     * [name, address] from the home page to a section. An English section sits under the English home page, and a kind
     * of English writing under "All English writing" too (App\Support\EnglishHome).
     */
    public static function sectionCrumbs(Section $section): array
    {
        if (! \App\Support\EnglishMenu::isEnglishSection($section->slug)) {
            return [['হাতপাখা', url('/').'/'], [$section->name_bn, $section->url()]];
        }
        $all = $section->slug === \App\Support\EnglishHome::ALL ? null : Section::where('slug', \App\Support\EnglishHome::ALL)->where('is_active', true)->first();

        return array_values(array_filter([['Hatpakha', url('/').'/'], ['Hatpakha in English', \App\Support\EnglishHome::url()],
            $all ? [$all->heading(), $all->url()] : null, [$section->heading(), $section->url()]]));
    }

    public function tag(Request $request, string $slug)
    {
        $tag = Tag::where('slug', Slug::normalize($slug))->first();
        if (! $tag) {
            return app(LegacyController::class)->fallback($request);
        }
        $posts = $tag->posts()->published()->with('authors')->latest('published_at')->paginate(24);

        // Only curated tags with enough posts are indexed (docs/SEO.md §4).
        return $this->list($request, '#'.$tag->name, "“{$tag->name}” বিষয়ে হাতপাখার লেখা।", $posts, [],
            noindex: ! $tag->is_controlled || $posts->total() < 5, kicker: 'বিষয়');
    }

    public function author(Request $request, string $slug)
    {
        $author = Author::where('slug', Slug::normalize($slug))->first();
        if (! $author) {
            return app(LegacyController::class)->fallback($request);  // e.g. old house-account author URLs → 301
        }
        $posts = $author->posts()->published()->with(['authors', 'section'])->latest('published_at')->paginate(24);
        abort_if($posts->currentPage() > max(1, $posts->lastPage()), 404);   // SEO audit: past the last page is not a page

        // D59: what the header shows: sections they write in, writing since, links.
        // Plain post query (the relation would add pivot columns, which strict MySQL refuses in GROUP BY).
        $all = fn () => \App\Models\Post::published()->whereHas('authors', fn ($q) => $q->whereKey($author->id));
        $sections = $all()->join('sections', 'sections.id', '=', 'posts.section_id')
            ->selectRaw('sections.name_bn as name, sections.slug as slug, count(*) as n')->groupBy('sections.name_bn', 'sections.slug')->orderByDesc('n')->limit(5)->get();
        $since = $all()->min('posts.published_at');
        $latest = $all()->max('posts.published_at');

        // লেখকের ঘর (D337): জীবনপথ, the list of pieces, and what the writer added that an editor has looked at
        $first = $posts->currentPage() === 1;
        $story = $first && ! $author->is_desk ? \App\Support\WriterHome::story($author) : ['events' => [], 'issues' => [], 'count' => $posts->total(), 'first' => null];
        $citations = $first && ! $author->is_desk ? \App\Support\WriterHome::citations($author) : [];
        $books = $first ? $author->books()->approved()->orderBy('sort')->orderByDesc('year')->get() : collect();
        $elsewhere = $first ? $author->elsewhere()->approved()->orderByDesc('year')->get() : collect();

        // SEO review (D337): the name in both scripts, real counts, and who this person is
        $name = $author->publicName();
        $latin = \App\Support\WriterHome::hasLatinName($author) ? \App\Support\WriterHome::latinName($author) : null;
        $bioFirst = $author->bio ? trim((string) preg_split('/(?<=[।.!?])\s/u', trim(strip_tags($author->bio)))[0]) : '';
        $facts = 'হাতপাখায় '.\App\Support\Bn::num((string) $posts->total()).'টি লেখা'.($since ? ', '.\App\Support\Bn::year((int) \Illuminate\Support\Carbon::parse($since)->year).' থেকে' : '').'।';
        $person = JsonLd::person($author, $sections->pluck('name')->all());
        $graph = [['@type' => 'ProfilePage', '@id' => $author->url().'#profile', 'url' => $author->url(), 'name' => $name,
            'dateCreated' => $since ? \Illuminate\Support\Carbon::parse($since)->toIso8601String() : null,
            'dateModified' => $latest ? \Illuminate\Support\Carbon::parse($latest)->toIso8601String() : null, 'mainEntity' => $person]];
        $graph[0] = array_filter($graph[0], fn ($v) => $v !== null);
        $graph[] = JsonLd::breadcrumbs([['হাতপাখা', \App\Support\Url::to('/')], ['লেখক', \App\Support\Url::to('/lekhok')], [$name, $author->url()]]);
        foreach ($books as $b) {
            $graph[] = JsonLd::book($b, $author);
        }
        $seo = new Seo(
            // D346: what they write, in the title ("কবিতা ও গল্প"), as searches for a writer look for their work
            title: $name.($latin ? ' ('.$latin.')' : '').' — '.($sections->isNotEmpty() ? $sections->take(2)->pluck('name')->implode(' ও ') : 'লেখা ও পরিচয়'),
            description: mb_substr(trim(($bioFirst !== '' ? $bioFirst.' ' : '').$facts), 0, 155),
            canonical: $request->query('page') > 1 ? \App\Support\Url::page($request, (int) $request->query('page')) : $author->url(),
            noindex: ! $author->isIndexable() || $request->query('page') > 1,
            type: 'profile',
            image: $author->home_og_path ? asset(ltrim($author->home_og_path, '/')) : null,
            jsonLd: $graph,
        );
        $isOwner = $author->user_id && $request->user()?->id === $author->user_id;

        if ($posts->total() > 0) {
            \App\Support\Ads::allow();   // D111
        }

        // 2026-11-24: up to three pieces the writer pinned, shown first (page 1 only)
        $pinned = $posts->currentPage() === 1 ? $author->pinnedPosts() : collect();

        return view('author', compact('author', 'posts', 'seo', 'sections', 'since', 'isOwner', 'pinned', 'story', 'citations', 'books', 'elsewhere', 'latin'));
    }

    /**
     * Reader archive (owner request): every year with its count, plus the issues.
     * Years/counts are cached as scalars only (D18).
     */
    public function archiveIndex()
    {
        $years = self::yearCounts();
        $total = array_sum($years);
        // Owner-approved redesign (2026-11-12): issues first (this month's large, the five before it small), then
        // collections, then a timeline of years (only years with published pieces), then sections.
        $issues = self::liveIssues();
        $latestIssue = $issues->first();
        $olderIssues = $issues->slice(1, 5)->values();
        $sections = \App\Models\Section::ownEntry()->orderBy('sort')->get();   // the kinds of English writing sit under the one English entry
        $seo = new Seo(
            title: 'বাংলা সাহিত্য পত্রিকার আর্কাইভ: ২০১২ থেকে সব লেখা',   // D406
            description: 'হাতপাখার '.\App\Support\Bn::num($total).'টি লেখা, ২০১২ থেকে আজ পর্যন্ত — সংখ্যা, সংকলন, বছর আর বিভাগ ধরে খুঁজুন।',
            canonical: \App\Support\Url::to('/archive'),
            jsonLd: array_values(array_filter([JsonLd::breadcrumbs([['হাতপাখা', url('/').'/'], ['আর্কাইভ', \App\Support\Url::to('/archive')]]),
                // D482: the years of the archive, newest first, as the page lists them
                JsonLd::itemList(array_map(fn ($y) => ['name' => \App\Support\Bn::year($y).' সালের লেখা', 'url' => \App\Support\Url::to('/archive/'.$y)], array_keys(self::yearCounts())), 'হাতপাখার আর্কাইভ')])),
        );

        // The archivist's approved themed collections (D55), in season first (D100).
        $collections = \App\Models\Collection::seasonOrder(\App\Models\Collection::where('kind', 'theme')->where('status', 'approved')->whereNotNull('slug')->get())->take(4);

        $shelves = ShelfController::live();   // C4

        \App\Support\Ads::allow();   // D361 (B3)

        return view('archive-index', compact('years', 'issues', 'latestIssue', 'olderIssues', 'sections', 'total', 'seo', 'collections', 'shelves'));
    }

    /** D382: how many days /notun-lekha/ covers, and pieces per page. */
    public const LATEST_DAYS = 5;

    public const LATEST_PER_PAGE = 20;

    public const WEEKDAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    /**
     * D382 (owner: "আজকের লেখা → সব" went to the archive): /notun-lekha/, every piece of the last five days as India
     * sees them, newest first, under a heading per day, 20 a page. ?din=YYYY-MM-DD narrows it to one of those days
     * (kept out of Google). The children's pieces stay on their own pages, as on the home page.
     */
    public function latest(Request $request)
    {
        $tz = 'Asia/Kolkata';
        $today = now($tz)->startOfDay();
        $from = $today->copy()->subDays(self::LATEST_DAYS - 1);
        $base = fn () => Post::published()->whereDoesntHave('section', fn ($query) => $query->where('slug', Section::KIDS))
            ->where('published_at', '>=', $from->copy()->utc());

        // the days with pieces, newest first: date => [label, count]
        $counts = $base()->pluck('published_at')->countBy(fn ($t) => $t->copy()->setTimezone($tz)->format('Y-m-d'));
        $days = [];
        for ($d = $today->copy(); $d->gte($from); $d->subDay()) {
            $key = $d->format('Y-m-d');
            $days[$key] = ['label' => self::dayLabel($d, $today), 'n' => (int) ($counts[$key] ?? 0)];
        }
        $din = array_key_exists((string) $request->query('din'), $days) ? (string) $request->query('din') : null;

        $query = $base()->with(['authors', 'section']);
        if ($din) {
            $start = \Illuminate\Support\Carbon::parse($din, $tz);
            $query->whereBetween('published_at', [$start->copy()->utc(), $start->copy()->endOfDay()->utc()]);
        }
        $posts = $query->latest('published_at')->paginate(self::LATEST_PER_PAGE)->withQueryString();
        abort_if($posts->currentPage() > max(1, $posts->lastPage()), 404);

        // nothing in five days: the newest pieces still, said plainly (no empty page)
        $older = $posts->total() === 0 && ! $din
            ? Post::published()->with(['authors', 'section'])->whereDoesntHave('section', fn ($query) => $query->where('slug', Section::KIDS))->latest('published_at')->limit(10)->get()
            : collect();

        $page = $posts->currentPage();
        $seo = new Seo(
            title: 'নতুন লেখা: গত পাঁচ দিনের কবিতা, গল্প ও প্রবন্ধ'.($page > 1 ? ' — পাতা '.\App\Support\Bn::num((string) $page) : ''),
            description: 'হাতপাখায় গত পাঁচ দিনে প্রকাশিত সব নতুন লেখা: কবিতা, গল্প, প্রবন্ধ, দিন ধরে সাজানো, নতুন থেকে পুরনো।',
            canonical: $din ? \App\Support\Url::to('/notun-lekha') : ($page > 1 ? \App\Support\Url::page($request, $page) : \App\Support\Url::to('/notun-lekha')),
            noindex: $din !== null || $page > 1,
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', url('/').'/'], ['নতুন লেখা', \App\Support\Url::to('/notun-lekha')]])],
        );
        if ($posts->total() > 0 || $older->isNotEmpty()) {
            \App\Support\Ads::allow();
        }

        // the pieces of this page under their day
        $dayOf = fn ($t) => $t?->copy()->setTimezone($tz)->format('Y-m-d');
        $groups = $posts->getCollection()->groupBy(fn ($p) => $dayOf($p->published_at));
        // the first day on this page began on the page before ("আগের পাতার পর")
        $continued = $posts->currentPage() > 1 && $posts->isNotEmpty() && $dayOf($posts->first()->published_at) === $dayOf(
            (clone $query)->latest('published_at')->offset(($posts->currentPage() - 1) * self::LATEST_PER_PAGE - 1)->limit(1)->first()?->published_at);

        return view('latest', compact('posts', 'groups', 'days', 'din', 'seo', 'older', 'continued'));
    }

    /** "আজ", "গতকাল", or the weekday; the date follows in the view. */
    public static function dayLabel(\Carbon\CarbonInterface $d, \Carbon\CarbonInterface $today): string
    {
        $ago = (int) $d->copy()->startOfDay()->diffInDays($today->copy()->startOfDay(), true);

        return match ($ago) { 0 => 'আজ', 1 => 'গতকাল', default => self::WEEKDAYS[$d->dayOfWeek] };
    }

    /** /sonkha/: every issue, newest first, grouped by year (owner, 2026-11-12). */
    public function issues()
    {
        $issues = self::liveIssues();
        $byYear = $issues->groupBy(fn (Issue $i) => (int) ($i->published_at ?? $i->created_at)->format('Y'));
        $seo = new Seo(
            title: 'সব সংখ্যা: হাতপাখা বাংলা ই-পত্রিকা (E-Magazine)',
            description: 'হাতপাখা বাংলা অনলাইন পত্রিকার সব সংখ্যা, নতুন থেকে পুরনো: প্রতিটি সংখ্যা পত্রিকার মতো পড়া যায়।',
            canonical: \App\Support\Url::to('/sonkha'),
            noindex: $issues->isEmpty(),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', url('/').'/'], ['আর্কাইভ', \App\Support\Url::to('/archive')], ['সব সংখ্যা', \App\Support\Url::to('/sonkha')]])],
        );

        $adAfter = self::adAfter($byYear->map->count(), 8);   // D167: one ad partway down the list of issues
        if ($adAfter !== null) {
            \App\Support\Ads::allow();
        }

        return view('issues', compact('issues', 'byYear', 'seo', 'adAfter'));
    }

    /**
     * D167: the group (month or year) after which a long list gets its one ad: the first group by which about half the
     * items have passed, as long as more groups follow. Null when the list is too short for an ad.
     *
     * @param  \Illuminate\Support\Collection<int|string, int>  $counts  items per group, in page order
     */
    public static function adAfter(\Illuminate\Support\Collection $counts, int $min = 15): int|string|null
    {
        $total = $counts->sum();
        if ($total < $min || $counts->count() < 2) {
            return null;
        }
        $seen = 0;
        foreach ($counts as $key => $n) {
            $seen += $n;
            if ($seen >= $total / 2) {
                return $key === $counts->keys()->last() ? null : $key;
            }
        }

        return null;
    }

    /** Published issues that are out, newest first, with the number of their live pieces. */
    public static function liveIssues(): \Illuminate\Support\Collection
    {
        return Issue::where('status', 'published')->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->withCount(['posts' => fn ($q) => $q->published()])->get()
            ->sortByDesc(fn (Issue $i) => $i->published_at?->timestamp ?? 0)->values();
    }

    public function archiveYear(Request $request, int $year)
    {
        $years = self::yearCounts();
        abort_unless(isset($years[$year]), 404);
        $all = Post::published()->with(['authors', 'section'])
            ->whereBetween('published_at', ["{$year}-01-01 00:00:00", "{$year}-12-31 23:59:59"])
            ->orderBy('published_at')->get();

        // Owner-approved redesign: narrow the year to one section (?section=poetry). A filtered list stays out of
        // Google and points to the whole year (docs/SEO.md: filtered lists).
        $sectionCounts = $all->filter(fn ($p) => $p->section)->groupBy(fn ($p) => $p->section->slug)
            ->map(fn ($g) => ['section' => $g->first()->section, 'n' => $g->count()])->sortByDesc('n');
        $filter = $sectionCounts->has((string) $request->query('section')) ? (string) $request->query('section') : null;
        $posts = $filter ? $all->filter(fn ($p) => $p->section?->slug === $filter)->values() : $all;
        $months = $posts->groupBy(fn ($p) => (int) $p->published_at->format('n'));

        // "এ বছরের বাছাই": the year's four most-read pieces with a cover (only the ids are cached, D18).
        $pickIds = \Illuminate\Support\Facades\Cache::remember("archive:picks:{$year}:v2", 86400, fn () => \Illuminate\Support\Facades\DB::table('post_views')
            ->whereIn('post_id', self::pickable($all)->pluck('id'))
            ->selectRaw('post_id, sum(views) as n')->groupBy('post_id')->havingRaw('sum(views) >= ?', [self::PICK_MIN_READS])
            ->orderByDesc('n')->limit(4)->pluck('post_id')->all());
        $picks = $filter ? collect() : $all->whereIn('id', $pickIds)->sortBy(fn ($p) => array_search($p->id, $pickIds))->values();

        $keys = array_keys($years);   // newest first
        $i = array_search($year, $keys, true);
        $older = $keys[$i + 1] ?? null;
        $newer = $i > 0 ? $keys[$i - 1] : null;

        $y = \App\Support\Bn::year($year);
        $seo = new Seo(
            title: "{$y} সালের লেখা — আর্কাইভ",
            description: "{$y} সালে হাতপাখায় প্রকাশিত ".\App\Support\Bn::num($all->count()).'টি কবিতা, গল্প ও প্রবন্ধ, মাস ধরে সাজানো: হাতপাখা বাংলা সাহিত্য পত্রিকার আর্কাইভ।',
            canonical: \App\Support\Url::to("/archive/{$year}"),
            noindex: $filter !== null,
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', url('/').'/'], ['আর্কাইভ', \App\Support\Url::to('/archive')], [$y, \App\Support\Url::to("/archive/{$year}")]])],
        );

        $adAfter = self::adAfter($months->map->count());   // D167: one ad partway down a long year
        if ($adAfter !== null) {
            \App\Support\Ads::allow();
        }

        return view('archive-year', compact('year', 'years', 'months', 'posts', 'all', 'seo', 'sectionCounts', 'filter', 'picks', 'older', 'newer', 'adAfter'));
    }

    /** A piece must have been read at least this often to be one of the year's picks. */
    public const PICK_MIN_READS = 5;

    /**
     * Pieces that can be "এ বছরের বাছাই" (checked on the live site, 2026-11-12): literature with a cover. Not the
     * English section (old search-traffic articles: "10 Essential Python Concepts"), not editorials or house notes,
     * nothing the content audit set aside, and of a serial only its first episode (never "পর্ব ৩" on its own).
     */
    public static function pickable(\Illuminate\Support\Collection $posts): \Illuminate\Support\Collection
    {
        $firstOfSerial = $posts->whereNotNull('serial_id')->sortBy('published_at')->unique('serial_id')->pluck('id')->all();

        return $posts->filter(fn (Post $p) => $p->featured_image_path
            && ! in_array($p->section?->slug, [...\App\Support\EnglishMenu::ENGLISH_SECTIONS, 'editorial'], true)
            && ! in_array($p->audit_label, ['noindex', 'remove', 'merge'], true)
            && (! $p->serial_id || in_array($p->id, $firstOfSerial, true))
            && ! self::laterEpisode($p->title))->values();
    }

    /** "ছুটি (৩য় পর্ব)", "সাদা কালো--তৃতীয় পর্ব", "City of Joy (Part 2)": a later episode by its title. */
    public static function laterEpisode(string $title): bool
    {
        if (! preg_match('/পর্ব|part|episode|খণ্ড|অধ্যায়/iu', $title)) {
            return false;
        }

        return ! preg_match('/প্রথম|১ম|পর্ব\s*[-–:]?\s*(১|1)(?![০-৯0-9])|(?<![০-৯0-9])(১|1)\s*(ম\s*)?পর্ব|part\s*(1|one|i)\b|first/iu', $title);
    }

    /** @return array<int,int> year → published post count, newest first */
    public static function yearCounts(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('archive:years:v1', 3600, function () {
            $counts = [];
            foreach (Post::published()->pluck('published_at') as $d) {
                $y = (int) \Illuminate\Support\Carbon::parse($d)->format('Y');
                $counts[$y] = ($counts[$y] ?? 0) + 1;
            }
            krsort($counts);

            return $counts;
        });
    }

    public function issue(Request $request, string $slug)
    {
        $issue = Issue::where('slug', $slug)->live()->firstOrFail();   // D272: from its day only
        $posts = \App\Support\IssueBook::withSerials($issue, \App\Support\IssueBook::realWriters($issue, $issue->posts()->published()->with(['authors', 'section', 'serial'])->orderBy('section_id')->orderBy('published_at')->get()));   // D275, D402
        // D347 (SEO audit): an issue without the editor's note says what is in it, instead of repeating its name
        $kinds = $posts->map(fn ($p) => $p->kindLabel() !== 'লেখা' ? $p->kindLabel() : $p->section?->name_bn)->filter()->unique()->take(4)->implode(', ');
        $about = trim(strip_tags((string) $issue->editor_note)) ?: 'হাতপাখার '.$issue->title.': '.\App\Support\Bn::num((string) $posts->count()).'টি লেখা'.($kinds !== '' ? ' ('.$kinds.')' : '').', '.$posts->flatMap->authors->unique('id')->take(4)->map->publicName()->implode(', ').($posts->flatMap->authors->unique('id')->count() > 4 ? ' প্রমুখের' : '').' লেখা। ISSN 2321-3035।';
        $seo = new Seo(title: $issue->title, description: mb_substr($about, 0, 160), canonical: $issue->url(), jsonLd: [JsonLd::issue($issue) + ['description' => mb_substr($about, 0, 300)]]);

        \App\Support\Ads::allow();   // D111

        return view('issue', compact('issue', 'posts', 'seo'));
    }

    private function list(Request $request, string $title, string $description, $posts, array $jsonLd, bool $noindex = false, string $kicker = '', ?Section $section = null, ?string $age = null, ?string $seoTitle = null)
    {
        abort_if($posts->currentPage() > max(1, $posts->lastPage()), 404);   // SEO audit: past the last page is not a page
        $english = \App\Support\EnglishMenu::isEnglishSection($section?->slug);
        $seo = new Seo(
            title: ($seoTitle ?? $title).($posts->currentPage() > 1 ? ($english ? ' — page '.$posts->currentPage() : ' — পাতা '.\App\Support\Bn::num((string) $posts->currentPage())) : ''),
            description: $description,
            canonical: $age ? $section?->url() : ($posts->currentPage() > 1 ? \App\Support\Url::page($request, $posts->currentPage()) : null),
            noindex: $noindex || $posts->currentPage() > 1,
            // D482: the first page of a list names its pieces, in the order shown (unless the page's own data lists them already)
            jsonLd: $posts->currentPage() > 1 || str_contains(json_encode($jsonLd), 'ItemList') ? $jsonLd
                : array_values(array_filter([...$jsonLd, JsonLd::itemList(collect($posts->items())->map(fn ($p) => ['name' => (string) $p->title, 'url' => $p->url()])->all(), $title)])),
        );

        if ($english) {
            $seo->lang = 'en';   // UX review 2026-12-22: the page is drawn with the English menu and footer, so its <html lang> says so too
        }
        // D111: lists with pieces carry ads; never the children's section or an empty page
        if ($posts->total() > 0 && $section?->slug !== Section::KIDS) {
            \App\Support\Ads::allow();
        }

        return view('archive', compact('title', 'posts', 'seo', 'kicker', 'section', 'age'));
    }

    /**
     * Desk preview of an issue's magazine before it is published (owner, 2026-11-12): the pieces chosen for it (attached
     * or in the AI editor's proposal, whatever their state), the editorial even as a draft, the designer's proposed cover.
     * Editors only, never cached, never indexed.
     */
    public function issuePreview(Request $request, Issue $issue)
    {
        abort_unless($request->user()?->hasRole(\App\Enums\Role::Editor), 403);
        [$pieces, $editorial, $rest, $writers] = $this->previewPieces($issue);

        return response()->view('magazine', compact('issue', 'pieces', 'editorial', 'rest', 'writers') + ['preview' => true])
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** The pieces an issue will hold, before its day too (desk preview and print). */
    private function previewPieces(Issue $issue): array
    {
        $ids = (array) ($issue->ai_plan['post_ids'] ?? []);
        $editorial = $issue->editorialPost()?->loadMissing('authors', 'section');
        $rest = Post::with(['authors', 'section'])->where(fn ($q) => $q->where('issue_id', $issue->id)->orWhereIn('id', $ids))
            ->whereNotIn('status', ['rejected', 'archived'])
            ->when($editorial, fn ($q) => $q->whereKeyNot($editorial->id))
            ->orderByRaw('published_at is null')->orderBy('published_at')->get();
        if ($issue->writersOnly() && $ids) {   // D402: the issue editor's reading order (strongest first), not publishing order
            $order = array_flip(array_map('intval', $ids));
            $rest = $rest->sortBy(fn ($p) => [$order[$p->id] ?? PHP_INT_MAX, (string) $p->published_at])->values();
        }
        $rest = \App\Support\IssueBook::withSerials($issue, \App\Support\IssueBook::realWriters($issue, $rest), true);   // D275, D402
        $pieces = ($editorial ? collect([$editorial]) : collect())->concat($rest)->values();
        $writers = $rest->flatMap(fn ($p) => $p->authors->where('is_desk', false))->unique('id')->values();

        return [$pieces, $editorial, $rest, $writers];
    }

    /**
     * D402 (owner: "make the dec sonkha like this… under 48 pages… inside black and white"): the issue as a printer's
     * A5 book, laid out by the same page engine as the book view. Inside pages in black and white, padded to a multiple
     * of four (saddle stitching) and checked against IssueBook::PRINT_PAGES; the colour cover is its own file.
     * Same pieces as the desk preview, so an issue can go to the printer before its day.
     */
    public function issuePrint(Request $request, Issue $issue)
    {
        abort_unless($request->user()?->hasRole(\App\Enums\Role::Editor), 403);
        if (! $issue->writersOnly()) {   // owner: "don't change the existing ones": older issues keep their print page (D68)
            return response()->view('issue-print', ['issue' => $issue, 'pieces' => \App\Support\IssueBook::pieces($issue)])->header('Cache-Control', 'private, no-store');
        }
        [, $editorial, $rest, $writers] = $this->previewPieces($issue);
        $rest->each->loadMissing('serial');

        return response()->view('issue-magazine', compact('issue', 'editorial', 'rest', 'writers'))
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** The issue as a book (D68). Same text as the pieces' own pages, so noindex with the issue as canonical. */
    public function issueBook(string $slug)
    {
        $issue = Issue::where('slug', $slug)->live()->firstOrFail();   // D272: from its day only
        $pieces = \App\Support\IssueBook::pieces($issue);
        abort_if($pieces->isEmpty(), 404);
        // Owner (2026-11-12): the issue as a real magazine, full screen, pages that turn in 3D.
        $editorial = $issue->liveEditorial();
        $rest = $pieces->reject(fn ($p) => $editorial && $p->id === $editorial->id)->values();
        $writers = $rest->flatMap(fn ($p) => $p->authors->where('is_desk', false))->unique('id')->values();

        return view('magazine', compact('issue', 'pieces', 'editorial', 'rest', 'writers'));
    }
}
