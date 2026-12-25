<?php

namespace App\Support;

use App\Http\Controllers\JanunController;
use App\Models\Post;
use App\Models\ReaderPrompt;
use App\Models\Section;

/**
 * D487: the small boxes that lead from one door into the others (partials/cross-links): under a Bengali piece
 * ("হাতপাখায় আরও", "আপনিও লিখুন"), on a Bengali tool ("সঙ্গে দেখুন"), on a game ("এবার") and on the English printable,
 * coloring and children's pages ("More for you on Hatpakha", "Also on Hatpakha"). Rules: only pages that exist today (each link is checked here, and a
 * box with fewer than two links is not shown), three or four links, nothing the page already links in its own text,
 * and the door's name beside each link, taken from App\Support\Doors.
 *
 * A box: ['key' => …, 'title' => …, 'lang' => 'bn'|'en', 'links' => [['label' => …, 'url' => …, 'door' => …, 'lang' => null|'bn'|'en'], …]].
 */
final class CrossLinks
{
    private static function door(string $key, string $lang = 'bn'): string
    {
        return Doors::ALL[$key][$lang === 'en' ? 1 : 0];
    }

    private static function link(string $label, ?string $url, string $door, string $lang = 'bn', ?string $linkLang = null): ?array
    {
        return $url ? ['label' => $label, 'url' => $url, 'door' => self::door($door, $lang), 'lang' => $linkLang] : null;
    }

    private static function box(string $key, string $title, array $links, string $lang = 'bn', int $min = 2): ?array
    {
        $seen = [];
        $links = array_values(array_filter($links, function ($l) use (&$seen) {
            if (! $l || isset($seen[$l['url']])) {
                return false;
            }

            return $seen[$l['url']] = true;
        }));

        return count($links) >= $min ? ['key' => $key, 'title' => $title, 'lang' => $lang, 'links' => array_slice($links, 0, 4)] : null;
    }

    /** Today's piece, as the reading link of a tool or a game page (the same piece /aaj/ and the home page show). */
    private static function readLink(?int $notPostId = null): ?array
    {
        $piece = rescue(fn () => Morning::piece(), null, false);
        if ($piece && $piece->id !== $notPostId && ($piece->language ?? 'bn') === 'bn') {
            return self::link('আজকের লেখা: '.\Illuminate\Support\Str::limit($piece->title, 48), $piece->url(), 'read');
        }

        return self::link('নতুন লেখা: গল্প, কবিতা, ধারাবাহিক', Url::to('/notun-lekha'), 'read');
    }

    /** The children's link of a Bengali page: the children's section when it has pieces, else the coloring pages. */
    private static function kidsLink(): ?array
    {
        $kids = rescue(fn () => cache()->remember('xl:kids-section', 600, fn () => (bool) Section::where('slug', Section::KIDS)->where('is_active', true)
            ->whereHas('posts', fn ($q) => $q->where('status', 'published'))->exists()), false, false);
        if ($kids) {
            return self::link('ছোটদের হাতপাখা: ছড়া ও গল্প', Url::to('/category/'.Section::KIDS), 'kids');
        }
        if (rescue(fn () => ColoringPages::listed() !== [], false, false)) {
            return self::link('রং করার পাতা (ইংরেজিতে)', ColoringPages::url(), 'kids');
        }

        return null;
    }

    private static function calendarLink(): array
    {
        return self::link('আজ বাংলা কত তারিখ, কী তিথি', BanglaDate::url(), 'learn');
    }

    /**
     * Under a Bengali piece (not a children's piece: D101 keeps those short). $hasRiddle: the page already shows
     * today's riddle card (partials/piece-riddle), so the games are not linked a second time.
     *
     * @return list<array>
     */
    public static function forPiece(Post $post, bool $hasRiddle = false): array
    {
        if (($post->language ?? 'bn') !== 'bn' || $post->isKids() || ! $post->isLive()) {
            return [];
        }
        $festival = Occasions::festivalIn((string) $post->title);
        $more = [];
        if ($festival) {
            $more[] = self::link($festival['name'].' '.Bn::num((string) $festival['year']).': তিথি ও সময়', $festival['bn'], 'learn');
            $more[] = isset(Tools::LIST['bangla-invitation-card']) ? self::link('নিমন্ত্রণপত্র বানান', Tools::url('bangla-invitation-card'), 'make') : null;
        }
        if (! $hasRiddle) {
            $more[] = self::link('আজকের খেলা: '.implode(', ', HomeToday::games(null)['names']), Url::to('/khela/aaj'), 'play');
        }
        if (! $festival) {
            $more[] = self::calendarLink();
        }
        $more[] = self::kidsLink();
        $more[] = isset(Tools::LIST['bangla-typing']) ? self::link('ইংরেজি অক্ষরে বাংলা লিখুন', Tools::url('bangla-typing'), 'make') : null;

        $write = [];
        $open = rescue(fn () => ReaderPrompt::current(), null, false);
        if ($open && $open->isOpen()) {
            $write[] = ['label' => 'এ সপ্তাহের প্রশ্ন: “'.$open->title.'”', 'url' => Url::to('/kolom').'#form', 'door' => 'পাঠকের কলম', 'lang' => null];
        }
        $write[] = self::link('লেখা পাঠানোর নিয়ম', Doors::list()[1]['url'], 'write');

        return array_values(array_filter([
            self::box('more', 'হাতপাখায় আরও', array_slice(array_values(array_filter($more)), 0, 3)),
            self::box('write', 'আপনিও লিখুন', $write, 'bn', 1),
        ]));
    }

