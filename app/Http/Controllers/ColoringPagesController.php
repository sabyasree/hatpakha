<?php

namespace App\Http\Controllers;

use App\Models\ColoringPage;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\ColoringPages;
use App\Support\KidsHub;
use App\Support\Printables;
use App\Support\Url;
use Illuminate\Http\Request;

/**
 * Illustrated coloring pages in English (App\Support\ColoringPages): the hub, a category, a picture. Only published
 * pictures are ever read here (our own line art, or a picture a person approved in /desk). A thin category (fewer than
 * ColoringPages::MIN pictures) and its pictures answer but say noindex; a category with none is a 404; the hub without
 * any listed category shows the site's code-drawn coloring sheets instead of an empty grid, and says noindex until
 * there are pictures to show.
 */
class ColoringPagesController extends Controller
{
    /** The hub's questions; the same words feed its FAQPage data. */
    public const FAQ = [
        ['Are these coloring pages free?', 'Yes. Every picture is free to print or download, as many copies as you need, for home, a classroom, a day care, a library or a party. We ask for your e-mail address the first time you print or download. There is no watermark across the picture; a small hatpakha.com line sits at the foot of the sheet. To get a whole theme at once, the link to its full pack is sent to your e-mail.'],
        ['How do I print a coloring page?', 'Open the picture and press Print. Only the picture is sent to the printer, without the menu or the rest of the page, sized to fill a US Letter or an A4 sheet. In the print window choose "Fit to page" if your printer cuts the edges, and black and white to save colored ink.'],
        ['Can I save a picture as a PDF or an image?', 'Download gives you the picture as a PNG image, made in your browser and large enough for a full page. For a PDF, press Print and choose "Save as PDF" as the printer.'],
        ['Which pictures suit which age?', 'Each picture is marked with an age band. The sheets for ages 2 to 4 have very thick outlines and a few big shapes; those for ages 8 to 10 have finer lines and smaller spaces, and a set for ages 10 and up is made for teenagers and adults. The band is a guide for choosing, not a rule.'],
        ['May I use the pictures in my classroom or hand them out?', 'Yes: print and photocopy them for your own children, pupils or group. Please do not sell the pictures or post the image files on another website; a link to the page is welcome.'],
        ['Who draws the pictures?', 'They are original line art drawn by Hatpakha, one picture to a page, each one looked at before it appears here. There are no cartoon, film, game or toy characters among them, so every picture is free to print.'],
    ];

    /** The hub's guide for parents and teachers: [heading, text]. */
    public const GUIDE = [
        ['Paper and printing', 'Plain copy paper is right for crayons and colored pencils. Markers and paint soak through it: use heavier paper, or put a spare sheet underneath. Print in black and white; the pictures have no gray in them, so the cheapest setting loses nothing.'],
        ['Choosing a picture', 'A child who is just starting does better with one big shape than with a busy scene, so begin with the youngest age band whatever the child\'s age, and move up when a sheet is finished quickly. Let the child choose between two or three pictures rather than from the whole page.'],
        ['More than coloring', 'A finished sheet can be cut out and glued to card for a puppet or a mobile, folded into a greeting card, or kept in a folder as the child\'s own book. Writing the name of the thing under the picture turns it into a first word card.'],
    ];

    public function hub()
    {
        ColoringPages::ensureSynced();
        $url = ColoringPages::url();
        $listed = ColoringPages::listed();
        $covers = ColoringPages::covers(array_keys($listed));
        $cats = ColoringPages::categories();
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Coloring pages', $url]];
        $items = array_map(fn ($s) => ['name' => $cats[$s]['title'], 'url' => ColoringPages::url($s), 'image' => $covers[$s]?->webp(400)], array_keys($listed));
        $seo = new Seo(title: 'Free Printable Coloring Pages for Kids', usa: true, noindex: $listed === [],
            description: 'Free printable coloring pages for kids: animals, dinosaurs, unicorns, vehicles and holiday coloring sheets. Black-and-white outlines to print or download.',
            canonical: $url, image: $covers->first()?->shareImage() ?? asset('images/og/card-english.jpg'),   // an SVG is no share picture: the made JPEG, or the English card
            jsonLd: [JsonLd::breadcrumbs($crumbs),
                JsonLd::coloringCollection('Free Printable Coloring Pages for Kids', $url, 'Black-and-white coloring sheets to print, by theme and holiday.', $items),
                JsonLd::faq(self::FAQ)]);
        $this->english();
        \App\Support\KidsDoor::mark($seo);   // D488: the trust line
        // D484: what the hub's find box and age chips read, per listed set: the pictures' names, their age bands and the day the last one was approved
        $facts = [];
        foreach (\App\Models\ColoringPage::query()->approved()->whereIn('category', array_keys($listed))->get(['category', 'title', 'age_band', 'approved_at']) as $row) {
            $f = &$facts[$row->category];
            $f ??= ['names' => [], 'bands' => [], 'last' => null];
            $f['names'][] = mb_strtolower((string) $row->title);
            if ($row->age_band) {
                $f['bands'][$row->age_band] = true;
            }
            $f['last'] = max($f['last'], $row->approved_at?->toDateString());
            unset($f);
        }

        return view('coloring.hub', ['seo' => $seo, 'crumbs' => $crumbs, 'cats' => $cats, 'listed' => $listed, 'covers' => $covers, 'facts' => $facts,
            'groups' => ColoringPages::groups(), 'seasonal' => ColoringPages::seasonal(), 'total' => array_sum($listed)]);
    }

