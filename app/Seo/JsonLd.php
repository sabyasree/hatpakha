<?php

namespace App\Seo;

use App\Models\Author;
use App\Models\Issue;
use App\Models\Post;
use App\Support\Url;

/** The only place JSON-LD is built (docs/SEO.md §3). Never hand-write it in templates. */
final class JsonLd
{
    public const ISSN = '2321-3035';

    /** D290: Hatpakha's Wikidata entry (made by the owner, 2026-11-25), so Google ties the site to it. */
    public const WIKIDATA = 'https://www.wikidata.org/wiki/Q142281102';

    public static function organization(): array
    {
        return [
            '@type' => 'Organization',
            '@id' => Url::to('/').'#org',
            'name' => 'Hatpakha',
            'alternateName' => ['হাতপাখা', 'Hatpakha Bengali Magazine', 'হাতপাখা পত্রিকা'],
            'description' => 'An online Bengali literary magazine: poems, stories, essays and travel writing. বাংলা অনলাইন সাহিত্য পত্রিকা।',
            'foundingDate' => '2012',
            'url' => Url::to('/'),
            'logo' => asset('images/logo.png'),
            'sameAs' => array_values(array_filter([self::WIKIDATA, config('services.social.facebook'), config('services.social.instagram'), config('services.social.linkedin'), config('services.social.x'), config('services.social.telegram'), config('services.social.pinterest'), config('services.social.youtube'), config('services.social.whatsapp')], fn ($u) => is_string($u) && str_starts_with($u, 'https://'))) ?: null,
            // D126 (keeps D89): how to reach the desk is the contact form, never a public address or phone number.
            'contactPoint' => [
                ['@type' => 'ContactPoint', 'contactType' => 'editorial', 'url' => Url::to('/contact-us'), 'availableLanguage' => ['bn', 'en']],
                ['@type' => 'ContactPoint', 'contactType' => 'submissions', 'url' => Url::to('/submissions'), 'availableLanguage' => ['bn', 'en']],
            ],
        ];
    }

