<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Certificate;
use App\Models\JanunPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D522 (owner, 2026-12-26: "make sure, all download or print pdf should have hatpakha.com label somewhere").
 * Every sheet the site prints and every picture it draws for download carries the text "hatpakha.com": small, at the
 * foot, never over the content. This test walks one example of every kind of print page and reads what reaches the
 * paper (not the screen-only bar above the sheet), and two guards fail when a new print view or a new script that
 * prints or saves a picture has no address and no stated reason.
 */
class PrintLabelTest extends TestCase
{
    use RefreshDatabase;

    private const LABEL = 'hatpakha.com';

    /** Fragments and screen pages whose name or markup speaks of printing, and why they need no address of their own. */
    private const VIEWS_WITHOUT = [
        'certificate-print.blade.php' => 'the certificate prints its own check link (hatpakha.com/certificate/CODE) beside the QR code; checked in CertificateTest',
        'components/tool/print-bar.blade.php' => 'the paper-size bar above a tool; the sheet is drawn by the tool\'s script',
        'components/tool/print-button.blade.php' => 'a button',
        'learn/partials/print-gate.blade.php' => 'the e-mail box shown before a print; never printed',
        'lekhok-card.blade.php' => 'every card prints the writer\'s own address on this site (hatpakha.com/@name); checked below',
    ];

    /** Scripts that print or save a picture without the word in their own text or in a module they import, and why. */
    private const SCRIPTS_WITHOUT = [
        'public/js/hp-card.js' => 'turns a card that is already in the page into a picture; the card\'s markup carries the address',
        'public/js/hp-cert.js' => 'the writer\'s certificate: the sheet prints its checking address on this site; checked below',
        'public/js/hp-ghor.js' => 'draws the writer\'s short address on this site (data-url) on each picture',
        'public/js/hp-print.js' => 'lays out the issue for the printer; issue-magazine.blade.php prints hatpakha.com',
        'resources/js/learn.js' => 'only opens the print window of pages whose markup carries the address (learn/print, chart, certificate)',
        'resources/js/tools/classic-quiz.js' => 'prints the worksheet of printables/classic.blade.php, which carries the address',
        'resources/js/tools/resizer-page.js' => 'the reader\'s own photo or signature, resized for a form: not drawn by the site, left as it is',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-26 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * What reaches the paper from a print page of its own: the text of the body without the screen-only parts (the bar
     * above the sheet, scripts, anything marked hidden in print), and the page rules (a margin line is drawn by @page).
     *
     * @return array{text: string, rules: string, dom: \DOMDocument}
     */
    private function paper(string $html): array
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $x = new \DOMXPath($dom);
        $rules = '';
        foreach ($x->query('//style') as $style) {
            $rules .= $style->textContent;
        }
        $gone = '//script | //style | //template | //head | //*[contains(concat(" ", normalize-space(@class), " "), " no-print ")]'
            .' | //*[contains(concat(" ", normalize-space(@class), " "), " print:hidden ")]'
            .' | //body/*[contains(concat(" ", normalize-space(@class), " "), " help ")] | //body/*[contains(concat(" ", normalize-space(@class), " "), " bar ")]';
        foreach (iterator_to_array($x->query($gone)) as $node) {
            $node->parentNode?->removeChild($node);
        }

        return ['text' => $dom->getElementsByTagName('body')->item(0)?->textContent ?? '', 'rules' => $rules, 'dom' => $dom];
    }

