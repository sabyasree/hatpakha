<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\Certificate;
use App\Models\Post;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Calls;
use App\Support\Slug;
use App\Support\Url;
use Illuminate\Http\Request;

/** Writer features (owner, 2026-11-24): the public calls page (লেখার ডাক) and a writer's one-page portfolio (লেখক-পরিচিতি). */
class WriterPagesController extends Controller
{
    /**
     * /golpo-kobita-likhun/ (owner, 2026-11-28: "golpo lekhar website" did not find Hatpakha): the page for people who
     * search for a place to write and publish stories and poems. Real facts only; the numbers come from the database.
     */
    /**
     * /hatpakhay-ki-ache/ (owner, 2026-11-29: "one page where it says what a writer gets, what Hatpakha offers…
     * add the reader view"): every feature that is live, for writers, readers and families, each with its link.
     * Real facts only; the counts come from the database.
     */
    public function features()
    {
        [$pieces, $writers, $serials] = \Illuminate\Support\Facades\Cache::remember('hp.features.counts', 86400, fn () => [
            Post::published()->count(),
            Author::where('published_count', '>', 0)->count(),
            \App\Models\Serial::live()->count(),
        ]);
        // Pages that exist only once their checked content is live (they answer 404 before): linked only then (D336)
        $live = \Illuminate\Support\Facades\Cache::remember('hp.features.live', 3600, fn () => [
            'greetings' => rescue(fn () => \App\Http\Controllers\GreetingController::live()->isNotEmpty(), false, false),
            'names' => rescue(fn () => \App\Models\NamePage::where('status', 'live')->get()->contains->isLive(), false, false),
            'babyNames' => rescue(fn () => \App\Support\NameEnglish::pages()->isNotEmpty(), false, false),
            'festivals' => rescue(fn () => \App\Support\FestivalPlan::livePages()->isNotEmpty(), false, false),
            'pujaTimes' => rescue(fn () => \App\Support\FestivalPlan::pageLive(), false, false),
            'english' => rescue(fn () => Post::published()->whereHas('section', fn ($query) => $query->where('slug', 'english'))->exists(), false, false),
        ]);
        $seo = new Seo(
            // SEO review: the brand query and the four uses; "বাংলা সাহিত্য পত্রিকা" stays with home/about, writing with /golpo-kobita-likhun/
            title: 'হাতপাখায় কী কী আছে: লেখা প্রকাশ, গল্প-কবিতা, খেলা, টুলস',
            description: 'হাতপাখা (Hatpakha): বিনামূল্যে লেখা প্রকাশ, ২০১২ থেকে গল্প-কবিতা, বাংলা খেলা, বাংলা টুলস, বাংলা ক্যালেন্ডার ও তিথি, ছোটদের বাংলা শেখা, English পাতা।',
            canonical: Url::to('/hatpakhay-ki-ache'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['হাতপাখায় কী কী আছে', Url::to('/hatpakhay-ki-ache')]])],
        );

        $issue = \App\Models\Issue::latestLive();

        return view('hatpakhay-ki-ache', compact('seo', 'pieces', 'writers', 'serials', 'issue', 'live'));
    }

    public function write()
    {
        [$pieces, $writers] = \Illuminate\Support\Facades\Cache::remember('hp.write.counts', 86400, fn () => [
            Post::published()->count(),
            Author::where('published_count', '>', 0)->count(),
        ]);
        $seo = new Seo(
            title: 'গল্প ও কবিতা লেখার ওয়েবসাইট: হাতপাখায় লিখুন (Golpo Kobita Lekha)',
            description: 'নিজের লেখা গল্প, কবিতা, প্রবন্ধ বা ধারাবাহিক প্রকাশ করতে চান? হাতপাখায় বিনামূল্যে পাঠান: সম্পাদক পড়েন, প্রকাশের পর শংসাপত্র। ২০১২ থেকে।',
            canonical: Url::to('/golpo-kobita-likhun'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['গল্প-কবিতা লিখুন', Url::to('/golpo-kobita-likhun')]])],
        );

        return view('golpo-kobita-likhun', compact('seo', 'pieces', 'writers'));
    }

    /**
     * D422 (owner: "need page in english and bengali - author profile page and lekhoker pata, which explains how to do
     * it, it is free, how it looks; this will be marketing page for author profile, also for SEO"): /lekhoker-pata/ and
     * /author-profile/, one page in two languages (hreflang pair). Every line is a fact about লেখকের ঘর (D337) as it
     * works today; "how it looks" is a labelled drawing plus links to real writers' pages, never an invented writer.
     */
    public function ghorGuide(string $lang)
    {
        $en = $lang === 'en';
        $examples = $this->filledPages();
        $writers = \Illuminate\Support\Facades\Cache::remember('hp.write.writers', 86400, fn () => Author::where('published_count', '>', 0)->count());
        $bn = Url::to('/lekhoker-pata');
        $enUrl = Url::to('/author-profile');
        $seo = $en
            ? new Seo(
                title: 'Free Author Profile Page for Bengali Writers | Hatpakha',
                description: 'Publish a story or poem in Hatpakha and get your own free author page: your photo, a line from your work, all your pieces, a publication list with ISSN, certificates and a visiting card.',
                canonical: $enUrl, lang: 'en', alternates: ['bn' => $bn],
                jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Author profile page', $enUrl]])],
            )
            : new Seo(
                title: 'লেখকের পাতা: বিনামূল্যে নিজের লেখক প্রোফাইল (লেখকের ঘর)',
                description: 'হাতপাখায় একটি লেখা প্রকাশ হলেই বিনামূল্যে নিজের লেখকের পাতা: ছবি, নিজের লেখার একটি লাইন, সব লেখা, ISSN-সহ প্রকাশিত লেখার তালিকা, শংসাপত্র, ভিজিটিং কার্ড।',
                canonical: $bn, alternates: ['en' => $enUrl],
                jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['লেখকের পাতা', $bn]])],
            );

        return view($en ? 'author-profile' : 'lekhoker-pata', compact('seo', 'examples', 'writers'));
    }

    /** /lekhar-dak/: coming issues, this week's পাঠকের কলম, open contests and the editor's wish list. Real data only. */
    public function calls()
    {
        $issues = Calls::issues();
        $kolom = Calls::kolom();
        $contests = Calls::contests();
        $wishlist = Calls::wishlist();
        $seo = new Seo(
            title: 'লেখার ডাক',
            description: 'হাতপাখায় এখন কী লেখা চাই: সামনের সংখ্যা ও তার শেষ তারিখ, এ সপ্তাহের পাঠকের কলম, চলতি প্রতিযোগিতা আর সম্পাদক যা খুঁজছেন।',
            canonical: Url::to('/lekhar-dak'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['লেখার ডাক', Url::to('/lekhar-dak')]])],
        );

        return view('lekhar-dak', compact('seo', 'issues', 'kolom', 'contests', 'wishlist') + ['replyLine' => \App\Support\WriterJourney::replyLine()]);
    }

    /**
     * /lekhok-porichiti/{slug}/: a printable one-page portfolio (photo, bio, pieces with dates under ISSN 2321-3035,
     * certificates with their check links, honours, a QR code to the writer's page). Public but noindex.
     */
    public function profile(Request $request, string $slug)
    {
        $author = Author::where('slug', Slug::normalize($slug))->where('is_desk', false)->first();
        abort_unless($author, 404);
        $posts = Post::published()->whereHas('authors', fn ($q) => $q->whereKey($author->id))->with(['section', 'issue'])->latest('published_at')->limit(200)->get();
        abort_if($posts->isEmpty(), 404);
        $certificates = Certificate::whereNull('revoked_at')->where('author_id', $author->id)->with('post')->latest('issued_at')->limit(60)->get();
        $choices = $posts->whereNotNull('readers_choice')->sortByDesc('readers_choice')->values();
        $qr = rescue(fn () => self::qr($author->url()), null, false);

        return view('lekhok-porichiti', [
            'seo' => new Seo(title: 'লেখক-পরিচিতি: '.$author->publicName(), description: 'হাতপাখায় '.$author->publicName().'-এর লেখা, শংসাপত্র ও সম্মান।', canonical: Url::to('/lekhok-porichiti/'.rawurlencode($author->slug)), noindex: true),
            'author' => $author, 'posts' => $posts, 'certificates' => $certificates, 'choices' => $choices, 'qr' => $qr,
        ]);
    }

    /**
     * /@slug/ (D337): the writer's short address. Only a writer with published pieces (never a desk byline) answers;
     * the target is always built from the writer record, so nothing typed in the address can send readers elsewhere.
     */
    public function short(string $slug)
    {
        // D344: asks for a live piece itself, not the kept count (which could lag behind a scheduled piece)
        $author = Author::where('slug', Slug::normalize(rawurldecode($slug)))->where('is_desk', false)->whereHas('posts', fn ($q) => $q->published())->first();
        if (! $author && isset(self::DEMO[Slug::normalize(rawurldecode($slug))])) {
            return $this->demo(self::DEMO[Slug::normalize(rawurldecode($slug))]);
        }
        abort_unless($author, 404);

        return redirect()->to($author->url(), 301);
    }

    /** D448: the sample addresses printed on /lekhoker-pata/ and /author-profile/; people type them to see what happens. */
    public const DEMO = ['আপনার-নাম' => 'bn', 'your-name' => 'en'];

    /**
     * D448 (owner: "create a page for hatpakha.com/@আপনার-নাম where it will show, writer will get a profile, show a demo
     * also"): the sample address answers with a short page instead of "not found": this address becomes yours, a
     * labelled drawing of the page (no writer shown, real or invented), and real writers' pages with their own short
     * addresses. Not for search: /lekhoker-pata/ and /author-profile/ are the pages that should rank.
     */
    private function demo(string $lang)
    {
        $en = $lang === 'en';
        $here = Url::to($en ? '/@your-name' : '/@আপনার-নাম');
        $seo = $en
            ? new Seo(title: 'hatpakha.com/@your-name: this address can be yours | Hatpakha', description: 'A sample of the free author page every Hatpakha writer gets, at a short address of their own.', canonical: $here, lang: 'en', noindex: true)
            : new Seo(title: 'hatpakha.com/@আপনার-নাম: এই ঠিকানা আপনার হতে পারে', description: 'হাতপাখার প্রত্যেক লেখক নিজের নামে একটি পাতা পান, বিনামূল্যে। দেখতে কেমন, তার নমুনা।', canonical: $here, noindex: true);

        return view('lekhok-demo', ['seo' => $seo, 'en' => $en, 'examples' => $this->filledPages()]);
    }

    /** Three real writers whose page is filled in (photo, their own line, 3+ pieces); ids only in the cache (D18). */
    private function filledPages()
    {
        $ids = \Illuminate\Support\Facades\Cache::remember('hp.ghor-guide.examples', 86400, fn () => Author::where('is_desk', false)
            ->where('published_count', '>=', 3)->whereNotNull('avatar_path')->whereNotNull('home_line')->where('home_line', '!=', '')
            ->orderByDesc('published_count')->limit(12)->pluck('id')->all());

        return Author::whereIn('id', $ids)->get()
            ->filter(fn ($a) => $a->homeLinePost?->isLive() && $a->posts()->published()->exists())
            ->sortByDesc('published_count')->take(3)->values();
    }

    /** The visiting card (D337): ten to an A4 sheet, fronts then backs, with crop marks. Public, not for search. */
    public function card(string $slug)
    {
        $author = Author::where('slug', Slug::normalize($slug))->where('is_desk', false)->first();
        abort_unless($author && $author->posts()->published()->exists(), 404);
        $line = (string) $author->home_line;
        if ($line !== '' && ! $author->homeLinePost?->isLive()) {
            $line = '';
        }

        return view('lekhok-card', [
            'seo' => new Seo(title: 'ভিজিটিং কার্ড: '.$author->publicName(), description: 'হাতপাখায় '.$author->publicName().'-এর ভিজিটিং কার্ড।', canonical: Url::to('/lekhok-porichiti/'.rawurlencode($author->slug).'/card'), noindex: true),
            'author' => $author, 'line' => $line, 'qr' => rescue(fn () => self::qr($author->url()), null, false),
            'latin' => \App\Support\WriterHome::hasLatinName($author) ? \App\Support\WriterHome::latinName($author) : null,
        ]);
    }

    /** The writer page's address as a navy QR code (inline SVG), like the certificates (D73). */
    private static function qr(string $url): string
    {
        $options = new \chillerlan\QRCode\QROptions([
            'outputInterface' => \chillerlan\QRCode\Output\QRMarkupSVG::class, 'outputBase64' => false, 'svgAddXmlHeader' => false,
            'drawLightModules' => false, 'connectPaths' => true, 'addQuietzone' => false,
        ]);
        $svg = (new \chillerlan\QRCode\QRCode($options))->render($url);

        return str_replace(['fill="#000"', '<svg '], ['fill="#13212C"', '<svg width="110" height="110" role="img" aria-label="লেখক-পাতার QR কোড" '], $svg);
    }
}
