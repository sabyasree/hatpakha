<?php

namespace Tests\Feature;

use App\Support\Classics;
use App\Support\Printables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * D393: the classics study pages (/classic-poems-and-stories/ and one page per text). Generic: every page that is written
 * (Classics::slugs()) is checked the same way, so a new data file is covered as soon as it lands. Each text is checked
 * against tests/fixtures/classics/{slug}.txt, a saved copy of its public-domain source (never the network): a poem line for
 * line (only line endings and trailing spaces normalised), a story with whitespace collapsed (the fixture may wrap lines).
 */
class ClassicsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-06 10:00:00', 'America/New_York'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private static function flat(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /** line endings and trailing spaces only */
    private static function lines(string $s): string
    {
        return trim(implode("\n", array_map('rtrim', explode("\n", str_replace(["\r\n", "\r"], "\n", $s)))));
    }

    private static function fixture(string $slug): string
    {
        $file = base_path('tests/fixtures/classics/'.$slug.'.txt');
        self::assertFileExists($file, $slug.': the source text is saved as a fixture');

        return file_get_contents($file);
    }

    public function test_some_pages_are_written_and_each_has_every_part(): void
    {
        $this->assertNotEmpty(Classics::slugs());
        foreach (Classics::slugs() as $slug) {
            $p = Classics::load($slug);
            foreach (['text', 'source', 'about', 'summary', 'lines', 'characters', 'themes', 'devices', 'qa', 'quiz'] as $k) {
                $this->assertArrayHasKey($k, $p, $slug.': '.$k);
            }
            $this->assertNotSame('', trim($p['source']), $slug);
            $this->assertNotEmpty($p['summary'], $slug);
            $this->assertNotEmpty($p['lines'], $slug);
            $this->assertNotEmpty($p['themes'], $slug);
            $this->assertNotEmpty($p['devices'], $slug);
            if ($p['kind'] === 'story') {
                $this->assertNotEmpty($p['characters'], $slug.': a story lists its characters');
            }
            $this->assertGreaterThanOrEqual(5, count($p['qa']), $slug);
            $this->assertLessThanOrEqual(10, count($p['qa']), $slug);
            $this->assertGreaterThanOrEqual(8, count($p['quiz']), $slug);
            $this->assertLessThanOrEqual(10, count($p['quiz']), $slug);
        }
    }

    public function test_every_text_matches_its_source_letter_for_letter(): void
    {
        foreach (Classics::slugs() as $slug) {
            $p = Classics::load($slug);
            $source = self::fixture($slug);
            $this->assertStringNotContainsString('Project Gutenberg License', $source, $slug.': the fixture is the text only');
            if ($p['kind'] === 'poem') {
                $this->assertSame(self::lines($source), self::lines($p['text']), $slug.' differs from its source');
            } else {
                $this->assertSame(self::flat($source), self::flat($p['text']), $slug.' differs from its source');
            }
            foreach ($p['lines'] as [$quote]) {
                $this->assertStringContainsString(self::flat($quote), self::flat($p['text']), $slug.': a quoted line is not in the text: '.$quote);
            }
        }
    }

    public function test_every_quiz_item_has_four_choices_and_a_valid_answer(): void
    {
        foreach (Classics::slugs() as $slug) {
            foreach (Classics::load($slug)['quiz'] as $i => $item) {
                $this->assertCount(4, $item, $slug.' quiz '.($i + 1).': [question, choices, answer, why]');
                [$q, $choices, $answer, $why] = $item;
                $this->assertNotSame('', trim($q));
                $this->assertCount(4, $choices, $slug.' quiz '.($i + 1));
                $this->assertSame(4, count(array_unique($choices)), $slug.' quiz '.($i + 1).': choices differ');
                $this->assertIsInt($answer);
                $this->assertContains($answer, [0, 1, 2, 3], $slug.' quiz '.($i + 1));
                $this->assertNotSame('', trim($why));
            }
        }
    }

    public function test_each_page_is_an_english_page_with_the_exact_text(): void
    {
        foreach (Classics::slugs() as $slug) {
            $p = Classics::load($slug);
            $url = Classics::url($slug);
            $this->assertStringEndsWith('/', $url);
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="en"', $html, $slug);
            $this->assertSame(1, substr_count($html, '<h1'), $slug.': one h1');
            $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html, $slug);
            preg_match('/<title>(.*?)<\/title>/s', $html, $t);
            $this->assertStringContainsString($p['title'], html_entity_decode($t[1], ENT_QUOTES | ENT_HTML5), $slug);
            // SEO review: the title before " | Hatpakha" fits 60 characters and says what is searched for
            $core = str_replace(' | Hatpakha', '', html_entity_decode($t[1], ENT_QUOTES | ENT_HTML5));
            $this->assertLessThanOrEqual(60, mb_strlen($core), $slug.': '.$core);
            $this->assertStringContainsString('Summary', $core, $slug);
            $this->assertStringContainsString('"about":{"@type":"CreativeWork","name":'.json_encode($p['title'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), $html, $slug);

            // the text as shown: the source with only a plain-text "--" printed as a dash
            preg_match('/<div[^>]*data-text>(.*?)<\/div>/s', $html, $m);
            $shown = html_entity_decode(strip_tags($m[1] ?? ''), ENT_QUOTES | ENT_HTML5);
            $this->assertSame(self::flat(str_replace('--', '—', self::fixture($slug))), self::flat($shown), $slug.' as shown');
            if ($p['kind'] === 'poem') {
                $this->assertSame(count(Classics::blocks($p['text'])), substr_count($m[1], '<p>'), $slug.': one paragraph per stanza');
                $lines = array_filter(explode("\n", $p['text']), fn ($l) => trim($l) !== '');
                $this->assertSame(count($lines), substr_count($m[1], '<span'), $slug.': one line per line');
            }

            // questions: as h3 on the page and, word for word, in the FAQPage data
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $this->assertStringContainsString('"@type":"BreadcrumbList"', $html, $slug);
            foreach ($p['qa'] as [$q, $a]) {
                $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $slug.': '.$q);
                $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $slug.': '.$q.' in the FAQ data');
                $this->assertStringContainsString(json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $slug.': answer in the FAQ data');
            }

            // the quiz, its no-script answers, the worksheet and the script that runs them
            $this->assertStringContainsString('data-tool="classic-quiz"', $html);
            $this->assertSame(count($p['quiz']), substr_count($html, '<li data-q '), $slug);
            $this->assertSame(count($p['quiz']) * 4, substr_count($html, 'data-choice="'), $slug);
            $this->assertStringContainsString('Show the answers', $html);
            $this->assertStringContainsString('data-worksheet', $html);
            $this->assertStringContainsString('Answer key', $html);
            $this->assertStringContainsString('Print questions and answer key', $html);
            foreach ($p['quiz'] as $i => [$q, $choices, $answer]) {
                $this->assertStringContainsString('<li data-q data-answer="'.$answer.'">', $html);
                $this->assertStringContainsString(e($choices[$answer]), $html);
            }
        }
    }

    public function test_pages_link_to_each_other_in_order(): void
    {
        $all = Classics::slugs();
        foreach ($all as $i => $slug) {
            $html = $this->get(Classics::url($slug))->assertOk()->getContent();
            $this->assertStringContainsString(Printables::url('classic-poems-and-stories'), $html);
            if ($i > 0) {
                $this->assertMatchesRegularExpression('#href="'.preg_quote(Classics::url($all[$i - 1]), '#').'"[^>]*rel="prev"#', $html, $slug);
            } else {
                $this->assertStringNotContainsString('rel="prev"', $html);
            }
            if (isset($all[$i + 1])) {
                $this->assertMatchesRegularExpression('#href="'.preg_quote(Classics::url($all[$i + 1]), '#').'"[^>]*rel="next"#', $html, $slug);
            } else {
                $this->assertStringNotContainsString('rel="next"', $html);
            }
        }
    }

    public function test_the_hub_lists_every_written_page(): void
    {
        $url = Printables::url('classic-poems-and-stories');
        $this->assertStringEndsWith('/', $url);
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('<html lang="en"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html);
        $this->assertStringContainsString('"@type":"ItemList"', $html);
        foreach (Classics::slugs() as $slug) {
            $p = Classics::load($slug);
            $this->assertStringContainsString('href="'.Classics::url($slug).'"', $html, $slug);
            $this->assertStringContainsString(e($p['title']), $html, $slug);
        }
        foreach (array_diff(array_keys(Classics::LIST), Classics::slugs()) as $slug) {
            $this->assertStringNotContainsString(Classics::url($slug), $html, $slug.' is not written yet, so it is not listed');
        }
        $this->assertStringContainsString('<h2 class="mt-10 font-display text-3xl font-extrabold">Poems</h2>', $html);
        $faq = Printables::content('classic-poems-and-stories')['faq'];
        $this->assertGreaterThanOrEqual(4, count($faq));
        foreach ($faq as [$q]) {
            $this->assertStringContainsString('<h3 class="text-lg">'.e($q).'</h3>', $html, $q);
            $this->assertStringContainsString(json_encode($q, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, $q);
        }
        $this->assertStringContainsString('"@type":"FAQPage"', $html);
    }

    public function test_unwritten_and_unknown_pages_are_not_found_and_a_missing_slash_redirects(): void
    {
        foreach (array_diff(array_keys(Classics::LIST), Classics::slugs()) as $slug) {
            $this->get(Classics::url($slug))->assertNotFound();
        }
        $this->get('/the-road-taken-analysis/')->assertNotFound();
        $slug = Classics::slugs()[0];
        $this->get('/'.$slug)->assertStatus(301)->assertRedirect(Classics::url($slug));
    }

    public function test_the_pages_are_in_the_sitemap_and_ads_stay_off_the_text(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (Classics::slugs() as $slug) {
            $this->assertStringContainsString('<loc>'.Classics::url($slug).'</loc>', $xml, $slug);
        }
        config(['services.adsense.slots' => ['english' => '9', 'sidebar' => '5'], 'services.adsense.force' => true]);
        foreach (Classics::slugs() as $slug) {
            $html = $this->get(Classics::url($slug))->assertOk()->getContent();
            $this->assertSame(2, substr_count($html, 'data-ad-slot="9"'), $slug);
            $this->assertGreaterThan(strpos($html, 'id="summary"'), strpos($html, 'data-ad-slot="9"'), $slug.': the first ad comes after the text and its summary');
        }
    }
}