    public function test_the_shared_line_is_hidden_on_the_screen_and_printed_at_the_end_of_every_page(): void
    {
        $partial = file_get_contents(resource_path('views/components/print-credit.blade.php'));
        $this->assertStringContainsString('>'.self::LABEL.'</p>', $partial, 'lower case, no protocol');
        $this->assertStringContainsString("class('hp-print-credit')", $partial);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.hp-print-credit { display: none; }', $css, 'never on the screen');
        $print = substr($css, strpos($css, '.hp-print-credit { display: none; }'));
        $this->assertMatchesRegularExpression('/@media print \{.*?\.hp-print-credit \{ display: block; margin: 0 0 calc\(-2mm - 1\.2em\); padding: 2mm 0 0;[^}]*font: 400 8pt\/1\.2 [^}]*color: #4D5A63;/s', $print,
            'on paper: small, ink2 from the palette, and no room of its own (so no extra sheet)');
        $this->assertStringContainsString('body:has(.hp-print-credit) .tl-page { padding-bottom: 0; }', $print, 'on a tool page the line takes the place of the empty bottom padding');
        $this->assertMatchesRegularExpression('/\.hp-credit-pages \{ page: hp-credit; \}/', $print);
        $this->assertMatchesRegularExpression('/@page hp-credit \{\s*@bottom-center \{ content: "hatpakha\.com"; font: 400 8pt\/1 [^}]*color: #4D5A63;/', $print,
            'a document over several sheets: the address in the bottom margin of each');

        // the site layout: one line, right after the page's content; a tool page, a list page and a calculator alike
        $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));
        $this->assertSame(1, substr_count($layout, '<x-print-credit'), 'once, in the layout');
        foreach (['/bangla-age-calculator/', '/free-printables/', '/printable-calendar/', '/janun/learn-bengali/flashcards/', '/tools/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('#</main>\s*<p class="hp-print-credit" data-print-credit aria-hidden="true" lang="en">hatpakha\.com</p>#', $html), $path);
        }
        // a sheet printed alone hides everything else in <body>, this line too (it has its own credit)
        $this->assertStringContainsString('html.hp-printing body > *:not([data-print-copy]) { display: none !important;', file_get_contents(resource_path('js/tools.js')));
    }

    public function test_the_learn_bengali_print_pages_carry_the_address_on_every_sheet(): void
    {
        // a lesson's sheet, a unit's set, the teacher's set (cover, sheets, answers): each <section class="page"> is a sheet
        foreach (['/janun/learn-bengali/first-letters/1/print/?size=a4', '/janun/learn-bengali/first-letters/print/?size=letter', '/janun/learn-bengali/stories/print/?size=a4', '/janun/learn-bengali/kar-1/print/?size=a4'] as $path) {
            $p = $this->paper($this->get($path)->assertOk()->getContent());
            $sheets = (new \DOMXPath($p['dom']))->query('//section[contains(concat(" ", @class, " "), " page ")]');
            $this->assertGreaterThan(0, $sheets->length, $path);
            foreach ($sheets as $i => $sheet) {
                $this->assertStringContainsString(self::LABEL, $sheet->textContent, $path.' sheet '.($i + 1));
            }
        }
        // the charts and the flashcards
        foreach (['alphabet', 'alphabet-tracing', 'kar', 'juktakkhor', 'alphabet-english', 'flashcards'] as $chart) {
            foreach (['a4', 'letter'] as $size) {
                $html = $this->get('/janun/learn-bengali/charts/'.$chart.'/print/?size='.$size)->assertOk()->getContent();
                $p = $this->paper($html);
                $this->assertStringContainsString(self::LABEL, $p['text'], $chart.' '.$size);
                if (in_array($chart, ['alphabet-tracing', 'juktakkhor'], true)) {   // these run over several sheets
                    $this->assertMatchesRegularExpression('/<main class="[^"]*\bhp-credit-pages\b/', $html, $chart);
                    $this->assertStringContainsString('resources/css/app.css', file_get_contents(resource_path('views/learn/chart.blade.php')), 'the page rule lives in app.css');
                }
            }
        }
        // the child's certificate
        $p = $this->paper($this->get('/janun/learn-bengali/certificate/')->assertOk()->getContent());
        $this->assertStringContainsString('· '.self::LABEL, $p['text']);
    }

    public function test_a_piece_a_writers_profile_card_and_certificate_carry_the_address_on_paper(): void
    {
        $a = Author::create(['slug' => 'rupa', 'display_name' => 'রূপা সেন', 'bio' => 'কলকাতার কবি।', 'user_id' => User::factory()->create()->id]);
        $post = $this->makePost(['slug' => 'nodi', 'title' => 'নদীর গান', 'published_at' => Carbon::parse('2026-12-20 09:00:00', 'Asia/Kolkata')], $a);

        // the piece as a sheet: the first sheet's margin line and every later sheet's both carry it, and the masthead too
        $p = $this->paper($this->get('/print/nodi/')->assertOk()->getContent());
        $this->assertMatchesRegularExpression('/@page \{[^}]*@bottom-left \{ content: "নদীর গান · রূপা সেন · hatpakha\.com";/', $p['rules'], 'every sheet after the first');
        $this->assertStringContainsString('@page :first { @bottom-left { content: "হাতপাখা · Online ISSN 2321-3035 · hatpakha.com"; } }', $p['rules']);
        $this->assertStringContainsString('ISSN 2321-3035 · '.self::LABEL, $p['text']);

        // the writer's one-page profile: the masthead, and the margin of every sheet of a long list
        $p = $this->paper($this->get('/lekhok-porichiti/rupa/')->assertOk()->getContent());
        $this->assertStringContainsString('ISSN 2321-3035 · '.self::LABEL, $p['text']);
        $this->assertMatchesRegularExpression('/@page \{ size: A4; margin: 14mm 14mm 16mm;\s*@bottom-center \{ content: "hatpakha\.com";[^}]*font-size: 8pt; color: #4D5A63; \} \}/', $p['rules']);

        // the visiting cards and the certificate print the site's own address (the host the site is served from)
        config(['app.url' => 'https://hatpakha.com']);
        $card = $this->paper($this->get('https://hatpakha.com/lekhok-porichiti/rupa/card/')->assertOk()->getContent());
        $this->assertSame(20, substr_count($card['text'], self::LABEL.'/'), 'ten fronts and ten backs, each with the writer\'s address');

        $issued = Certificate::issueFor($post->fresh());
        $this->assertNotEmpty($issued);
        $code = Certificate::query()->value('code');
        $html = $this->get('https://hatpakha.com/certificate/'.$code.'/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#class="hp-card hp-cert-sheet".*যাচাই: hatpakha\.com/certificate/'.$code.'#s', $html, 'inside the sheet that is printed and saved as a picture');
    }

    public function test_the_puja_booklet_carries_the_address_on_every_sheet(): void
    {
        \App\Ai\JanunDesk::seed();
        JanunPage::where('key', 'saraswati-mantra')->first()->forceFill(['status' => 'published', 'publish_at' => now()->subDay(), 'checked_at' => now()->subDay(), 'body' => [
            'intro' => 'সরস্বতী পুজোর কথা।', 'facts' => [], 'faq' => [], 'sources' => [],
            'sections' => [['heading' => 'অঞ্জলি', 'paragraphs' => ['অঞ্জলি দেওয়া হয়।'], 'steps' => ['ফুল নিন'], 'mantras' => [
                ['name' => 'প্রণাম মন্ত্র', 'text' => 'ওঁ সরস্বতী মহাভাগে', 'roman' => 'Om Saraswati Mahabhage', 'meaning' => 'হে দেবী', 'english' => 'O goddess.', 'checked_on' => ['a.org', 'b.in']]]]],
        ]])->save();
        $html = $this->get('/janun/puja/saraswati-puja-mantra/chhapun/')->assertOk()->getContent();
        $this->assertStringContainsString('<main class="sheet hp-credit-pages">', $html);
        $this->assertStringContainsString("@vite(['resources/css/app.css'])", file_get_contents(resource_path('views/janun/booklet.blade.php')));
    }

    public function test_sheets_drawn_in_the_browser_carry_the_address(): void
    {
        // the classics' worksheet (server markup, printed alone): each of its two parts ends with it, and every sheet has it in the margin
        $html = $this->get('/the-raven-analysis/')->assertOk()->getContent();
        $this->assertStringContainsString('<div class="cl-ws hp-credit-pages">', $html);
        $this->assertSame(2, substr_count($html, '<p class="cl-ws-foot">Free worksheet from hatpakha.com · '));

        // the US holidays list (server markup inside the printed part)
        $this->assertStringContainsString('<p class="fh-credit" aria-hidden="true">hatpakha.com</p>', $this->get('/federal-holidays-2027/')->assertOk()->getContent());

        // the printable Bengali calendar: the designed sheets come from the page's own <template>
        $html = $this->get('/bangla-calendar-pdf/')->assertOk()->getContent();
        preg_match_all('#<template data-cal-print="(one|six)">(.*?)</template>#s', $html, $m);
        $this->assertCount(2, $m[2], 'both layouts');
        foreach ($m[2] as $i => $sheets) {
            $this->assertStringContainsString(self::LABEL, $sheets, 'calendar layout '.$m[1][$i]);
        }

        // sheets a script draws: the one place each family writes its credit
        $draws = [
            'tools/pack-sheets.js' => "el('footer', 'pkp-credit', 'hatpakha.com')",        // activity packs, tracing, mazes, puzzles (sheetFrame)
            'tools/learn-sheets.js' => "el('footer', 'pkp-credit', 'hatpakha.com')",       // worksheets
            'tools/learn-forms.js' => "el('footer', 'pkp-credit', 'hatpakha.com')",        // teacher forms
            'tools/kids-play-sheets.js' => "el('footer', 'pkp-credit', 'hatpakha.com')",   // board games, mini books
            'tools/dots-sheets.js' => "el('footer', 'pkp-credit', 'hatpakha.com')",        // dot-to-dot
            'tools/chart-sheets.js' => "el('footer', 'pkp-credit', 'hatpakha.com')",       // charts, certificates, labels
            'tools/word-search-page.js' => "el('footer', 'wsp-credit', 'hatpakha.com')",
            'tools/us-calendar-page.js' => "el('footer', 'ucp-credit', 'hatpakha.com')",
            'tools/us-gpa-page.js' => "el('div', 'gr-credit', 'hatpakha.com')",
            'tools/bingo-page.js' => "const credit = (text = 'hatpakha.com')",
            'tools/raffle-page.js' => "credit('hatpakha.com')",
            'tools/seating-page.js' => "el('div', 'tl-credit sc-credit', 'hatpakha.com')",
            'tools/name-tracing-page.js' => "'text-anchor': 'middle' }, 'hatpakha.com')",
            'tools/passport-page.js' => "el('div', 'pp-l-credit', 'hatpakha.com')",
            'tools/invitation-designs.js' => "g.fillText('hatpakha.com', W / 2, d.credit(W, H));",   // the card, saved or printed as a picture
            'tools/coloring-page.js' => "g.fillText('hatpakha.com', c.width / 2, c.height - 58);",   // the PNG of our line art
            'tools.js' => "'হাতপাখা · hatpakha.com'",                                       // the handwriting sheet
            'arcade/share.js' => "address: cfg.url.replace(/^https?:\\/\\//, '')",          // a game result card: the game's address on this site
        ];
        foreach ($draws as $file => $line) {
            $this->assertStringContainsString($line, file_get_contents(resource_path('js/'.$file)), $file);
        }
        // the application letter: the printed copy asks for the credit; the screen preview and the measuring copy do not
        $letter = file_get_contents(resource_path('js/tools/application-page.js'));
        $this->assertStringContainsString("if (credit) s.append(el('div', 'dk-credit', 'hatpakha.com'));", $letter);
        $this->assertStringContainsString('wrap.append(sheet(filled(), { long: size.long, ruled, credit: true }));', $letter);
        $this->assertMatchesRegularExpression('/\.dk-credit \{ position: absolute; left: 0; right: 0; bottom: calc\(var\(--u\) \* 8\);[^}]*color: var\(--color-ink2\); \}/', file_get_contents(resource_path('css/tools/application.css')),
            'inside the sheet\'s own 20mm bottom margin, never over the letter');

        // a coloring picture: on the printed sheet, on the PNG, and now on the SVG file itself (single download and the ZIP)
        foreach (['show', 'pack'] as $view) {
            $this->assertStringContainsString('<span class="cl-foot" aria-hidden="true">hatpakha.com</span>', file_get_contents(resource_path('views/coloring/'.$view.'.blade.php')));
        }
        $this->assertStringContainsString('[data-cl-sheet] .cl-foot { display: block !important;', file_get_contents(resource_path('css/tools/coloring.css')));
        $this->assertStringContainsString("h.download(await svgFile(link.href)", file_get_contents(resource_path('js/tools/coloring-page.js')));
        $this->assertStringContainsString("new TextEncoder().encode(labelledSvg(await r.text()))", file_get_contents(resource_path('js/tools/coloring-pack-page.js')));
        // a picture made by the image model has the line painted into the stored PNG
        $this->assertStringContainsString("\$text = 'hatpakha.com';", file_get_contents(app_path('Ai/ColoringArtist.php')));

        // the share cards drawn on a canvas
        $app = file_get_contents(resource_path('js/app.js'));
        foreach (["g.fillText('hatpakha.com', 88, 1010);", "g.fillText('hatpakha.com', 64, 1024);", "g.fillText('hatpakha.com/kolom', W - 96, 962);", "const site = 'hatpakha.com/your-name-in-bengali';"] as $line) {
            $this->assertStringContainsString($line, $app);
        }
        $this->assertStringContainsString("ctx.fillText('hatpakha.com', px, H - (wide ? 36 : 88));", file_get_contents(public_path('js/hp-share-card.js')));
        $this->assertStringContainsString("put(ctx, 'hatpakha.com', 800, 54, 40, H - 76);", file_get_contents(public_path('js/hp-my-card.js')));
    }

    public function test_the_svg_file_of_a_coloring_picture_gets_the_line_without_touching_the_drawing(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new Process([$node, base_path('tests/js/print-label.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    /** Guard: a new print view, or a view that gains print rules, says where its address is. */
    public function test_every_print_view_carries_the_address_or_the_shared_line(): void
    {
        $seen = [];
        foreach ((new Finder)->files()->in(resource_path('views'))->name('*.blade.php')->notPath(['filament', 'emails', 'vendor']) as $file) {
            $rel = str_replace('\\', '/', $file->getRelativePathname());
            $src = $file->getContents();
            $prints = preg_match('/@page\b|@media print|window\.print\(|\bdata-print\b|data-cert-print|data-print-card/', $src) || str_contains(strtolower($file->getFilename()), 'print');
            if (! $prints) {
                continue;
            }
            $seen[] = $rel;
            if (isset(self::VIEWS_WITHOUT[$rel])) {
                continue;
            }
            $this->assertTrue(
                str_contains($src, self::LABEL) || str_contains($src, '<x-print-credit') || str_contains($src, 'hp-credit-pages') || str_contains($src, '<x-layouts.app'),
                $rel.' prints, but has no "hatpakha.com", no <x-print-credit />, no hp-credit-pages and is not inside the site layout (which ends with the line). Add one, or a reason in VIEWS_WITHOUT (D522).'
            );
        }
        $this->assertGreaterThan(15, count($seen), 'the guard looks at the print views');
        foreach (array_keys(self::VIEWS_WITHOUT) as $rel) {
            $this->assertContains($rel, $seen, $rel.' is listed without need');
        }
        // a print document of its own (not in the site layout) that asks for the margin line must load the sheet with the rule
        foreach ((new Finder)->files()->in(resource_path('views'))->name('*.blade.php')->contains('hp-credit-pages') as $file) {
            $src = $file->getContents();
            $this->assertTrue(str_contains($src, 'resources/css/app.css') || str_contains($src, '<x-layouts.app') || ! str_contains($src, '<html'), $file->getRelativePathname());
        }
    }

    /** Guard: a script that opens the print window or saves a picture carries the address, by itself or by a module it imports. */
    public function test_every_script_that_prints_or_saves_a_picture_carries_the_address(): void
    {
        $files = [];
        foreach ((new Finder)->files()->in(resource_path('js'))->name('*.js') as $f) {
            $files[] = $f->getRealPath();
        }
        foreach (glob(public_path('js/hp-*.js')) as $f) {
            $files[] = realpath($f);
        }
        $has = function (string $path, array &$done) use (&$has): bool {
            if (isset($done[$path]) || ! is_file($path)) {
                return false;
            }
            $done[$path] = true;
            $src = file_get_contents($path);
            if (str_contains($src, self::LABEL)) {
                return true;
            }
            preg_match_all("/(?:from |import\\()'(\\.[^']+)'/", $src, $m);
            foreach ($m[1] as $rel) {
                $next = realpath(dirname($path).'/'.$rel.(str_ends_with($rel, '.js') ? '' : '.js'));
                if ($next && $has($next, $done)) {
                    return true;
                }
            }

            return false;
        };
        $seen = 0;
        $listed = [];
        foreach ($files as $path) {
            $src = file_get_contents($path);
            if (! preg_match('/printOnly\(|window\.print\(|(?<![\w.])print\(\)|toBlob\(|toDataURL\(/', $src)) {
                continue;
            }
            $seen++;
            $rel = ltrim(str_replace('\\', '/', substr($path, strlen(base_path()))), '/');
            if (isset(self::SCRIPTS_WITHOUT[$rel])) {
                $listed[] = $rel;

                continue;
            }
            $done = [];
            $this->assertTrue($has($path, $done), $rel.' prints or saves a picture, but neither it nor a module it imports writes "hatpakha.com". Draw the credit, or add a reason to SCRIPTS_WITHOUT (D522).');
        }
        $this->assertGreaterThanOrEqual(25, $seen, 'the guard looks at the scripts');
        $this->assertEqualsCanonicalizing(array_keys(self::SCRIPTS_WITHOUT), $listed, 'a listed script no longer prints: take it off the list');
    }

    /** D533: Hatpakha has an online ISSN only, so whatever is saved or printed calls it that. */
    public function test_every_saved_file_calls_the_number_an_online_issn(): void
    {
        $files = array_map(resource_path(...), ['views/issue-magazine.blade.php', 'views/issue-print.blade.php', 'views/magazine.blade.php', 'views/partials/magazine-piece.blade.php',
            'views/partials/issue-cover.blade.php', 'views/piece-print.blade.php', 'views/lekhok-porichiti.blade.php', 'views/components/certificate-sheet.blade.php',
            'views/learn/print.blade.php', 'views/learn/chart.blade.php', 'views/learn/chart-en.blade.php']);
        foreach ([...$files, public_path('js/hp-magazine.js'), app_path('Support/IssueBook.php')] as $file) {
            $src = file_get_contents($file);
            $this->assertStringContainsString('Online ISSN ', $src, $file);
            $this->assertDoesNotMatchRegularExpression("~(?<!Online )ISSN (2321|\\{\\{|'\\.)~", $src, $file);
        }
    }
}
