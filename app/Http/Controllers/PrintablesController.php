<?php

namespace App\Http\Controllers;

use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\Classics;
use App\Support\Printables;
use App\Support\Url;
use App\Support\UsHolidays;

/**
 * D393: free printables and calculators in English, for readers in the USA. A page per tool at its own address, one
 * hub (/free-printables/), and the classics study pages. Everything a tool does happens in the reader's browser.
 */
class PrintablesController extends Controller
{
    public function hub()
    {
        $url = Printables::url();
        $seo = new Seo(title: 'Free Printables & Calculators: Calendars, GPA, Worksheets', usa: true,
            description: 'Free printable calendars with US holidays, GPA and final grade calculators, name tracing worksheets, bingo cards, word searches, a 2x2 passport photo maker and study guides. No sign-up.',
            image: asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Free Printables', $url]]),
                ['@type' => 'ItemList', 'itemListElement' => collect(Printables::LIST)->keys()->values()->map(fn ($s, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => Printables::url($s), 'name' => Printables::LIST[$s]['name']])->all()]]);
        $this->english();

        return view('printables.hub', compact('seo'));
    }

    /**
     * /printable-calendar/ opens on the year people are printing now and names that year's page (/printable-calendar-2027/)
     * as the original, so the two never compete in search; it is the address that stays the same every year.
     */
    public function calendar(?int $year = null)
    {
        $year ??= Printables::calendarYear();
        abort_unless(in_array($year, Printables::YEARS, true), 404);

        return $this->tool('printable-calendar', $year.' Printable Calendar with US Holidays (Free PDF)',
            'Free printable '.$year.' calendar with US federal holidays and observed days: the whole year on one page or a page per month. Letter or A4, Sunday or Monday start.',
            ['year' => $year, 'days' => UsHolidays::byDay($year), 'federal' => UsHolidays::federal($year)],
            address: 'printable-calendar-'.$year, crumb: (string) $year);   // /printable-calendar/ names the year page as the original
    }

    public function holidays(int $year)
    {
        abort_unless(in_array($year, Printables::YEARS, true), 404);

        return $this->tool('federal-holidays', 'Federal Holidays '.$year.': US Holiday List with Observed Dates',
            'All 11 US federal holidays in '.$year.', with dates, weekdays and the observed day off when a holiday falls on a weekend. Also Easter, Mother\'s Day and other popular days.',
            ['year' => $year, 'federal' => UsHolidays::federal($year), 'next' => UsHolidays::federal($year + 1), 'other' => UsHolidays::other($year)],
            address: 'federal-holidays-'.$year, crumb: (string) $year);
    }

    /** /federal-holidays/ itself: the year people are looking at now. */
    public function holidaysNow()
    {
        return redirect(Printables::url('federal-holidays-'.Printables::calendarYear()), 302);
    }

    public function highSchoolGpa()
    {
        return $this->tool('high-school-gpa-calculator', 'High School GPA Calculator: Weighted & Unweighted',
            'Free high school GPA calculator: weighted and unweighted GPA with honors, AP and IB classes, on the 4.0 or 5.0 scale, plus your cumulative GPA.');
    }

    public function collegeGpa()
    {
        return $this->tool('college-gpa-calculator', 'College GPA Calculator: Semester & Cumulative GPA',
            'Free college GPA calculator: semester and cumulative GPA from letter grades and credit hours, with plus and minus grades on the 4.0 scale.');
    }

    public function finalGrade()
    {
        return $this->tool('final-grade-calculator', 'Final Grade Calculator: What Do I Need on My Final?',
            'Find the score you need on your final exam to get the grade you want, from your current grade and how much the final counts.');
    }

    public function nameTracing()
    {
        return $this->tool('name-tracing-worksheet', 'Name Tracing Worksheet Maker: Free Printable',
            'Make a free name tracing worksheet: type a name and print dotted letters on handwriting lines, a page per child for a class. For preschool and kindergarten.');
    }

    public function passportPhoto()
    {
        return $this->tool('passport-photo-2x2', 'US Passport Photo 2x2 Maker: Free, Print on 4x6',
            'Make a 2 x 2 inch US passport photo free: crop your picture to the right size and print six on one 4 x 6 photo. Your photo stays on your device.');
    }

    public function bingo()
    {
        return $this->tool('bingo-card-generator', 'Bingo Card Generator: Free Printable Bingo Cards',
            'Make free printable bingo cards with numbers or your own words: baby shower, classroom, holiday or party bingo. Every card is different.');
    }

    public function wordSearch()
    {
        return $this->tool('word-search-maker', 'Word Search Maker: Free Printable Puzzles',
            'Make a free word search puzzle with your own words: choose the size and difficulty, then print it with its answer key.');
    }

    public function classics()
    {
        $url = Printables::url('classic-poems-and-stories');
        $pages = array_map(fn ($s) => Classics::load($s), Classics::slugs());
        $t = Printables::LIST['classic-poems-and-stories'];
        $c = Printables::content('classic-poems-and-stories');
        $seo = new Seo(title: 'Classic Poems & Short Stories: Summaries, Analysis, Quizzes', usa: true,
            description: 'Full text and study guides for poems and stories taught in American schools: Frost, Poe, Chopin, O. Henry, Jack London. Summary, meaning, questions and answers, quizzes.',
            image: asset('images/og/card-english.jpg'),
            jsonLd: array_values(array_filter([JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Free Printables', Printables::url()], [$t['short'], $url]]),
                ['@type' => 'ItemList', 'itemListElement' => array_map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => Classics::url($p['slug']), 'name' => $p['title']], $pages, array_keys($pages))],
                $c['faq'] ? JsonLd::faq($c['faq']) : null])));
        $this->english();

        return view('printables.classics-index', ['seo' => $seo, 'pages' => $pages, 'tool' => $t, 'slug' => 'classic-poems-and-stories'] + $c);
    }

    public function classic(string $slug)
    {
        $p = Classics::load($slug);
        abort_unless($p, 404);
        $url = Classics::url($slug);
        $what = $p['kind'] === 'poem' ? 'poem' : 'short story';
        $seo = new Seo(title: '"'.$p['title'].'" by '.$p['author'].': Summary, Analysis & Quiz', usa: true, type: 'article',
            description: $p['title'].' by '.$p['author'].' ('.$p['year'].'): the full '.$what.', summary, '.($p['kind'] === 'poem' ? 'line-by-line meaning' : 'key passages explained').', themes, literary devices, questions and answers, and a quiz.',
            image: asset('images/og/card-english.jpg'),
            jsonLd: [JsonLd::breadcrumbs([['Hatpakha', Url::to('/')], ['Free Printables', Printables::url()], ['Classics', Printables::url('classic-poems-and-stories')], [$p['title'], $url]]),
                JsonLd::learningResource($p['title'].' by '.$p['author'].': study guide', $url, $p['title'].' by '.$p['author'], $p['about'], 'en'),
                JsonLd::faq($p['qa'])]);
        $this->english();
        $all = Classics::slugs();
        $i = array_search($slug, $all, true);

        return view('printables.classic', ['seo' => $seo, 'p' => $p, 'blocks' => Classics::blocks($p['text']),
            'prev' => $i > 0 ? Classics::load($all[$i - 1]) : null, 'next' => isset($all[$i + 1]) ? Classics::load($all[$i + 1]) : null]);
    }

    /** The site's own labels (header, menus) in English on these pages, from lang/en.json (D45), an English footer, and ads. */
    private function english(): void
    {
        app()->setLocale('en');
        request()->attributes->set('hp.usa-footer', true);
        Ads::allow();
    }

    /**
     * A tool page: the view printables/{slug}.blade.php with its steps, questions and the page's structured data.
     * $address is the page's own address when it differs from the tool's (a year page); $crumb its last breadcrumb.
     */
    private function tool(string $slug, string $title, string $description, array $data = [], ?string $address = null, ?string $crumb = null)
    {
        $t = Printables::LIST[$slug];
        $url = Printables::url($address ?? $slug);
        $c = Printables::content($slug);
        $card = 'images/og/printable-'.$slug.'.jpg';   // the tool's own share picture, when one is drawn
        $crumbs = [['Hatpakha', Url::to('/')], ['Free Printables', Printables::url()], [$t['short'], Printables::url($slug)]];
        if ($crumb !== null) {
            $crumbs[] = [$crumb, $url];
        }
        $seo = new Seo(title: $title, description: $description, canonical: $url, usa: true,
            image: asset(is_file(public_path($card)) ? $card : 'images/og/card-english.jpg'),
            jsonLd: array_values(array_filter([
                JsonLd::breadcrumbs($crumbs),
                JsonLd::webApp($t['name'], $url, $t['what'], '', 'en'),
                $c['faq'] ? JsonLd::faq($c['faq']) : null,
            ])));
        $this->english();

        return view('printables.'.$slug, ['seo' => $seo, 'slug' => $slug, 'tool' => $t, 'crumbs' => $crumbs] + $c + $data);
    }
}