    /** On a Bengali tool: one link each into reading, learning and the children's pages. @return list<array> */
    public static function forTool(string $slug): array
    {
        $learn = match (true) {
            in_array($slug, ['bangla-calendar-pdf', 'bangla-date-converter', 'bangla-age-calculator'], true) => self::calendarLink(),
            $slug === 'bangla-invitation-card' && rescue(fn () => FestivalPlan::pageLive(), false, false) => self::link('পুজোর তিথি ও সময়, আপনার দেশের ঘড়িতে', Url::to('/janun/puja/pujor-somoy'), 'learn'),
            default => self::link('বাংলা শিখি: অক্ষর থেকে প্রথম গল্প', LearnCourse::url(), 'learn'),
        };

        return array_values(array_filter([self::box('with', 'সঙ্গে দেখুন', [self::readLink(), $learn, self::kidsLink()])]));
    }

    /** After a game: one link each into reading, learning and the children's pages. @return list<array> */
    public static function forGame(): array
    {
        return array_values(array_filter([self::box('next', 'এবার', [
            self::readLink(),
            self::link('বাংলা শিখি: অক্ষর থেকে প্রথম গল্প', LearnCourse::url(), 'learn'),
            self::kidsLink(),
        ])]));
    }

    /**
     * The Bengali page that is the twin of an English printable, where one exists. D490: the link's words are English
     * and its tag says the page is in Bengali, so a reader of the English page knows what it opens before the tap.
     */
    private static function bengaliTwin(string $kind, ?string $slug): ?array
    {
        $slug = (string) $slug;
        $twin = match (true) {
            $kind === 'printable' && (str_starts_with($slug, 'printable-calendar') || str_contains($slug, '-calendar') || str_starts_with($slug, 'federal-holidays'))
                => isset(Tools::LIST['bangla-calendar-pdf']) ? ['Bengali calendar to print', Tools::url('bangla-calendar-pdf')] : null,
            $kind === 'printable' && $slug === 'name-tracing-worksheet'
                => isset(Tools::LIST['bangla-handwriting-sheet']) ? ['Bengali handwriting sheet', Tools::url('bangla-handwriting-sheet')] : null,
            default => null,
        };

        return $twin ? ['label' => $twin[0], 'url' => $twin[1], 'door' => self::IN_BENGALI, 'lang' => null, 'hreflang' => 'bn'] : null;
    }

    /** The tag beside a link that leads from an English page to a page written in Bengali. */
    public const IN_BENGALI = 'Page in Bengali';

    /**
     * On an English page: $kind is 'printable' (a maker, a calendar, a bingo page), 'coloring' (a category or a
     * picture; $slug is the category), 'pack' or 'kids'. A page of a festival's occasion (Occasions::FESTIVALS) leads
     * to the festival's date page.
     *
     * D490 (reviews): a children's page ('kids', 'coloring', 'pack') has the box only when it is about a Bengali
     * festival (Durga Puja, Diwali, Holi), under "Also on Hatpakha", with pages in English only: the festival's dates,
     * the Bengali alphabet sheets, the lessons. No book puzzle for grown-ups under a children's heading, and no row a
     * teacher cannot read. Other English pages keep "More for you on Hatpakha": learning Bengali, the daily book
     * puzzle, the English writing, and the Bengali twin, named in English and tagged "Page in Bengali".
     *
     * @return list<array>
     */
    public static function forEnglish(string $kind, ?string $slug = null): array
    {
        $occasionKind = match (true) { $kind === 'coloring' => 'coloring', $kind === 'pack' => 'pack', $kind === 'printable' && str_ends_with((string) $slug, '-bingo') => 'bingo', default => null };
        $occasion = $occasionKind && $slug ? Occasions::find($occasionKind, $slug) : null;
        $festival = $occasion !== null && isset(Occasions::FESTIVALS[$occasion]) ? Occasions::festivalPage(Occasions::FESTIVALS[$occasion]) : null;
        $links = [];
        if ($festival) {
            $links[] = self::link($festival['en_name'].' '.$festival['year'].': date and puja times', $festival['en'], 'learn', 'en');
        }
        $learn = self::link('Learn the Bengali script, in English', Url::to('/janun/learn-bengali/english'), 'learn', 'en');

        if (in_array($kind, ['kids', 'coloring', 'pack'], true)) {
            if ($occasion === null || ! isset(Occasions::FESTIVALS[$occasion])) {
                return [];
            }
            if (rescue(fn () => KidsHub::live(TracingSheets::url(TracingSheets::BENGALI_EN)), false, false)) {
                $links[] = self::link('Bengali alphabet tracing sheets', TracingSheets::url(TracingSheets::BENGALI_EN), 'kids', 'en');
            }
            $links[] = $learn;

            return array_values(array_filter([self::box('more-en', 'Also on Hatpakha', $links, 'en')]));
        }

        $links[] = $learn;
        if ($slug !== 'first-lines' && isset(Printables::LIST['first-lines'])) {
            // on a printable page the Play door goes by the name it has there (KidsDoor::doors): not children's games
            $links[] = ['label' => 'First Lines: today\'s book puzzle', 'url' => Printables::url('first-lines'), 'door' => KidsDoor::on() ? 'For grown-ups' : self::door('play', 'en'), 'lang' => null];
        }
        if (rescue(fn () => EnglishHome::any(), false, false)) {
            $links[] = self::link('Poems, stories and essays in English', EnglishHome::url(), 'read', 'en');
        }
        $twin = $festival ? ['label' => $festival['en_name'].': tithi and times', 'url' => $festival['bn'], 'door' => self::IN_BENGALI, 'lang' => null, 'hreflang' => 'bn'] : self::bengaliTwin($kind, $slug);
        if ($twin) {
            array_splice($links, 3, count($links), [$twin]);   // four links at most: the Bengali twin takes the last place
        }

        return array_values(array_filter([self::box('more-en', 'More for you on Hatpakha', $links, 'en')]));
    }
}