    public static function periodical(): array
    {
        return [
            '@type' => 'Periodical',
            '@id' => Url::to('/').'#periodical',
            'name' => 'হাতপাখা',
            'alternateName' => ['Hatpakha', 'Hatpakha Magazine', 'Hatpakha Bengali Magazine'],
            'description' => 'বাংলা অনলাইন সাহিত্য পত্রিকা: কবিতা, গল্প, প্রবন্ধ, ভ্রমণকথা। An online Bengali literary magazine.',
            'genre' => 'Literature',
            'startDate' => '2012',
            'issn' => self::ISSN,
            'sameAs' => [self::WIKIDATA],
            'inLanguage' => 'bn',
            'url' => Url::to('/'),
            'publisher' => ['@type' => 'Organization', '@id' => Url::to('/').'#org', 'name' => 'হাতপাখা', 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo.png')]],   // D347: whole, not only a pointer to the home page
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => Url::to('/').'#website',
            'url' => Url::to('/'),
            'name' => 'হাতপাখা',
            'inLanguage' => 'bn',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => Url::to('/search').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /** @param  list<string>  $knowsAbout  the sections the writer writes in (D337) */
    public static function person(Author $a, array $knowsAbout = []): array
    {
        $latin = \App\Support\WriterHome::hasLatinName($a) ? \App\Support\WriterHome::latinName($a) : null;

        return array_filter([
            '@type' => 'Person',
            '@id' => $a->url().'#person',
            'name' => $a->publicName(),
            'alternateName' => $latin,
            'url' => $a->url(),
            'description' => $a->bio ? mb_substr(html_entity_decode(strip_tags($a->bio), ENT_QUOTES | ENT_HTML5), 0, 300) : null,
            'image' => $a->avatar_path ? url($a->avatar_path) : null,
            'homeLocation' => $a->city ? ['@type' => 'Place', 'name' => $a->city] : null,
            'knowsAbout' => array_values(array_filter($knowsAbout)) ?: null,
            'award' => $a->honour_label ?: null,
            // only the writer's own profile sites (D337, SEO review): never shops
            'sameAs' => array_values(array_filter((array) $a->links, fn ($u) => is_string($u) && str_starts_with($u, 'https://'))) ?: null,
        ]);
    }

    /** A printed book the writer told us about, once an editor has looked (D337). No offers, no ratings. */
    public static function book(\App\Models\AuthorBook $b, Author $a): array
    {
        $isbn = $b->isbn && strlen($b->isbn) === 13 ? $b->isbn : null;

        return array_filter([
            '@type' => 'Book',
            'name' => $b->title,
            'author' => ['@id' => $a->url().'#person'],
            'isbn' => $isbn,
            'datePublished' => $b->year ? (string) $b->year : null,
            'publisher' => $b->publisher ? ['@type' => 'Organization', 'name' => $b->publisher] : null,
            'inLanguage' => 'bn',
            'image' => $b->cover_path ? url($b->cover_path) : null,
        ]);
    }

    /** $gated (D436): the page holds a part only signed-in readers get, inside .gated (Google's "paywalled content" markup). */
    public static function post(Post $p, bool $gated = false): array
    {
        $isPoem = $p->isPoem();

        return array_filter(($gated ? [
            'isAccessibleForFree' => false,
            'hasPart' => ['@type' => 'WebPageElement', 'isAccessibleForFree' => false, 'cssSelector' => '.'.\App\Support\SerialGate::CSS],
        ] : []) + [
            '@type' => $isPoem ? 'CreativeWork' : 'Article',
            '@id' => $p->url().'#work',
            'headline' => mb_substr($p->title, 0, 110),
            'name' => $p->title,
            'description' => $p->isEpisode() ? $p->metaDescription() : null,   // D436
            'genre' => $isPoem ? 'Poetry' : ($p->isEpisode() && filled($p->serial->genre) ? $p->serial->genre : ($p->section?->name_en ?? null)),
            'inLanguage' => $p->language,
            'url' => $p->url(),
            'mainEntityOfPage' => $p->url(),
            'datePublished' => $p->published_at?->toAtomString(),
            'dateModified' => $p->contentDate()?->toAtomString(),
            'author' => $p->authors->map(fn (Author $a) => self::person($a))->values()->all(),
            'publisher' => ['@type' => 'Organization', '@id' => Url::to('/').'#org', 'name' => 'হাতপাখা', 'logo' => ['@type' => 'ImageObject', 'url' => asset('images/logo.png')]],   // D347: whole, not only a pointer to the home page
            'isPartOf' => $p->serial && $p->serial_id
                // D348: an episode is part of its serial (and of the magazine), numbered
                ? array_values(array_filter([['@type' => 'CreativeWorkSeries', '@id' => $p->serial->url().'#series', 'name' => $p->serial->title, 'url' => $p->serial->url()], $p->issue ? self::issue($p->issue) : ['@id' => Url::to('/').'#periodical']]))
                : ($p->issue ? self::issue($p->issue) : ['@id' => Url::to('/').'#periodical']),
            'position' => $p->serial_id && $p->episode_no ? (int) $p->episode_no : null,
            'image' => $p->hasLargeImage() ? asset($p->featured_image_path) : \App\Support\ShareImage::forPost($p),   // D482: without a large cover, the section's share card (the page's og:image)
            'wordCount' => count(preg_split('/\s+/u', trim(strip_tags($p->body_html)), -1, PREG_SPLIT_NO_EMPTY)),
        ], fn ($v) => $v !== null && $v !== []);
    }

    /**
     * D436: a serial's page: the series with its episodes in order (name, address, number, day out), its genre, picture,
     * writer (the magazine for the desk's own serials) and publisher. @param \Illuminate\Support\Collection<int, Post> $episodes
     */
    public static function series(\App\Models\Serial $s, \Illuminate\Support\Collection $episodes): array
    {
        $writers = $episodes->first()?->authors->reject(fn (Author $a) => $a->is_desk)->map(fn (Author $a) => self::person($a))->values()->all();
        $pic = $s->picture();

        return array_filter([
            '@type' => 'CreativeWorkSeries',
            '@id' => $s->url().'#series',
            'name' => $s->title,
            'description' => filled($s->logline) ? (string) $s->logline : null,
            'genre' => filled($s->genre) ? (string) $s->genre : null,
            'inLanguage' => 'bn',
            'url' => $s->url(),
            'mainEntityOfPage' => $s->url(),
            'image' => $pic ? asset($pic['path']) : null,
            'startDate' => $episodes->first()?->published_at?->toDateString(),
            'endDate' => $s->status === 'finished' ? $episodes->last()?->published_at?->toDateString() : null,
            'dateModified' => $episodes->max('published_at')?->toAtomString(),
            'author' => $writers ?: self::org(),
            'publisher' => self::org(),
            'isPartOf' => ['@id' => Url::to('/').'#periodical'],
            'hasPart' => $episodes->values()->map(fn (Post $p) => array_filter([
                '@type' => $p->isPoem() ? 'CreativeWork' : 'Article', '@id' => $p->url().'#work', 'name' => $p->title, 'headline' => mb_substr($p->title, 0, 110),
                'url' => $p->url(), 'position' => (int) $p->episode_no, 'datePublished' => $p->published_at?->toAtomString(),
            ]))->all(),
        ], fn ($v) => $v !== null && $v !== []);
    }

    /** D436: /dharabahik/: the serials readers can open, as an ordered list. @param \Illuminate\Support\Collection<int, \App\Models\Serial> $serials */
    public static function serialList(\Illuminate\Support\Collection $serials): array
    {
        return ['@type' => 'ItemList', '@id' => Url::to('/dharabahik').'#list', 'name' => 'ধারাবাহিক গল্প', 'numberOfItems' => $serials->count(),
            'itemListElement' => $serials->values()->map(fn ($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $s->url(), 'name' => $s->title])->all()];
    }

    public static function issue(Issue $i): array
    {
        return array_filter([
            '@type' => 'PublicationIssue',
            '@id' => $i->url().'#issue',
            'name' => $i->title,
            'url' => $i->url(),
            'datePublished' => $i->published_at?->toDateString() ?? (preg_match('/^(\d{4})-(\d{2})$/', (string) $i->slug, $m) ? $m[1].'-'.$m[2].'-01' : null),
            'isPartOf' => ['@type' => 'Periodical', '@id' => Url::to('/').'#periodical', 'name' => 'হাতপাখা', 'issn' => '2321-3035'],
        ]);
    }

    /** D97: a themed collection page: the pieces as an ordered list. */
    public static function collection(\App\Models\Collection $c, \Illuminate\Support\Collection $posts): array
    {
        return array_filter([
            '@type' => 'CollectionPage',
            '@id' => $c->url().'#collection',
            'name' => $c->title,
            'description' => $c->intro,
            'url' => $c->url(),
            'isPartOf' => ['@id' => Url::to('/').'#website'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $posts->count(),
                'itemListElement' => $posts->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $p->url(), 'name' => $p->title])->all(),
            ],
        ]);
    }

    /** D301: a "জেনে রাখুন" page: an Article by the house; a list page also as a DefinedTermSet of its entries. */
    public static function janunPage(\App\Models\JanunPage $p): array
    {
        $nodes = [[
            '@type' => 'Article', '@id' => $p->url().'#article', 'headline' => $p->title, 'description' => (string) $p->seo_description,
            'inLanguage' => 'bn', 'url' => $p->url(), 'mainEntityOfPage' => $p->url(),
            'datePublished' => $p->publish_at?->toIso8601String(), 'dateModified' => $p->modifiedAt()?->toIso8601String(),
            'author' => self::org(), 'publisher' => self::org(),
            'image' => asset('images/og/card-janun.jpg'),   // D482: the page's own share picture
        ]];
        if ($p->kind === 'poem' && filled($p->body['poet'] ?? '')) {   // D302: the poem itself, by its poet; our page carries the translation
            $nodes[0]['about'] = ['@type' => 'CreativeWork', 'name' => trim(explode(':', $p->title)[0]), 'inLanguage' => 'bn', 'author' => ['@type' => 'Person', 'name' => (string) $p->body['poet']],
                'workTranslation' => ['@type' => 'CreativeWork', 'inLanguage' => 'en', 'translator' => ['@id' => Url::to('/').'#org'], 'url' => $p->url()]];
        }
                if ($p->kind === 'list') {
            $nodes[] = ['@type' => 'DefinedTermSet', 'name' => $p->title, 'url' => $p->url(),
                'hasDefinedTerm' => collect((array) ($p->body['entries'] ?? []))->take(200)->map(fn ($e) => ['@type' => 'DefinedTerm', 'name' => (string) $e['term'], 'description' => (string) $e['meaning']])->values()->all()];
        }

        return $nodes;
    }

    /** D308: a festival's yearly page (built from checked times): an Article by the magazine, no Event markup (a holiday is not an event to attend). */
    public static function festivalPage(string $headline, string $url, $modified, $published = null, ?string $description = null, string $lang = 'bn'): array
    {
        return array_filter(['@type' => 'Article', '@id' => $url.'#article', 'headline' => $headline, 'inLanguage' => $lang, 'url' => $url, 'mainEntityOfPage' => $url,
            'description' => $description ?: null, 'image' => asset('images/og/card-janun.jpg'),
            'datePublished' => $published ? \Carbon\Carbon::parse($published)->toIso8601String() : null,
            'dateModified' => $modified ? \Carbon\Carbon::parse($modified)->toIso8601String() : null,
            'author' => self::org(), 'publisher' => self::org()], fn ($v) => $v !== null);
    }

    /** The magazine as author or publisher, complete, so a page's markup stands on its own (the full node is only on the home page). */
    public static function org(): array
    {
        return ['@type' => 'Organization', '@id' => Url::to('/').'#org', 'name' => 'হাতপাখা', 'alternateName' => 'Hatpakha', 'url' => Url::to('/'), 'logo' => asset('images/logo.png')];
    }

    /** D316: a letter's names as a list of defined terms. */
    public static function nameList(string $name, string $url, array $names, string $lang = 'bn'): array
    {
        return ['@type' => 'DefinedTermSet', '@id' => $url.'#names', 'name' => $name, 'url' => $url, 'inLanguage' => $lang,
            'hasDefinedTerm' => array_map(fn ($n) => $lang === 'en'   // the English baby-name pages (US readers plan, item 3)
                ? ['@type' => 'DefinedTerm', 'name' => $n['roman'], 'alternateName' => $n['bn'], 'description' => $n['meaning_en']]
                : ['@type' => 'DefinedTerm', 'name' => $n['bn'], 'alternateName' => $n['roman'], 'description' => $n['meaning_bn'].' / '.$n['meaning_en']], $names)];
    }

    /** D321: বাংলা শিখি as a free course (Google's Course markup: name, description, provider, free, units as parts). */
    public static function course(array $units): array
    {
        $url = Url::to('/janun/learn-bengali');

        return ['@type' => 'Course', '@id' => $url.'#course', 'name' => 'বাংলা শিখি', 'alternateName' => 'Learn to read Bengali',
            'description' => 'অক্ষর থেকে প্রথম গল্প পর্যন্ত বাংলা পড়া শেখার বিনা পয়সার পাঠ, ছোটদের জন্য। A free course for children learning to read Bengali.',
            'url' => $url, 'inLanguage' => 'bn', 'isAccessibleForFree' => true, 'educationalLevel' => 'Beginner', 'provider' => self::org(),
            'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'USD', 'category' => 'Free'],
            'hasCourseInstance' => ['@type' => 'CourseInstance', 'courseMode' => 'Online', 'courseWorkload' => 'PT'.max(1, (int) round(\App\Support\LearnCourse::count() * 7 / 60)).'H'],
            'image' => asset('images/og/card-learn.jpg'), 'teaches' => 'Bengali script: letters, vowel signs, phola, joined letters, first reading',
            'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'student', 'suggestedMinAge' => 4],
            'hasPart' => array_map(fn ($slug) => ['@type' => 'LearningResource', 'name' => $units[$slug]['title'], 'url' => Url::to('/janun/learn-bengali/'.$slug)], array_keys($units))];
    }

    /** D317: a free lesson for learners of Bengali. */
    public static function learningResource(string $name, string $url, string $teaches, ?string $description = null, string $lang = 'bn'): array
    {
        return array_filter(['@type' => 'LearningResource', '@id' => $url.'#lesson', 'name' => $name, 'url' => $url, 'inLanguage' => $lang, 'teaches' => $teaches,
            'educationalLevel' => 'Beginner', 'learningResourceType' => 'Lesson', 'isAccessibleForFree' => true,
            'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'student'],
            'description' => $description, 'author' => self::org(), 'publisher' => self::org()], fn ($v) => $v !== null);
    }

    /**
     * D488: a free printable sheet for a child or a class (a worksheet, a coloring page, a form for teachers), for
     * search engines and AI answers. Only what the page itself says: ages and levels where its catalogue entry has
     * them (App\Support\KidsDoor), never a standards claim. $o: type, ages [from, to]|null, levels, teaches, adults,
     * image, license (the "About these printables" page).
     */
    public static function printable(string $name, string $url, ?string $description, array $o): array
    {
        $ages = $o['ages'] ?? null;

        return array_filter(['@type' => 'LearningResource', '@id' => $url.'#printable', 'name' => $name, 'url' => $url, 'inLanguage' => 'en',
            'description' => $description,
            'learningResourceType' => $o['type'] ?? 'Worksheet',
            'educationalLevel' => ($o['levels'] ?? []) ?: null,
            'typicalAgeRange' => $ages ? $ages[0].'-'.$ages[1] : null,
            'teaches' => $o['teaches'] ?? null,
            'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => ($o['adults'] ?? false) ? 'teacher' : ['teacher', 'parent']],
            'isAccessibleForFree' => true,
            'isFamilyFriendly' => true,
            'license' => $o['license'] ?? null,
            'image' => $o['image'] ?? null,
            'author' => self::org(), 'publisher' => self::org()], fn ($v) => $v !== null);
    }

    /** D393: the poem or short story a classics study page is about (public domain in the USA, published before 1931). */
    public static function literaryWork(string $title, string $author, int $year, string $kind): array
    {
        return ['@type' => 'CreativeWork', 'name' => $title, 'genre' => $kind === 'poem' ? 'Poem' : 'Short story', 'inLanguage' => 'en',
            'datePublished' => (string) $year, 'author' => ['@type' => 'Person', 'name' => $author]];
    }

    /** Tagore's English Gitanjali (1912): the book, or one poem of it ($n), as the thing a study page is about. */
    public static function gitanjali(?int $n = null, ?string $firstLine = null): array
    {
        $book = ['@type' => 'Book', 'name' => 'Gitanjali (Song Offerings)', 'inLanguage' => 'en', 'datePublished' => '1912',
            'author' => ['@type' => 'Person', 'name' => 'Rabindranath Tagore', 'sameAs' => 'https://en.wikipedia.org/wiki/Rabindranath_Tagore'],
            'publisher' => ['@type' => 'Organization', 'name' => 'The India Society, London'], 'url' => \App\Support\Gitanjali::url()];

        return $n === null ? $book : ['@type' => 'CreativeWork', 'genre' => 'Poem', 'name' => 'Gitanjali '.$n.': '.$firstLine, 'position' => $n,
            'inLanguage' => 'en', 'author' => $book['author'], 'isPartOf' => $book];
    }

    /** D376: a free tool that runs in the browser. */
    public static function webApp(string $name, string $url, string $description, string $alternate = '', string $lang = 'bn', string $category = 'UtilitiesApplication', ?string $currency = null): array
    {
        return array_filter(['@type' => 'WebApplication', '@id' => $url.'#app', 'name' => $name, 'alternateName' => $alternate ?: null, 'url' => $url,
            'description' => $description, 'applicationCategory' => $category,   // 'GameApplication' for the daily game /first-lines/
            'operatingSystem' => 'Any', 'browserRequirements' => 'Requires JavaScript',
            'inLanguage' => $lang, 'isAccessibleForFree' => true, 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => $currency ?? ($lang === 'en' ? 'USD' : 'BDT')],   // D379: most tool users are in Bangladesh; D393: the English ones are for the USA
            'publisher' => self::org()], fn ($v) => $v !== null);
    }

