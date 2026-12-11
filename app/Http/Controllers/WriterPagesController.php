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
        abort_unless($author, 404);

        return redirect()->to($author->url(), 301);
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
