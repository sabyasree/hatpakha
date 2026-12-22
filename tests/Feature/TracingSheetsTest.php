<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\ActivityPacks;
use App\Support\Printables;
use App\Support\Tools;
use App\Support\TracingSheets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The tracing and script practice sheets (App\Support\TracingSheets): the alphabet set and a page per letter, the number
 * set and a page per number 1-10, pre-writing lines, cutting practice, the Hindi varnamala and the Bengali alphabet in
 * English and in Bengali. The sheets are drawn in the browser; their rules (every letter has a shape and a start dot, a
 * page's rows fit the paper, the find grid hides the letter) are checked in tests/js/trace.check.mjs.
 */
class TracingSheetsTest extends TestCase
{
    use RefreshDatabase;

    /** Brand, character and film names that must never be on a sheet or its page (whole words). */
    private const FORBIDDEN = ['Disney', 'Pixar', 'Marvel', 'Pokemon', 'Pokémon', 'Barbie', 'Lego', 'Crayola', 'Mickey', 'Elsa', 'Frozen', 'Minecraft', 'Roblox', 'Bluey',
        'Sesame', 'Peppa', 'Cocomelon', 'Montessori', 'Zaner', 'Nelson', 'Jolly Phonics', 'Sharpie', 'Play-Doh', 'Fiskars'];

    private const SETS = ['alphabet-tracing-worksheets', 'number-tracing-worksheets', 'pre-writing-worksheets', 'cutting-practice-worksheets',
        'hindi-varnamala-worksheets', 'bengali-alphabet-worksheets', 'bangla-bornomala-worksheet'];

    /** Every page: slug => what its controller is given. */
    private function all(): array
    {
        $all = [];
        foreach (self::SETS as $slug) {
            $all[$slug] = TracingSheets::load($slug);
        }
        foreach (TracingSheets::letters() as $l) {
            $all[TracingSheets::letterSlug($l)] = TracingSheets::letterPage($l);
        }
        foreach (range(1, 10) as $n) {
            $all[TracingSheets::numberSlug($n)] = TracingSheets::numberPage($n);
        }

        return $all;
    }

    /** Every paragraph a page prints, as plain strings. */
    private function paragraphs(array $p): array
    {
        $out = [$p['lead'], $p['description']];
        foreach ($p['guide'] as $g) {
            $out[] = $g[1];
        }
        foreach ($p['faq'] as $f) {
            $out[] = $f[1];
        }

        return $out;
    }

    public function test_the_pages_are_the_ones_planned(): void
    {
        $this->assertSame(self::SETS, array_keys(TracingSheets::KIND));
        $this->assertSame(range('a', 'z'), TracingSheets::letters());
        $this->assertSame('letter-q-tracing-worksheet', TracingSheets::letterSlug('q'));
        $this->assertSame('number-7-worksheet', TracingSheets::numberSlug(7));
        $this->assertCount(43, TracingSheets::reservedSlugs());
        $this->assertCount(43, array_unique(TracingSheets::reservedSlugs()));
        $this->assertSame(array_keys($this->all()), TracingSheets::reservedSlugs());
    }

    public function test_every_page_opens_with_the_slash_and_redirects_without(): void
    {
        foreach (TracingSheets::reservedSlugs() as $slug) {
            $this->get('/'.$slug.'/')->assertOk();
            $this->assertStringEndsWith('/'.$slug.'/', (string) $this->get('/'.$slug)->assertStatus(301)->headers->get('Location'));
        }
        $this->get('/letter-aa-tracing-worksheet/')->assertNotFound();
        $this->get('/number-11-worksheet/')->assertNotFound();
        $this->get('/number-0-worksheet/')->assertNotFound();
    }

    public function test_every_page_has_its_own_title_description_and_one_h1(): void
    {
        $titles = $descriptions = $h1s = [];
        foreach ($this->all() as $slug => $p) {
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $slug.' has one h1');
            $this->assertStringContainsString('<title>'.e($p['title']), $html, $slug);
            $this->assertStringContainsString(e($p['h1']), $html, $slug);
            $this->assertStringContainsString('<link rel="canonical" href="'.url('/'.$slug).'/"', $html, $slug);
            $this->assertStringContainsString('"@type":"BreadcrumbList"', $html, $slug);
            $this->assertStringContainsString('"@type":"FAQPage"', $html, $slug);
            $this->assertStringContainsString('"@type":"LearningResource"', $html, $slug);
            $this->assertStringContainsString('data-tool="trace"', $html, $slug);
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(nonce=|type="application\/(ld\+)?json"))[^>]*>/', $html, $slug.': no script without a nonce');
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|input|load)=/', $html, $slug.': no inline handlers');
            $this->assertLessThanOrEqual(62, mb_strlen($p['title']), $slug.' title fits a search result');
            $this->assertGreaterThanOrEqual(70, mb_strlen($p['description']), $slug);
            $this->assertLessThanOrEqual(155, mb_strlen($p['description']), $slug);   // docs/SEO.md
            $titles[] = $p['title'];
            $descriptions[] = $p['description'];
            $h1s[] = $p['h1'];
        }
        $this->assertCount(43, array_unique($titles));
        $this->assertCount(43, array_unique($descriptions));
        $this->assertCount(43, array_unique($h1s));
    }

    public function test_the_titles_use_the_words_people_search(): void
    {
        $this->assertSame('Letter L Tracing Worksheet for Preschool: Free Printable', TracingSheets::letterPage('l')['title']);
        $this->assertStringContainsString('Standing Line, Sleeping Line', TracingSheets::load('pre-writing-worksheets')['title']);
        $hindi = TracingSheets::load('hindi-varnamala-worksheets');
        $this->assertStringContainsString('Hindi Worksheets for Nursery, LKG, UKG', $hindi['title']);
        $this->assertStringContainsString('Varnamala', $hindi['title']);
        $this->assertStringContainsString('id="matra"', $this->get('/hindi-varnamala-worksheets/')->getContent());
        $this->assertStringContainsString('LKG, UKG and Class 1', TracingSheets::load('bengali-alphabet-worksheets')['title']);
        $this->assertStringContainsString('adult', TracingSheets::load('cutting-practice-worksheets')['lead'].implode(' ', array_column(TracingSheets::load('cutting-practice-worksheets')['guide'], 1)));
    }

    public function test_no_paragraph_is_shared_between_two_pages(): void
    {
        $seen = [];
        foreach ($this->all() as $slug => $p) {
            $this->assertGreaterThanOrEqual(5, count($p['faq']), $slug.' has its own questions');
            $this->assertLessThanOrEqual(6, count($p['faq']), $slug);
            $this->assertNotEmpty($p['guide'], $slug);
            foreach (array_unique($this->paragraphs($p)) as $text) {
                $this->assertArrayNotHasKey($text, $seen, $slug.' repeats a paragraph of '.($seen[$text] ?? '').': '.mb_substr($text, 0, 70));
                $seen[$text] = $slug;
            }
            foreach ($p['faq'] as $f) {
                $this->assertArrayNotHasKey('Q: '.$f[0], $seen, $slug.' repeats a question: '.$f[0]);
                $seen['Q: '.$f[0]] = $slug;
            }
        }
    }

    public function test_the_data_files_have_what_the_pages_need(): void
    {
        foreach (self::SETS as $slug) {
            $p = TracingSheets::load($slug);
            foreach (['title', 'description', 'h1', 'h1More', 'lead', 'teaches', 'steps', 'guideTitle', 'guide', 'faq', 'links'] as $key) {
                $this->assertNotEmpty($p[$key] ?? null, $slug.' '.$key);
            }
            $this->assertCount(6, $p['faq'], $slug);
        }
        $letters = TracingSheets::letterData();
        $this->assertSame(range('A', 'Z'), array_keys($letters));
        foreach ($letters as $U => $d) {
            foreach (['lead', 'cap', 'small', 'sound', 'words', 'trace', 'tip'] as $key) {
                $this->assertNotEmpty($d[$key] ?? null, $U.' '.$key);
            }
            $this->assertCount(6, $d['words'], $U);
            $this->assertCount(3, $d['trace'], $U);
            foreach ([...$d['words'], ...$d['trace']] as $word) {
                $this->assertMatchesRegularExpression('/^[a-z]+(-[a-z]+)?$/', $word, $U.': '.$word);
                // X is the one letter whose words mostly end with it
                $this->assertTrue(isset($d['ends']) ? str_contains($word, strtolower($U)) : str_starts_with($word, strtolower($U)), $U.': '.$word);
            }
            $this->assertSame([], array_diff($d['trace'], $d['words']), $U.' traces words from its own list');
        }
        $numbers = TracingSheets::numberData();
        $this->assertSame(range(1, 10), array_keys($numbers));
        foreach ($numbers as $n => $d) {
            foreach (['lead', 'how', 'count', 'tip'] as $key) {
                $this->assertNotEmpty($d[$key] ?? null, $n.' '.$key);
            }
        }
    }

    public function test_the_hindi_letters_are_in_the_standard_order(): void
    {
        $h = TracingSheets::hindi();
        $this->assertSame(['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ऋ', 'ए', 'ऐ', 'ओ', 'औ', 'अं', 'अः'], array_column($h['swar'], 0));
        $this->assertSame(['क', 'ख', 'ग', 'घ', 'ङ', 'च', 'छ', 'ज', 'झ', 'ञ', 'ट', 'ठ', 'ड', 'ढ', 'ण', 'त', 'थ', 'द', 'ध', 'न', 'प', 'फ', 'ब', 'भ', 'म',
            'य', 'र', 'ल', 'व', 'श', 'ष', 'स', 'ह'], array_slice(array_column($h['vyanjan'], 0), 0, 33));
        foreach (['क्ष', 'त्र', 'ज्ञ'] as $joined) {
            $this->assertContains($joined, array_column($h['vyanjan'], 0));
        }
        $this->assertSame(['', 'ा', 'ि', 'ी', 'ु', 'ू', 'े', 'ै', 'ो', 'ौ', 'ं', 'ः'], $h['barakhadi']);
        $this->assertCount(12, $h['matra']);
        foreach ($h['matra'] as $m) {
            $this->assertCount(4, $m);
            $this->assertStringContainsString($m[0] === '' ? 'क' : $m[0], 'क'.$m[3].$m[0], 'the example word carries the sign');
        }
        $script = TracingSheets::forScript('hindi-varnamala-worksheets');
        $this->assertSame(['swar', 'vyanjan', 'matra', 'barakhadi'], array_column($script['sets'], 'key'));
        $this->assertSame('font', $script['kind']);
    }

    public function test_the_bengali_sets_come_from_the_sites_own_letters(): void
    {
        foreach (['bengali-alphabet-worksheets', 'bangla-bornomala-worksheet'] as $slug) {
            $script = TracingSheets::forScript($slug);
            $sets = array_column($script['sets'], null, 'key');
            $this->assertSame(['swar', 'byanjan', 'number', 'jukta'], array_keys($sets), $slug);
            $this->assertSame(['অ', 'আ', 'ই', 'ঈ', 'উ', 'ঊ', 'ঋ', 'এ', 'ঐ', 'ও', 'ঔ'], array_column($sets['swar']['items'], 't'), $slug);
            $this->assertSame('ক', $sets['byanjan']['items'][0]['t']);
            $this->assertSame(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], array_column($sets['number']['items'], 't'), $slug);
            $this->assertCount(count(TracingSheets::JUKTA_START), $sets['jukta']['items'], $slug);
            foreach ($sets['jukta']['items'] as $j) {
                $this->assertStringContainsString($j['t'], $j['word'], 'the word shows the conjunct');
            }
        }
        // the two pages point at each other, and at the pages that already teach the letters
        $en = $this->get('/bengali-alphabet-worksheets/')->getContent();
        $bn = $this->get('/bangla-bornomala-worksheet/')->getContent();
        $this->assertStringContainsString('hreflang="bn" href="'.url('/bangla-bornomala-worksheet').'/"', $en);
        $this->assertStringContainsString('hreflang="en" href="'.url('/bengali-alphabet-worksheets').'/"', $bn);
        $this->assertStringContainsString(url('/bangla-handwriting-sheet').'/', $bn);
        $this->assertStringContainsString('lang="bn"', $bn);
    }

    public function test_every_link_a_page_gives_opens(): void
    {
        $paths = [];
        foreach ($this->all() as $p) {
            foreach ($p['links'] ?? [] as $link) {
                $paths[$link[0]] = true;
            }
        }
        $this->assertNotEmpty($paths);
        foreach (array_keys($paths) as $path) {
            $this->assertStringStartsWith('/', $path);
            $this->get(rtrim($path, '/').'/')->assertOk();   // the view writes each through Url::to(), with the slash
        }
    }

    public function test_the_catalogue_lists_every_page_and_each_opens(): void
    {
        $pages = TracingSheets::pages();
        $this->assertSame(TracingSheets::reservedSlugs(), array_column($pages, 'slug'));
        foreach ($pages as $page) {
            foreach (['slug', 'title', 'blurb', 'group', 'ages', 'country', 'thumb'] as $key) {
                $this->assertNotEmpty($page[$key] ?? null, ($page['slug'] ?? '?').' '.$key);
            }
            $this->assertStringStartsWith('<svg', $page['thumb']);
            $this->assertStringNotContainsString('<script', $page['thumb']);
            $this->get('/'.$page['slug'].'/')->assertOk();
        }
    }

    public function test_the_pages_are_in_the_sitemap_once(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (TracingSheets::reservedSlugs() as $slug) {
            $this->assertSame(1, substr_count($xml, '<loc>'.url('/'.$slug).'/</loc>'), $slug.' in the sitemap, once');
        }
        $this->assertSame(array_map(fn ($s) => url('/'.$s).'/', TracingSheets::reservedSlugs()), TracingSheets::sitemapUrls());
    }

    public function test_a_piece_cannot_take_a_sheets_address(): void
    {
        foreach (['alphabet-tracing-worksheets', 'letter-m-tracing-worksheet', 'number-4-worksheet', 'bangla-bornomala-worksheet'] as $slug) {
            $post = Post::create(['title' => 'W', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>']);
            $this->assertSame($slug.'-2', $post->slug);
        }
        // and no sheet's address is one another page already owns
        $this->assertSame([], array_values(array_intersect(TracingSheets::reservedSlugs(), [...Printables::reservedSlugs(), ...Tools::reservedSlugs(), ...ActivityPacks::reservedSlugs()])));
    }

    public function test_no_brand_or_character_name_and_no_claim_of_a_file_to_download(): void
    {
        foreach ($this->all() as $slug => $p) {
            $text = json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            foreach (self::FORBIDDEN as $name) {
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($name, '/').'\b/i', $text, $slug.' names '.$name);
            }
            $this->assertDoesNotMatchRegularExpression('/download(able)? (a |the )?pdf|pdf download/i', $text, $slug.' promises a PDF file');
            $this->assertDoesNotMatchRegularExpression('/\[[A-Z ]{3,}\]|lorem|TODO/', $text, $slug.' has a placeholder');
            $this->assertDoesNotMatchRegularExpression('/\d+ ?%|studies show|research shows|experts say/i', implode(' ', $this->paragraphs($p)), $slug.' gives a figure or a claim nobody checked');
        }
        // the English pages for the USA use its spelling
        foreach (['alphabet-tracing-worksheets', 'number-tracing-worksheets', 'cutting-practice-worksheets'] as $slug) {
            $this->assertDoesNotMatchRegularExpression('/\b(colour|favourite|practise|centre)\b/i', json_encode(TracingSheets::load($slug)), $slug);
        }
    }

    public function test_the_drawing_rules_pass(): void
    {
        $node = (new ExecutableFinder)->find('node');
        if (! $node) {
            $this->markTestSkipped('node is not installed here');
        }
        $file = tempnam(sys_get_temp_dir(), 'trace');
        file_put_contents($file, json_encode([
            'words' => array_merge(...array_values(array_map(fn ($d) => $d['trace'], TracingSheets::letterData()))),
            'patterns' => [...array_keys(TracingSheets::PATTERNS), ...array_keys(TracingSheets::CUTS)],
        ]));
        $p = new Process([$node, base_path('tests/js/trace.check.mjs'), $file], base_path());
        $p->run();
        @unlink($file);
        $this->assertSame('ok', trim($p->getOutput()), $p->getOutput().$p->getErrorOutput());
    }
}