    /**
     * D435: a genre page (/bhuter-golpo/…): the page with its serials as an ordered list. Only what the page shows.
     *
     * @param  array  $g  one entry of App\Support\Genres (with slug and url)
     * @param  \Illuminate\Support\Collection<int, \App\Models\Serial>  $serials
     */
    public static function genre(array $g, \Illuminate\Support\Collection $serials, ?string $modified = null): array
    {
        return array_filter([
            '@type' => 'CollectionPage',
            '@id' => $g['url'].'#collection',
            'name' => $g['h1'],
            'description' => $g['description'],
            'url' => $g['url'],
            'inLanguage' => 'bn',
            'keywords' => implode(', ', $g['phrases']),
            'isAccessibleForFree' => true,
            'dateModified' => $modified,
            'isPartOf' => ['@id' => Url::to('/').'#website'],
            'publisher' => self::org(),
            'mainEntity' => $serials->isEmpty() ? null : [
                '@type' => 'ItemList',
                'name' => $g['name'].': ধারাবাহিক',
                'numberOfItems' => $serials->count(),
                'itemListElement' => $serials->values()->map(fn ($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $s->url(), 'name' => $s->title])->all(),
            ],
        ]);
    }

    /**
     * D453: a talk in the open room (হাতপাখা আড্ডা): the first post, and each shown reply as a comment. Only screened,
     * shown posts are passed in. A post by the desk is written by the magazine. @param array<int, array{name: string, url: ?string}> $people
     */
    public static function discussion(\App\Models\AddaPost $thread, \Illuminate\Support\Collection $replies, array $people): array
    {
        $who = fn (\App\Models\AddaPost $p) => $p->user_id
            ? array_filter(['@type' => 'Person', 'name' => $people[$p->user_id]['name'] ?? 'পাঠক', 'url' => $people[$p->user_id]['url'] ?? null])
            : ['@type' => 'Organization', '@id' => Url::to('/').'#org', 'name' => 'হাতপাখা'];

        return array_filter([
            '@type' => 'DiscussionForumPosting',
            '@id' => $thread->url().'#talk',
            'headline' => mb_substr(trim((string) preg_replace('/\s+/u', ' ', $thread->body)), 0, 110),
            'text' => $thread->body,
            'url' => $thread->url(),
            'mainEntityOfPage' => $thread->url(),
            'inLanguage' => 'bn',
            'datePublished' => $thread->created_at?->toAtomString(),
            'author' => $who($thread),
            'isPartOf' => ['@type' => 'WebPage', 'url' => Url::to('/adda'), 'name' => 'হাতপাখা আড্ডা'],
            'interactionStatistic' => array_values(array_filter([
                ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/CommentAction', 'userInteractionCount' => $replies->count()],
                $thread->likes ? ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/LikeAction', 'userInteractionCount' => (int) $thread->likes] : null,
            ])),
            'comment' => $replies->map(fn (\App\Models\AddaPost $r) => ['@type' => 'Comment', 'text' => $r->body, 'url' => $r->url(),
                'datePublished' => $r->created_at?->toAtomString(), 'author' => $who($r)])->values()->all(),
        ], fn ($v) => $v !== null && $v !== []);
    }

