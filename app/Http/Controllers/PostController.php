<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Post;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\SerialGate;
use App\Support\Slug;

class PostController extends Controller
{
    /**
     * D251 (owner: "there is no way to see how it looks before publish from desk"): the piece exactly as readers will
     * see it, whatever its state, for desk staff only. Never indexed, never cached, never counted as a read, no ads.
     */
    public function preview(\Illuminate\Http\Request $request, Post $post)
    {
        abort_unless($request->user()?->hasRole(\App\Enums\Role::Editor), 403);
        request()->attributes->set('hp.preview', true);

        return response($this->render($post->loadMissing(['authors', 'section', 'issue', 'tags']), true))
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function __invoke(string $slug)
    {
        $post = Post::published()->with(['authors', 'section', 'issue', 'tags'])
            ->where('slug', Slug::normalize($slug))->first();

        if (! $post) {
            return $this->page($slug) ?? app(LegacyController::class)->fallback(request());
        }

        return $this->render($post);
    }

    private function render(Post $post, bool $preview = false)
    {
        if ($post->language === 'en') {
            \App\Support\EnglishMenu::speakEnglish();   // D485: before the page is drawn, so its labels and dates are English
        }

        // D241: a feeling a guest tapped before logging in is recorded now, once, and the card asks for a line.
        if (! $preview && ($later = session('feel_later')) && auth()->check() && (int) ($later['post'] ?? 0) === $post->id) {
            session()->forget('feel_later');
            if (\App\Support\Feelings::mine(auth()->user(), $post) === null) {
                \App\Support\Feelings::set(auth()->user(), $post, (string) ($later['feeling'] ?? ''));
                $post->refresh();
                session()->now('felt', true);
            }
        }

        // "আরও পড়ুন": the SEO expert's picks (D46), otherwise the newest in the same section.
        $picked = array_map('intval', (array) $post->related_ids);
        $related = $picked
            ? Post::published()->with('authors')->whereIn('id', $picked)->when($post->isKids(), fn ($q) => $q->where('section_id', $post->section_id))->get()->sortBy(fn ($p) => array_search($p->id, $picked))->values()
            : collect();
        if ($related->count() < 3) {
            $related = $related->concat(Post::published()->with('authors')
                ->where('section_id', $post->section_id)->whereKeyNot($post->id)->whereNotIn('id', $related->pluck('id'))
                ->where('noindex', false)   // a piece kept out of search is not what we offer next
                ->latest('published_at')->limit(3 - $related->count())->get());
        }

        // "পরের লেখা" (mobile UX review): one more by the same writer first, when there is one.
        $writerIds = $post->authors->where('is_desk', false)->pluck('id');
        if ($writerIds->isNotEmpty() && ($same = Post::published()->with('authors')->whereKeyNot($post->id)->whereNotIn('id', $related->pluck('id'))
            ->whereHas('authors', fn ($q) => $q->whereIn('authors.id', $writerIds))
            ->where('noindex', false)
            ->when($post->isKids(), fn ($q) => $q->where('section_id', $post->section_id))   // D101: children stay among children's pieces
            ->inRandomOrder()->first())) {
            $related = collect([$same])->concat($related)->take(4)->values();
        }

        // D252: comments with their published replies under them (one level)
        $comments = $post->comments()->with(['user', 'replies' => fn ($q) => $q->with('user')->where('status', 'approved')->oldest()])
            ->whereNull('parent_id')->where('status', 'approved')->oldest()->limit(50)->get();

        $crumbs = [[$post->language === 'en' ? 'Hatpakha' : 'হাতপাখা', url('/').'/']];   // D485: an English piece's trail reads English
        if ($post->isEpisode()) {
            // D436: an episode sits under its serial: হাতপাখা › ধারাবাহিক › the serial › পর্ব N
            $crumbs[] = ['ধারাবাহিক', \App\Support\Url::to('/dharabahik')];
            $crumbs[] = [$post->serial->title, $post->serial->url()];
            $crumbs[] = ['পর্ব '.\App\Support\Bn::num((string) $post->episode_no), $post->url()];
        } else {
            if ($post->section) {
                $crumbs[] = [$post->section->name_bn, $post->section->url()];
            }
            $crumbs[] = [$post->title, $post->url()];
        }

        // D436: from the fourth episode of a serial, a guest gets the opening and a sign-in box. The page is never kept
        // by a shared cache (GuestPageCache reads hp.gated), so the guest's cut copy, a signed-in reader's whole one and
        // the whole one a proved search crawler gets can never be served to one another.
        $gate = null;
        if (SerialGate::inRange($post)) {
            [$opening, $rest] = SerialGate::split((string) $post->body_html);
            if ($rest !== '') {
                $gate = ['locked' => ! $preview && SerialGate::locked($post, request()->user(), request()), 'opening' => $opening, 'rest' => $rest,
                    'whole' => $rest === trim((string) $post->body_html)];
                request()->attributes->set('hp.gated', true);
            }
        }
        $moreSerials = $post->isEpisode()
            ? \App\Models\Serial::live()->whereKeyNot($post->serial_id)->limit(3)->get() : collect();

        $seo = new Seo(
            title: $post->searchTitle(),
            description: $post->metaDescription(),
            canonical: $post->url(),
            noindex: $preview || $post->noindex || $post->isTextless(),   // D348
            image: \App\Support\ShareImage::forPost($post),
            type: 'article',
            lang: $post->language,
            jsonLd: [JsonLd::post($post, $gate !== null), JsonLd::breadcrumbs($crumbs)],
            publishedAt: $post->published_at?->toAtomString(),
            shareTitle: $post->shareTitle(),
            alternates: ($twin = $preview ? null : $post->twin()) ? [$twin->language => $twin->url()] : [],   // D447
        );

        if ($post->isKids()) {
            request()->attributes->set('hp.no_ads', true);   // D101: no ads around children's pieces
        } elseif (! $preview && ! $post->no_ads && $post->isLive()) {
            \App\Support\Ads::allow();   // D111
        }

        return view('post', compact('post', 'related', 'comments', 'seo', 'crumbs', 'preview', 'gate', 'moreSerials') + ['twin' => $twin ?? null]);
    }

    /** Static pages share the /{slug}/ namespace with posts, exactly as on WordPress. */
    private function page(string $slug)
    {
        $page = Page::published()->where('slug', Slug::normalize($slug))->first();
        if (! $page) {
            return null;
        }

        $crumbs = [['হাতপাখা', url('/').'/'], [$page->title, $page->url()]];
        $seo = new Seo(
            // D346: the alphabet page carries the words people search for, unless the owner wrote its own title
            title: $page->slug === 'bornomala' && blank($page->seo_title ?? null) ? 'বাংলা বর্ণমালা: স্বরবর্ণ ও ব্যঞ্জনবর্ণ (Bengali Alphabet)' : $page->metaTitle(),
            description: $page->metaDescription(),
            canonical: $page->url(),
            noindex: $page->noindex,
            jsonLd: [JsonLd::breadcrumbs($crumbs)],
        );

        if ($page->slug === 'bornomala') {
            request()->attributes->set('hp.no_ads', true);   // D101
            request()->attributes->set('hp.no-bottom-nav', true);   // D321: no "লিখুন" or menus under a child's finger
        }

        return view('page', compact('page', 'seo', 'crumbs'));
    }
}
