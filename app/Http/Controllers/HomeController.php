<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Comment;
use App\Models\Post;
use App\Seo\JsonLd;
use App\Seo\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /** The home page's daily cache key (plus the date). /desk clears it after a pick or an honour; one name for both. */
    public const CACHE = 'home:v3:';

    public const TITLE = 'হাতপাখা — বাংলা অনলাইন সাহিত্য পত্রিকা | Bengali Magazine';

    /** The day's choices (ids and numbers only), shared by the home page and the morning page (D441). */
    public static function dayIds(): array
    {
        return Cache::remember(self::CACHE.now()->toDateString(), now()->addMinutes(15), function () {
            $base = fn () => Post::published()->latest('published_at');
            // Owner (2026-11-09): "it can be anything, why only poem?" The daily piece rotates: a poem, then a story,
            // then other prose (essay, travel, heritage…), each chosen afresh per date. Never children's, editorial,
            // English or a serial episode out of order.
            $kind = ['poem', 'story', 'prose'][(int) now('Asia/Kolkata')->dayOfYear % 3];
            $pool = fn (string $kind) => $base()->where('language', 'bn')->whereNull('serial_id')
                ->whereHas('section', fn ($q) => $q->whereNotIn('slug', ['chhotoder', 'editorial', ...\App\Support\EnglishMenu::ENGLISH_SECTIONS]))
                ->when($kind === 'poem', fn ($q) => $q->where('format', 'poem'))
                ->when($kind === 'story', fn ($q) => $q->where('format', '!=', 'poem')->whereHas('section', fn ($s) => $s->where('slug', 'short-stories')))
                ->when($kind === 'prose', fn ($q) => $q->where('format', '!=', 'poem')->whereHas('section', fn ($s) => $s->where('slug', '!=', 'short-stories')))
                ->limit(80)->pluck('id');
            $poemIds = $pool($kind);
            if ($poemIds->isEmpty()) {
                $poemIds = $pool('poem');
            }

            return [
                // Poem of the day: deterministic per date, so the cached page and share cards agree.
                'poemOfDay' => $poemIds->isEmpty() ? null : $poemIds[crc32(now()->toDateString()) % $poemIds->count()],
                // "এই দিনে": a piece published this calendar week in an earlier year.
                'onThisDay' => Post::published()->whereYear('published_at', '<', now()->year)
                    ->whereMonth('published_at', now()->month)->get(['id', 'slug', 'published_at'])
                    ->filter(fn (Post $p) => abs($p->published_at->day - now()->day) <= 3)
                    ->sortBy(fn (Post $p) => crc32($p->slug.now()->toDateString()))->first()?->id,
                // "পাঠকের চিঠি": real reader comments, opted-in only (docs/SECURITY.md §8).
                'letters' => Comment::where('status', 'approved')->where('feature_opt_out', false)
                    ->latest()->limit(200)->get(['id', 'body'])
                    ->filter(fn ($c) => \App\Support\HomeLetters::ok((string) $c->body))   // 2026-12-02: no greetings, adverts, links or numbers
                    ->unique(fn ($c) => \App\Models\Comment::sameText($c->body))   // 2026-12-02: one reader's comment sent twice showed twice
                    ->take(12)->pluck('id')->all(),   // D289: a pool of 12, chosen per visit (D368: two shown)
                // D368: the "কী পড়বেন আজ?" tiles, each with the cover of the newest piece there that has one (paths only)
                'tiles' => self::tileCovers(),
                'counts' => [
                    'years' => now()->year - 2012,
                    'writers' => Author::where('published_count', '>', 0)->count(),
                    'pieces' => Post::published()->count(),
                ],
            ];
        });
    }

    public function __invoke(Request $request)
    {
        // Old WordPress "?p=123" links → the post's permanent URL.
        if (ctype_digit((string) $request->query('p'))) {
            // Archived posts still redirect: their own URL then answers 410/301 from the redirects table.
            $post = Post::whereIn('status', ['published', 'archived'])->where('legacy_wp_id', (int) $request->query('p'))->firstOrFail();

            return redirect($post->url(), 301);
        }
        if (ctype_digit((string) $request->query('page_id'))) {
            $page = \App\Models\Page::published()->where('legacy_wp_id', (int) $request->query('page_id'))->firstOrFail();

            return redirect($page->url(), 301);
        }
        // ?author=N revealed user names on WordPress (user enumeration): never map it. Old ?cat=, ?s=, ?m= → home.
        if ($request->hasAny(['author', 'cat', 's', 'm', 'attachment_id', 'tag'])) {
            return redirect(url('/').'/', 301);
        }

        // Cache only IDs/scalars: Laravel refuses to unserialize models from the cache (a good default).
        $ids = self::dayIds();

        $load = fn (array $idList) => Post::with(['authors', 'section'])->whereKey($idList)->get()
            ->sortBy(fn ($p) => array_search($p->id, $idList))->values();

        // The owner-approved weekly picks (D48) take the place of the automatic ones.
        $pick = json_decode((string) \App\Models\Setting::get('home.pick'), true) ?: [];
        $otd = json_decode((string) \App\Models\Setting::get('home.on_this_day'), true) ?: [];
        if (($pickPost = ! empty($pick['post_id']) ? Post::published()->with('authors')->find($pick['post_id']) : null)) {
            $ids['poemOfDay'] = $pickPost->id;
        }
        if (! empty($otd[now('Asia/Kolkata')->toDateString()])) {
            $ids['onThisDay'] = Post::published()->whereKey($otd[now('Asia/Kolkata')->toDateString()])->value('id') ?? $ids['onThisDay'];
        }

        $data = [
            'pickNote' => $pickPost ? ($pick['note'] ?? null) : null,
            'poemOfDay' => $ids['poemOfDay'] ? Post::with('authors', 'section')->find($ids['poemOfDay']) : null,
            'readersChoice' => \App\Support\Feelings::latest(),   // D232
            'onThisDay' => $ids['onThisDay'] ? Post::with('authors')->find($ids['onThisDay']) : null,
            'letters' => Comment::with('post')->whereKey($ids['letters'])->get(),
            'counts' => $ids['counts'],
            // D66: writers honoured in the last 60 days (D368: the home page shows the one in the spotlight).
            'honoured' => $honoured = Author::whereNotNull('honour_label')->where('honoured_at', '>=', now()->subDays(60))->latest('honoured_at')->limit(4)->get(),
            // D78: the spotlight near the top: this month's writer (else the latest honour, 45 days), with a piece and an exact line.
            'spotlight' => $spot = $honoured->where('honoured_at', '>=', now()->subDays(45))->sortByDesc(fn ($a) => [str_starts_with((string) $a->honour_label, 'মাসের লেখক') ? 1 : 0, $a->honoured_at])->first(),
            'spotlightPost' => $spot ? (Post::published()->find($spot->honour_post_id) ?? $spot->posts()->published()->latest('published_at')->first()) : null,
            'milestones' => \App\Support\Milestones::forHome(),
            // D97: the collection in season (else the newest)
            'collection' => $col = \App\Models\Collection::featured(),
            'collectionPosts' => $col ? $col->posts()->take(9) : collect(),   // D289: three shown, chosen per visit (D368: the first large)
            'isPick' => (bool) $pickPost,
            // D108: running serials, the one with the newest episode first
            'serials' => \App\Models\Serial::live()->limit(3)->get(),
            // Owner (2026-11-12, found in the full check): the month's issue had no way in from the home page.
            'issue' => $issue = \App\Models\Issue::latestLive(),
            'issueEditorial' => $issue?->liveEditorial(),
            'issueCount' => $issue ? $issue->posts()->published()->count() : 0,
            // D368: "কী পড়বেন আজ?" (picture tiles to sections, topics and the children's pages)
            'tiles' => self::tiles($ids['tiles']),
            // D288, D368: the newest pieces; four of them (not the pick above) in "আজকের লেখা"
            'newest' => Post::published()->with(['authors', 'section'])->whereDoesntHave('section', fn ($q) => $q->where('slug', \App\Models\Section::KIDS))
                ->latest('published_at')->limit(6)->get(),
            // C1: "যেখানে থেমেছিলেন" for a signed-in reader who keeps a reading history (their pages are never shared, D65)
            'resume' => ($u = $request->user()) && $u->reading_history ? \App\Support\ReadingHistory::unfinished($u, 1)->first() : null,
        ];

        $seo = new Seo(
            // 2026-11-25: people search in English too ("online Bengali magazine"); the page had no English words.
            title: self::TITLE,
            description: 'হাতপাখা: ২০১২ থেকে বাংলা কবিতা, গল্প, প্রবন্ধ ও ভ্রমণকথার অনলাইন সাহিত্য পত্রিকা। লেখা পাঠান বিনামূল্যে। Hatpakha, an online Bengali literary magazine.',
            jsonLd: [JsonLd::organization(), JsonLd::website(), JsonLd::periodical()],
        );

        \App\Support\Ads::allow();   // D111

        return view('home', $data + ['seo' => $seo]);
    }

    /**
     * D368: the six "কী পড়বেন আজ?" tiles: key => [label, kind (section|topic), slug]. A topic tile shows only while
     * the topic page is live (Topics::live), a section tile only while the section is active.
     */
    public const TILES = [
        'golpo' => ['গল্প', 'section', 'short-stories'],
        'kobita' => ['কবিতা', 'section', 'poetry'],
        'bhromon' => ['ভ্রমণ', 'section', 'travel'],
        'prem' => ['প্রেমের গল্প', 'topic', 'premer-golpo'],
        'rohosyo' => ['রহস্য গল্প', 'topic', 'rohosyo-golpo'],
        'chhotoder' => ['ছোটদের হাতপাখা', 'section', \App\Models\Section::KIDS],
    ];

    /** @return array<string, array{0:string,1:int,2:int}|null> tile key => [cover path, width, height] (scalars, cached with the home data) */
    private static function tileCovers(): array
    {
        $out = [];
        foreach (self::TILES as $key => [, $kind, $slug]) {
            $p = Post::published()->where('noindex', false)->whereNotNull('featured_image_path')->where('featured_image_width', '>=', 600)
                ->when($kind === 'section', fn ($q) => $q->whereHas('section', fn ($s) => $s->where('slug', $slug)))
                ->when($kind === 'topic', fn ($q) => $q->whereJsonContains('topics', $slug))
                ->latest('published_at')->first(['featured_image_path', 'featured_image_width', 'featured_image_height']);
            $out[$key] = $p ? [(string) $p->featured_image_path, (int) $p->featured_image_width, (int) $p->featured_image_height] : null;
        }

        return $out;
    }

    /** @return list<array{label:string,url:string,img:?array}> the tiles that have somewhere to go */
    private static function tiles(array $covers): array
    {
        $live = \App\Support\Topics::live();
        $sections = \App\Models\Section::where('is_active', true)->whereIn('slug', collect(self::TILES)->where(1, 'section')->pluck(2))->get()->keyBy('slug');
        $out = [];
        foreach (self::TILES as $key => [$label, $kind, $slug]) {
            $url = $kind === 'topic'
                ? (isset($live[$slug]) ? \App\Support\Topics::url($slug) : null)
                : $sections->get($slug)?->url();
            if ($url) {
                $out[] = ['label' => $label, 'url' => $url, 'img' => $covers[$key] ?? null];
            }
        }

        return $out;
    }
}
