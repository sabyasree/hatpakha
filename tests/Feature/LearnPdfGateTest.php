<?php

namespace Tests\Feature;

use App\Models\PrintableSubscriber;
use App\Support\PrintablesList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * D491 (owner, 2026-12-25, after looking at staging): (1) the বাংলা শিখি PDFs carried the screen toolbar, because the
 * PDF maker stayed in screen media after its first preview picture; (2) the e-mail box of D480 is asked before a বাংলা
 * শিখি PDF or print too, on the pages for parents and teachers, never on a page a child uses alone, and never by the
 * PDF's own address; (3) the Bengali tools page no longer says "সাইন-আপ নেই".
 */
class LearnPdfGateTest extends TestCase
{
    use RefreshDatabase;

    private const PRINT_VIEWS = ['learn/print.blade.php' => 'bn', 'learn/chart.blade.php' => 'bn', 'learn/chart-en.blade.php' => 'en'];

    public function test_the_pdf_maker_prints_in_print_media_and_the_box_holds_pdf_links(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $p = new Process([$node, base_path('tests/js/pdf-gate.check.mjs')], base_path());
        $p->run();
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }

    public function test_no_script_that_makes_pictures_or_pdfs_forces_screen_media(): void
    {
        foreach (glob(base_path('scripts/*')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/media:\s*[\'"]screen[\'"]/', file_get_contents($file), basename($file).': reset with media: null, never "screen"');
        }
        $maker = file_get_contents(base_path('scripts/learn-pdfs.mjs'));
        $this->assertStringContainsString("emulateMedia({ media: 'print' })", $maker);
        $this->assertStringContainsString('emulateMedia({ media: null })', $maker);
        $this->assertStringContainsString("querySelectorAll('.no-print')", $maker);
    }

    public function test_every_print_page_hides_its_toolbar_on_paper(): void
    {
        // the views themselves: any বাংলা শিখি view with a Print button of its own and no layout must hide the bar in print
        $standalone = [];
        foreach (glob(resource_path('views/learn/*.blade.php')) as $file) {
            $src = file_get_contents($file);
            if (str_contains($src, '<!doctype html>') && str_contains($src, 'data-print ')) {
                $standalone[] = 'learn/'.basename($file);
                $this->assertMatchesRegularExpression('/@media print \{[^}]*\.no-print \{ display: none !important; \}/', $src, basename($file));
            }
        }
        sort($standalone);
        $views = array_keys(self::PRINT_VIEWS);
        sort($views);
        $this->assertSame($views, $standalone, 'a new print view goes into PRINT_VIEWS and gets the box');

        // the pages as they are sent: the Print button, the back link and the paper links all sit inside one .no-print bar
        foreach (['first-letters/1/print/', 'first-letters/print/?size=letter', 'charts/alphabet/print/', 'charts/alphabet-tracing/print/', 'charts/kar/print/', 'charts/juktakkhor/print/',
            'charts/alphabet-english/print/?size=letter', 'charts/alphabet-english/print/?ink=bw', 'charts/flashcards/print/'] as $u) {
            $html = $this->get('/janun/learn-bengali/'.$u)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/@media print \{[^}]*\.no-print \{ display: none !important; \}/', $html, $u);
            $body = substr($html, strpos($html, '<body'));
            [$before, $sheet] = explode('<main', $body, 2);
            $this->assertSame(1, preg_match('/^<body[^>]*>\s*<div class="no-print /', $before), $u.': the bar is the first thing in the body and carries no-print');
            $this->assertSame(1, substr_count($before, 'data-print '), $u);
            $sheet = explode('</main>', $sheet)[0];
            $this->assertStringNotContainsString('data-print ', $sheet, $u.': no button on the sheet itself');
            $this->assertStringNotContainsString('<button', $sheet, $u);
        }
    }

    public function test_the_box_is_asked_before_a_learn_bengali_pdf_on_the_pages_for_parents_and_teachers(): void
    {
        $pages = ['worksheets/' => 'bn', 'first-letters/' => 'bn', 'juktakkhor/' => 'bn', 'alphabet-chart/' => 'en', 'flashcards/' => 'en'];
        foreach ($pages as $u => $lang) {
            $html = $this->get('/janun/learn-bengali/'.$u)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<dialog class="pl-gate" lang="'.$lang.'"'), $u);
            $this->assertStringContainsString('name="kind" value="gate"', $html, $u);
            $this->assertStringContainsString('name="path" value="/janun/learn-bengali/'.$u.'"', $html, $u);
            $w = PrintablesList::gateWords($lang);
            // the same words as on the printable pages; D511: one answer only, and the script names it by the verb "download"
            $this->assertStringNotContainsString('data-pl-gate-skip', $html, $u);
            $this->assertStringContainsString($w['go']['download'], html_entity_decode($html), $u);
            $this->assertStringContainsString($w['h']['download'], html_entity_decode($html), $u);
            $this->assertStringNotContainsString($lang === 'bn' ? 'না, শুধু নামাব' : 'No thanks', html_entity_decode($html), $u);
            $this->assertStringContainsString($lang === 'bn' ? 'অভিভাবক ও শিক্ষকদের জন্য (১৮+)' : 'For parents and teachers (18+)', $html, $u);
            $this->assertStringContainsString(e(PrintablesList::consent($lang, 'gate')), $html, $u);
            // the links stay plain links to the PDF's own address: they work without JavaScript and for a program
            $this->assertGreaterThan(0, preg_match_all('#<a href="[^"]*/janun/learn-bengali/pdf/[a-z0-9-]+/" rel="nofollow"#', $html), $u);
            $this->assertStringNotContainsString('data-pl-path', $html, $u);
        }
        // every view that links to a PDF asks for the box, and loads the script that holds the click
        foreach (glob(resource_path('views/{learn,janun}/*.blade.php'), GLOB_BRACE) as $file) {
            $src = file_get_contents($file);
            if (preg_match("/url\('pdf\//", $src)) {
                $this->assertStringContainsString("@include('learn.partials.pdf-gate'", $src, basename($file));
            }
        }
        $this->assertStringContainsString("@vite('resources/js/learn-gate.js')", file_get_contents(resource_path('views/learn/partials/pdf-gate.blade.php')));
        $this->assertStringContainsString("'resources/js/learn-gate.js'", file_get_contents(base_path('vite.config.js')));
        $this->assertStringContainsString('wire();', file_get_contents(resource_path('js/learn-gate.js')));
    }

    public function test_a_page_a_child_uses_alone_never_asks_for_an_address(): void
    {
        foreach (['', 'start/', 'first-letters/1/', 'certificate/?unit=first-letters', 'parents/', 'english/', 'kar/', 'phola/'] as $u) {
            $this->assertStringNotContainsString('pl-gate', $this->get('/janun/learn-bengali/'.$u)->assertOk()->getContent(), $u);
        }
        $this->assertStringNotContainsString('pl-gate', $this->get('/bornomala/')->assertOk()->getContent());
    }

    public function test_a_print_page_asks_before_its_print_button_and_is_counted_under_its_own_page(): void
    {
        $pages = ['first-letters/1/print/' => ['bn', '/janun/learn-bengali/first-letters/'], 'first-letters/print/' => ['bn', '/janun/learn-bengali/first-letters/'],
            'charts/kar/print/' => ['bn', '/janun/learn-bengali/worksheets/'], 'charts/alphabet-english/print/' => ['en', '/janun/learn-bengali/alphabet-chart/'],
            'charts/flashcards/print/' => ['en', '/janun/learn-bengali/flashcards/']];
        foreach ($pages as $u => [$lang, $as]) {
            $html = $this->get('/janun/learn-bengali/'.$u)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<dialog class="pl-gate" lang="'.$lang.'"'), $u);
            $this->assertStringContainsString('data-pl-path="'.$as.'"', $html, $u);
            $this->assertStringContainsString('name="path" value="'.$as.'"', $html, $u);
            $this->assertNotNull(PrintablesList::path($as));
            $this->assertStringContainsString('<h2 id="pl-gate-h">'.PrintablesList::gateWords($lang)['h']['print'].'</h2>', $html, $u);
            $this->assertStringNotContainsString('data-pl-gate-skip', $html, $u);   // D511: no way past the box
            // staff and programs are not asked: the two flags the layout sets are set here too, with the page's nonce
            $this->assertMatchesRegularExpression('/<script nonce="[^"]+">\s*window\.hpBot = [^\n]+\n\s*window\.hpStaff = /', $html, $u);
            // the box is after the sheet, a closed dialog: nothing of it is on paper or in the saved PDF
            $this->assertGreaterThan(strpos($html, '</main>'), strpos($html, '<dialog class="pl-gate"'), $u);
            $this->assertDoesNotMatchRegularExpression('/<dialog class="pl-gate"[^>]*\sopen/', $html, $u);
        }
        foreach (self::PRINT_VIEWS as $view => $lang) {
            $this->assertStringContainsString("@include('learn.partials.print-gate', ['plLang' => '".$lang."'", file_get_contents(resource_path('views/'.$view)), $view);
        }
        $this->assertStringContainsString('@media print { .pl-gate { display: none !important; } }', file_get_contents(resource_path('css/tools/printables-list.css')));
    }

    public function test_the_pdf_address_itself_is_never_blocked_and_the_form_files_the_address_under_the_page(): void
    {
        Notification::fake();
        // D521: opened by its address from outside the site (a search, the address typed) it goes to the page it belongs to,
        // where the box opens; the same for a person and a program, and nothing is counted
        foreach (['chart-kar-a4' => 'worksheets', 'first-letters-teacher-a4' => 'first-letters', 'stories-4-a4' => 'stories', 'kar-2-teacher-letter' => 'kar-2',
            'kar-1-2-letter' => 'kar-1', 'chart-alphabet-english-bw-letter' => 'alphabet-chart', 'chart-flashcards-a4' => 'flashcards'] as $f => $page) {
            foreach ([[], ['Referer' => 'https://www.google.com/'], ['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)']] as $from) {
                $r = $this->get('/janun/learn-bengali/pdf/'.$f.'/', $from)->assertStatus(302);
                $this->assertSame(\App\Support\Url::to('/janun/learn-bengali/'.$page).'#pdf='.$f, (string) $r->headers->get('Location'), $f);
            }
            $html = $this->get('/janun/learn-bengali/'.$page.'/')->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<dialog class="pl-gate"'), $page);   // the page it lands on has the box
        }
        $this->assertSame(0, (int) DB::table('learn_downloads')->sum('count'));
        $js = file_get_contents(resource_path('js/tools/printables-list.js'));
        $this->assertStringContainsString("/^#pdf=([a-z0-9-]{3,60})$/.exec(win.location.hash || '')", $js);
        $this->assertStringContainsString('link.href = `/janun/learn-bengali/pdf/${want[1]}/?ok=1`;', $js);
        $this->assertStringContainsString('if (win.hpBot || win.hpStaff || gateAnswered(win)) win.location.assign(link.href);', $js);

        // from a page of the site (its link), or from the box (?ok=1): the PDF, or the print page when the file is not there; counted
        $inside = ['Referer' => url('/janun/learn-bengali/worksheets/'), 'Sec-Fetch-Site' => 'same-origin', 'User-Agent' => 'Mozilla/5.0 (iPhone) Safari/604.1'];
        @mkdir(public_path('pdf/learn'), 0755, true);
        $file = public_path('pdf/learn/chart-kar-a4.pdf');
        file_put_contents($file, '%PDF-1.4 test');
        try {
            $r = $this->get('/janun/learn-bengali/pdf/chart-kar-a4/', $inside)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Robots-Tag', 'noindex');
            $this->assertStringContainsString('inline; filename="hatpakha-chart-kar-a4.pdf"', (string) $r->headers->get('Content-Disposition'));
            $this->get('/janun/learn-bengali/pdf/chart-kar-a4/?ok=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        } finally {
            @unlink($file);
        }
        $this->assertStringEndsWith('/janun/learn-bengali/charts/kar/print/?size=a4', (string) $this->get('/janun/learn-bengali/pdf/chart-kar-a4/', $inside)->assertRedirect()->headers->get('Location'));
        $this->assertSame(1, (int) DB::table('learn_downloads')->where('file', 'chart-kar-a4')->value('count'), 'One person, one file, one download (D529)');

        // the box's form is the list's own endpoint: the address is filed under the worksheets page, in Bengali, unconfirmed
        $this->postJson('/printables/list/', ['email' => 'Ma@Example.com', 'kind' => 'gate', 'lang' => 'bn', 'role' => 'teacher', 'path' => '/janun/learn-bengali/worksheets/'])
            ->assertOk()->assertExactJson(['ok' => true]);
        $s = PrintableSubscriber::where('email', 'ma@example.com')->firstOrFail();
        $this->assertSame(['unconfirmed', 'gate', 'bn', '/janun/learn-bengali/worksheets/', 'teacher'], [$s->status, $s->source_kind, $s->lang, $s->source_path, $s->role]);
        $this->assertSame(1, PrintablesList::sum('gate_join', 7));
    }

    public function test_the_bengali_tools_page_no_longer_says_no_sign_up(): void
    {
        $html = $this->get('/tools/')->assertOk()->getContent();
        $this->assertStringNotContainsString('সাইন-আপ নেই', $html);
        $this->assertStringNotContainsString('লেখা আপনার কাছেই', $html);
        $this->assertSame(1, preg_match('#<ul class="tl-facts">(.*?)</ul>#s', $html, $m));
        $this->assertSame(2, substr_count($m[1], '<li>'));
        $this->assertStringContainsString('বিনামূল্যে টুল', $m[1]);
        $this->assertStringContainsString('দরখাস্ত ও চিঠি', $m[1]);
    }
}