    /** An illustrated coloring page (App\Support\ColoringPages): the picture itself, with only what is stored about it. */
    public static function coloringPicture(\App\Models\ColoringPage $p): array
    {
        return array_filter([
            '@type' => 'ImageObject',
            '@id' => $p->url().'#picture',
            'name' => $p->title,
            'caption' => $p->alt(),
            'description' => ucfirst(rtrim($p->subject, '. ')).'. A black-and-white outline drawing to print and color.',
            'contentUrl' => $p->png(),
            'thumbnailUrl' => $p->shareImage('pin') ?? $p->webp(400),
            'url' => $p->url(),
            'width' => $p->width,
            'height' => $p->height,
            'encodingFormat' => $p->isArt() ? 'image/svg+xml' : 'image/png',
            'inLanguage' => 'en',
            'isAccessibleForFree' => true,
            'isFamilyFriendly' => true,
            'datePublished' => $p->approved_at?->toAtomString(),
            'creditText' => 'Hatpakha',
            'creator' => self::org(),
            'copyrightNotice' => 'Hatpakha. Free to print for home and classroom use.',
            // D514: the page that says how the pictures may be used (Search Console asked for both fields).
            'license' => Url::to(\App\Support\KidsDoor::TERMS),
            'acquireLicensePage' => Url::to(\App\Support\KidsDoor::TERMS),
        ], fn ($v) => $v !== null);
    }