    public function category(Request $request, string $category)
    {
        $cats = ColoringPages::categories();
        abort_unless(isset($cats[$category]), 404);
        ColoringPages::ensureSynced();
        $c = $cats[$category];
        $raw = $request->query('page');
        abort_if($raw !== null && (! is_string($raw) || ! preg_match('/^[1-9]\d{0,3}$/', $raw)), 404);
        if ($raw === '1') {
            return redirect(ColoringPages::url($category), 301);   // one address for the first page
        }
        $page = (int) ($raw ?? 1);
        $all = ColoringPages::ordered($category);                  // numbers as numbers: 1, 2, … 10
        $total = $all->count();
        abort_if($total === 0, 404);                                 // nothing approved: there is no page
        $pages = (int) ceil($total / ColoringPages::PER_PAGE);
        abort_if($page > $pages, 404);
        $pics = $all->forPage($page, ColoringPages::PER_PAGE)->values();

        $listed = ColoringPages::listed();
        $url = ColoringPages::url($category, null, $page);
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Coloring pages', ColoringPages::url()], [$c['name'], ColoringPages::url($category)]];
        $title = $c['title'].': Free Printable'.($page > 1 ? ' (Page '.$page.')' : '');
        $seo = new Seo(title: $title, usa: true,
            description: ColoringPages::describe(['Free printable '.$c['title'].'. '.$c['lead'], 'Print or download.']),
            canonical: $url, image: $pics->first()->shareImage() ?? asset('images/og/card-english.jpg'),
            // docs/SEO.md §3: a thin category is not indexed; page 2 onward is noindex, follow with its own canonical
            noindex: ! isset($listed[$category]) || $page > 1,
            jsonLd: [JsonLd::breadcrumbs($crumbs),
                JsonLd::coloringCollection($c['title'], $url, $c['lead'], $pics->map(fn ($p) => ['name' => $p->title, 'url' => $p->url(), 'image' => $p->webp(400)])->all(), $pics->max('approved_at')?->toAtomString())]);
        $this->english();
        \App\Support\KidsDoor::mark($seo);   // D488: the trust line
        $others = array_values(array_filter(array_keys($listed), fn ($s) => $s !== $category && $cats[$s]['group'] === $c['group']));

        return view('coloring.category', ['seo' => $seo, 'crumbs' => $crumbs, 'c' => $c, 'category' => $category, 'pics' => $pics, 'total' => $total,
            'page' => $page, 'pages' => $pages, 'cats' => $cats, 'others' => $others ?: array_values(array_diff(array_keys($listed), [$category]))]);
    }

    public function show(string $category, string $slug)
    {
        $cats = ColoringPages::categories();
        abort_unless(isset($cats[$category]), 404);
        ColoringPages::ensureSynced();
        $p = ColoringPage::approved()->inCategory($category)->where('slug', $slug)->first();
        abort_unless($p, 404);   // planned, drawn-but-unapproved and rejected pictures do not exist for readers
        $c = $cats[$category];
        $crumbs = [\App\Support\KidsDoor::root(), ['Free Printables', Printables::url()], ['Kids', KidsHub::url()], ['Coloring pages', ColoringPages::url()], [$c['name'], ColoringPages::url($category)], [$p->name(), $p->url()]];
        $seo = new Seo(title: $p->title.': Free Printable', usa: true,
            description: ColoringPages::describe(['Free printable '.$p->name().' coloring page: '.rtrim($p->subject, '. ').'.', 'Black-and-white outline, '.strtolower($p->ageLabel()).'.', 'Print or download.']),
            canonical: $p->url(), image: $p->shareImage() ?? asset('images/og/card-english.jpg'), imageAlt: $p->shareImage() ? $p->alt() : null,
            noindex: ! ColoringPages::isListed($category),
            jsonLd: [JsonLd::breadcrumbs($crumbs), JsonLd::coloringPicture($p)]);
        $this->english();
        // D488: trust line, facts (the stored age band; one page) and LearningResource
        \App\Support\KidsDoor::mark($seo, 'sheet', null, ['type' => 'Coloring page', 'name' => $p->title, 'pages' => 1, 'skills' => [], 'image' => $p->shareImage('pin') ?? $p->png()]
            + (preg_match('/^(\d+)-(\d+)$/', (string) $p->age_band, $ab) ? ['from' => (int) $ab[1], 'to' => (int) $ab[2]] : []));
        // the same category's other pictures, starting after this one (so every picture is somebody's neighbor), and the
        // one before and after it in the set's order, for the Previous and Next links under the buttons
        $all = ColoringPages::ordered($category);
        $at = (int) $all->search(fn ($o) => $o->id === $p->id);
        $related = $all->slice($at + 1)->concat($all->slice(0, $at))->take(8)->values();
        $previous = $at > 0 ? $all[$at - 1] : null;
        $next = $all[$at + 1] ?? null;

        return view('coloring.show', ['seo' => $seo, 'crumbs' => $crumbs, 'p' => $p, 'c' => $c, 'category' => $category, 'related' => $related, 'previous' => $previous, 'next' => $next,
            'about' => ColoringPages::about($p), 'listed' => ColoringPages::isListed($category), 'total' => $all->count()]);
    }

    /** These pages are in English, for parents and teachers: English labels, the English footer, ads allowed. */
    private function english(): void
    {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
    }
}
