<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['is_active' => 'boolean', 'in_top_bar' => 'boolean']; }

    /** Menu groups (D95), in this order. */
    public const GROUPS = ['literature' => 'সাহিত্য', 'life' => 'জীবন ও সংস্কৃতি', 'kids' => 'ছোটদের', 'other' => 'আরও'];

    /** D101: the children's section. */
    public const KIDS = 'chhotoder';

    /**
     * What people type into Google for a section (2026-11-25: "কবিতা | হাতপাখা" matched nobody's search):
     * slug => [page title, description used when the section has no introduction of its own].
     */
    public const SEARCH = [
        'poetry' => ['বাংলা কবিতা (Bangla Kobita): নতুন ও চেনা কবিদের কবিতা', 'হাতপাখার বাংলা কবিতা: ২০১২ থেকে নতুন ও চেনা কবিদের কবিতা, এক জায়গায়। পড়ুন, আর নিজের কবিতা পাঠান বিনামূল্যে।'],
        'short-stories' => ['বাংলা গল্প ও ছোটগল্প (Bangla Golpo, Choto Golpo)', 'হাতপাখার বাংলা ছোটগল্প: ২০১২ থেকে নতুন ও চেনা লেখকদের গল্প, এক জায়গায়। পড়ুন, আর নিজের গল্প পাঠান বিনামূল্যে।'],
        'literature' => ['বাংলা প্রবন্ধ ও নিবন্ধ', 'হাতপাখার বাংলা প্রবন্ধ: সাহিত্য, সমাজ আর মানুষ নিয়ে লেখা, ২০১২ থেকে। পড়ুন, আর নিজের প্রবন্ধ পাঠান বিনামূল্যে।'],
        'travel' => ['বাংলা ভ্রমণকাহিনি ও ভ্রমণকথা (Bhromon Kahini)', 'হাতপাখার বাংলা ভ্রমণকাহিনি: লেখকদের নিজের চোখে দেখা পাহাড়, সমুদ্র, শহর আর গ্রাম। পড়ুন, আর নিজের ভ্রমণের গল্প পাঠান।'],
        'translated' => ['অনুবাদ সাহিত্য: বাংলায় অনুবাদ', 'হাতপাখার অনুবাদ: নানা ভাষার কবিতা, গল্প আর প্রবন্ধ, বাংলায়। পড়ুন, আর নিজের অনুবাদ পাঠান বিনামূল্যে।'],
        'anugolpo' => ['বাংলা অণুগল্প (Anugolpo): এক মিনিটের গল্প', null],
        // keyword research, 2026-11-30 (D346): the words people type, beside the section's own name
        'chhotoder' => ['ছোটদের গল্প ও ছড়া (Bengali Stories for Kids)', 'ছোটদের বাংলা গল্প ও ছড়া, শুনে শুনে পড়ার জন্য; সঙ্গে বাংলা শিখি, বর্ণমালা লেখার পাতা আর রং করার ছবি। Bengali stories and rhymes for kids, with audio.'],
        'rohosyomoy' => ['রহস্যময় বাংলা: লোককথা ও কিংবদন্তি', null],
        'heritage' => ['ঐতিহ্য ও উৎসব: বাংলার মেলা, পার্বণ ও মন্দির', null],
        'kitchen' => ['রান্নাঘরের গল্প: বাংলা রান্না ও স্মৃতি', null],
        'sher-o-shayari' => ['শের-ও-শায়েরি (Bangla Shayari)', null],
        'english' => ['English poems, stories and essays', 'Poems, stories and essays in English from Hatpakha (হাতপাখা), an online Bengali literary magazine. ISSN 2321-3035.'],
        // the kinds of English writing (App\Support\EnglishHome, 2026-12-22)
        'english-poems' => ['English poems', 'Poems written in English, from Hatpakha (হাতপাখা), an online Bengali literary magazine published since 2012. ISSN 2321-3035. Free to read.'],
        'english-stories' => ['English short stories', 'Short stories written in English, from Hatpakha (হাতপাখা), an online Bengali literary magazine published since 2012. ISSN 2321-3035. Free to read.'],
        'english-essays' => ['English essays', 'Essays written in English, from Hatpakha (হাতপাখা), an online Bengali literary magazine published since 2012. ISSN 2321-3035. Free to read.'],
    ];

    /** D346: the visible heading of a section page; the two big sections say what they are in full. */
    public const HEADINGS = ['poetry' => 'বাংলা কবিতা', 'short-stories' => 'বাংলা গল্প', 'chhotoder' => 'ছোটদের গল্প ও ছড়া', 'english' => 'All English writing'];

    public function heading(): string
    {
        return self::HEADINGS[$this->slug] ?? $this->name_bn;
    }

    /** The page title for Google (without " | হাতপাখা"). */
    public function searchTitle(): string
    {
        return self::SEARCH[$this->slug][0] ?? $this->name_bn;
    }

    public function searchDescription(): string
    {
        $written = self::SEARCH[$this->slug][1] ?? null;
        // D490: the children's section's own text is an introduction with an English line in brackets; cut to a
        // description's length it ended inside the bracket. Its description is the one written for search.
        if ($written !== null && $this->slug === self::KIDS) {
            return $written;
        }

        return $this->about ?: ($written ?? "হাতপাখার {$this->name_bn} — সব লেখা।");
    }

    /**
     * The published pieces this section's page lists. "english" lists every English piece, whichever English section
     * it is filed in (App\Support\EnglishHome), so filing a piece under English poems takes nothing away from it.
     */
    public function listed(): \Illuminate\Database\Eloquent\Builder
    {
        return $this->slug === \App\Support\EnglishHome::ALL ? \App\Support\EnglishHome::pieces() : Post::published()->where('section_id', $this->id);
    }

    /**
     * Active sections that are listed by themselves in the Bengali menus and lists: not the kinds of English writing,
     * which sit under the one English entry.
     */
    public function scopeOwnEntry(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_active', true)->whereNotIn('slug', \App\Support\EnglishHome::kindSlugs());
    }

    /** Sections whose page has something to list (see listed()). */
    public function scopeWithPieces(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        $english = \App\Support\EnglishHome::any();

        return $query->where(fn ($q) => $q->whereHas('posts', fn ($p) => $p->published())
            ->when($english, fn ($e) => $e->orWhere('slug', \App\Support\EnglishHome::ALL)));
    }

    public function posts(): HasMany { return $this->hasMany(Post::class); }

    public function url(): string
    {
        // the serials have their own page; /category/dharabahik/ only redirects there
        return \App\Support\Url::to($this->slug === 'dharabahik' ? '/dharabahik' : '/category/'.rawurlencode($this->slug));
    }

    protected static function booted(): void
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::deleteMultiple(['sections.nav', 'sections.all', 'sections.menu.v2', 'sections.choices']));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::deleteMultiple(['sections.nav', 'sections.all', 'sections.menu.v2', 'sections.choices']));
    }

    /** Header menu (D65): cached 10 minutes as plain arrays (models are never cached, D18). */
    /** Every active section, for the "বিভাগ" menu on phones (mobile UX review). */
    public static function allLinks(): array
    {
        return self::onThisHost(\Illuminate\Support\Facades\Cache::remember('sections.all', 600, fn () => self::ownEntry()->withPieces()
            ->orderBy('sort')->get()->map(fn (self $s) => [$s->name_bn, \App\Support\Url::path($s->url())])->all()));
    }

    /** C5: the sections a search can be narrowed to, slug => name (scalars only, D18). */
    public static function searchChoices(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('sections.choices', 600, fn () => self::ownEntry()->where('slug', '!=', 'dharabahik')
            ->withPieces()->orderBy('sort')->pluck('name_bn', 'slug')->all());
    }

    /**
     * D482: the cache keeps paths only; the host is put on here, at each request (a cached whole address carried the host
     * of the request that filled the cache to every page). @param list<array> $links each [name, path, …]
     */
    private static function onThisHost(array $links): array
    {
        return array_map(fn (array $l) => [$l[0], \App\Support\Url::here((string) $l[1]), ...array_slice($l, 2)], $links);
    }

    public static function navLinks(): array
    {
        return self::onThisHost(\Illuminate\Support\Facades\Cache::remember('sections.nav', 600, fn () => self::ownEntry()->orderBy('sort')->limit(6)->get()
            ->map(fn (self $s) => [$s->name_bn, \App\Support\Url::path($s->url())])->all()));
    }

    /**
     * The site menu (D95, UX review): the top bar's chosen sections, and every section grouped by kind for the
     * "সব বিভাগ" panel and the phone menu. English is an ordinary section in "আরও" (owner, 2026-11-07).
     * Every active section is shown, new empty ones too: their page invites writers (owner, D96). Plain arrays, cached 10 minutes as paths (D482): the host is added at each request.
     * Each link is [name, url, lang].
     *
     * @return array{top: list<array{0:string,1:string,2:string}>, groups: list<array{label:string, links: list<array{0:string,1:string,2:string}>}>}
     */
    public static function menu(): array
    {
        $menu = \Illuminate\Support\Facades\Cache::remember('sections.menu.v2', 600, function () {
            $live = self::ownEntry()->orderBy('sort')->get();   // the kinds of English writing sit under the one English entry
            $link = fn (self $s) => [$s->name_bn, $s->slug === 'dharabahik' ? '/dharabahik/' : \App\Support\Url::path($s->url()), \App\Support\EnglishMenu::isEnglishSection($s->slug) ? 'en' : 'bn'];   // D108
            $groups = [];
            foreach (self::GROUPS as $key => $label) {
                $links = $live->where('nav_group', $key)->map($link)->values()->all();
                if ($key === 'kids' && $links) {
                    $links[] = ['বর্ণমালা', '/bornomala/', 'bn'];   // D101
                    $links[] = ['ছোটদের ছাপার পাতা (ইংরেজিতে)', \App\Support\Url::path(\App\Support\KidsHub::url()), 'bn'];   // the English children's section, named in Bengali (UX review 2026-12-22)
                }
                if ($links) {
                    $groups[] = ['label' => $label, 'links' => $links];
                }
            }

            return ['top' => $live->where('in_top_bar', true)->take(5)->map($link)->values()->all(), 'groups' => $groups];
        });

        return ['top' => self::onThisHost($menu['top']), 'groups' => array_map(fn (array $g) => ['label' => $g['label'], 'links' => self::onThisHost($g['links'])], $menu['groups'])];
    }
}