    /**
     * A page of coloring pictures (the hub or a category): the page and the pictures or categories it shows, in order.
     *
     * @param  list<array{name:string,url:string,image?:?string}>  $items
     */
    public static function coloringCollection(string $name, string $url, string $description, array $items, ?string $modified = null): array
    {
        return array_filter([
            '@type' => 'CollectionPage',
            '@id' => $url.'#collection',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'inLanguage' => 'en',
            'isAccessibleForFree' => true,
            'dateModified' => $modified,
            'isPartOf' => ['@id' => Url::to('/').'#website'],
            'publisher' => self::org(),
            'mainEntity' => $items === [] ? null : [
                '@type' => 'ItemList',
                'numberOfItems' => count($items),
                'itemListElement' => array_map(fn ($it, $i) => array_filter(['@type' => 'ListItem', 'position' => $i + 1, 'url' => $it['url'], 'name' => $it['name'], 'image' => $it['image'] ?? null]), $items, array_keys($items)),
            ],
        ], fn ($v) => $v !== null);
    }

    /**
     * The children's section (App\Support\KidsHub): a catalogue page (the landing page /kids/ or a hub) and the pages
     * it lists, in the order shown. A page with nothing to list has no ItemList.
     *
     * @param  list<array{name:string,url:string}>  $items
     */
    public static function listPage(string $name, string $url, string $description, array $items, string $lang = 'en'): array
    {
        return array_filter([
            '@type' => 'CollectionPage',
            '@id' => $url.'#collection',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'inLanguage' => $lang,
            'isAccessibleForFree' => true,
            'isPartOf' => ['@id' => Url::to('/').'#website'],
            'publisher' => self::org(),
            'mainEntity' => $items === [] ? null : [
                '@type' => 'ItemList',
                'numberOfItems' => count($items),
                'itemListElement' => array_map(fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $it['url'], 'name' => $it['name']], array_values($items), array_keys(array_values($items))),
            ],
        ], fn ($v) => $v !== null);
    }

    /**
     * D482: the pages a page lists, in the order shown, for a page that already says what it is (a tool, a lesson).
     * Null when there is nothing to list. @param list<array{name:string,url:string}> $items
     */
    public static function itemList(array $items, ?string $name = null): ?array
    {
        $items = array_values(array_filter($items, fn ($it) => filled($it['name'] ?? null) && filled($it['url'] ?? null)));

        return $items === [] ? null : array_filter(['@type' => 'ItemList', 'name' => $name, 'numberOfItems' => count($items),
            'itemListElement' => array_map(fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $it['url'], 'name' => $it['name']], $items, array_keys($items))], fn ($v) => $v !== null);
    }

    /**
     * D482: a daily game of the magazine (/khela/…): a free game played in the browser, as /first-lines/ has.
     * India's readers first, so the free offer is named in rupees.
     */
    public static function game(string $name, string $url, string $description): array
    {
        return self::webApp($name, $url, $description, '', 'bn', 'GameApplication', 'INR');
    }

    /**
     * D494: a game of the খেলাঘর (/khela/{slug}/): the same free browser game as game(), also named a VideoGame so a
     * search engine reads it as a game (Google shows no rich result for VideoGame alone; it must be co-typed), in the
     * page's own language, with its name in the other language.
     */
    public static function arcadeGame(string $name, string $url, string $description, string $lang = 'bn', string $alternate = ''): array
    {
        $app = self::webApp($name, $url, $description, $alternate === $name ? '' : $alternate, $lang, 'GameApplication', $lang === 'en' ? 'USD' : 'INR');
        $app['@type'] = ['WebApplication', 'VideoGame'];

        return $app + ['gamePlatform' => 'Web browser', 'playMode' => 'SinglePlayer'];
    }

    /** D376: the questions shown on a tool page, word for word. @param list<array{0:string,1:string}> $qa */
    public static function faq(array $qa): array
    {
        return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($x) => ['@type' => 'Question', 'name' => $x[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x[1]]], $qa)];
    }

    /** @param array<int,array{0:string,1:string}> $crumbs [name, url] */
    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
            ])->all(),
        ];
    }

    /** @param array<int,array> $nodes */
    public static function graph(array $nodes): string
    {
        return json_encode(['@context' => 'https://schema.org', '@graph' => array_values($nodes)],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
