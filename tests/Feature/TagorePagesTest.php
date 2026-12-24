<?php

namespace Tests\Feature;

use App\Support\Gitanjali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The Gitanjali study pages (/tagore/gitanjali/): exact text, English pages, SEO basics. The text is checked against a
 * saved copy of Project Gutenberg eBook #7164 (poems only, no licence), never the network.
 */
class TagorePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array<int,string> poem number => text, from the fixture */
    private static function book(): array
    {
        $text = file_get_contents(base_path('tests/fixtures/gitanjali.txt'));
        $parts = preg_split('/^(\d+)\.$/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $poems = [];
        for ($i = 1; $i < count($parts); $i += 2) {
            $poems[(int) $parts[$i]] = trim($parts[$i + 1], "\n");
        }

        return $poems;
    }

    private static function flat(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    public function test_the_fixture_is_the_whole_book_and_nothing_else(): void
    {
        $text = file_get_contents(base_path('tests/fixtures/gitanjali.txt'));
        $this->assertStringNotContainsString('Gutenberg', $text, 'no licence header or footer');
        $this->assertStringNotContainsString("\r", $text);
        $this->assertSame(range(1, Gitanjali::IN_BOOK), array_keys(self::book()));
    }

    public function test_every_poem_matches_the_book_letter_for_letter(): void
    {
        $book = self::book();
        $this->assertCount(12, Gitanjali::POEMS);
        foreach ([35, 11, 36, 57, 69, 1, 63, 103] as $n) {
            $this->assertArrayHasKey($n, Gitanjali::POEMS, 'poem '.$n.' has a page');
        }
        foreach (Gitanjali::POEMS as $n => $p) {
            $this->assertSame($book[$n], $p['text'], 'poem '.$n.' differs from the book');
            $this->assertStringStartsWith(self::flat($p['first']), self::flat($p['text']), 'poem '.$n.': first line');
            foreach ($p['lines'] as [$line]) {
                $this->assertStringContainsString(self::flat($line), self::flat($p['text']), 'poem '.$n.': a quoted line is not in the poem');
            }
            $this->assertSame(\Illuminate\Support\Str::slug(self::flat($p['name'])), $p['slug'], 'poem '.$n.': slug from the first line');
            $this->assertGreaterThanOrEqual(5, count($p['qa']));
            $this->assertLessThanOrEqual(8, count($p['qa']));
        }
    }

    public function test_the_pages_show_the_exact_poem_in_english(): void
    {
        foreach (Gitanjali::POEMS as $n => $p) {
            $html = $this->get(Gitanjali::url($p['slug']))->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="en"', $html);
            preg_match('/<div[^>]*data-poem>(.*?)<\/div>/s', $html, $m);
            $shown = html_entity_decode(strip_tags($m[1] ?? ''), ENT_QUOTES | ENT_HTML5);
            $this->assertSame(self::flat(self::book()[$n]), self::flat($shown), 'poem '.$n.' as shown');
        }
        $this->assertStringContainsString('<html lang="en"', $this->get(Gitanjali::url())->assertOk()->getContent());
    }

    public function test_titles_canonicals_and_faq(): void
    {
        foreach (array_merge([null], Gitanjali::slugs()) as $slug) {
            $url = Gitanjali::url($slug);
            $this->assertStringEndsWith('/', $url);
            $html = $this->get($url)->assertOk()->getContent();
            preg_match('/<title>(.*?)<\/title>/s', $html, $t);
            $title = html_entity_decode($t[1], ENT_QUOTES | ENT_HTML5);
            $this->assertStringNotContainsString('হাতপাখা', $title);   // D482: an English page says the name in English, within 60 characters
            $this->assertLessThanOrEqual(60, mb_strlen($title), $title);
            $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html);
            if ($slug) {
                $this->assertStringContainsString('"@type":"FAQPage"', $html);
                $n = Gitanjali::number($slug);
                $this->assertStringContainsString(json_encode(Gitanjali::POEMS[$n]['qa'][0][0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html, 'the FAQ data is the questions on the page');
            }
        }
        $this->assertSame('Where the Mind is Without Fear: Summary & Meaning', Gitanjali::title(35));
    }

    public function test_hub_lists_every_poem_and_pages_link_in_order(): void
    {
        $hub = $this->get('/tagore/gitanjali/')->assertOk();
        foreach (Gitanjali::POEMS as $p) {
            $hub->assertSee(Gitanjali::url($p['slug']), false)->assertSee($p['first']);
        }
        $hub->assertSee('W. B. Yeats')->assertSee('India Society')->assertSee('1913');
        $this->get(Gitanjali::url('where-the-mind-is-without-fear'))->assertOk()
            ->assertSee(Gitanjali::url('leave-this-chanting-and-singing'), false)->assertSee(Gitanjali::url('this-is-my-prayer-to-thee'), false)->assertSee(Gitanjali::url(), false);
        $this->get(Gitanjali::url('in-one-salutation-to-thee'))->assertOk()->assertDontSee('rel="next"', false);
    }

    public function test_unknown_slug_and_missing_slash(): void
    {
        $this->get('/tagore/gitanjali/no-such-poem/')->assertNotFound();
        $this->get('/tagore/gitanjali/where-the-mind-is-without-fear')->assertStatus(301)->assertRedirect(Gitanjali::url('where-the-mind-is-without-fear'));
    }

    public function test_a_piece_cannot_take_tagore(): void
    {
        $post = $this->makePost(['slug' => 'tagore']);
        $this->assertSame('tagore-2', $post->fresh()->slug);
    }

    public function test_the_pages_are_in_the_sitemap_and_ads_stay_off_the_poem(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (array_merge([null], Gitanjali::slugs()) as $slug) {
            $this->assertStringContainsString('<loc>'.Gitanjali::url($slug).'</loc>', $xml);
        }
        config(['services.adsense.slots' => ['english' => '9', 'sidebar' => '5'], 'services.adsense.force' => true]);
        $html = $this->get(Gitanjali::url('where-the-mind-is-without-fear'))->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'data-ad-slot="9"'));
        $this->assertGreaterThan(strpos($html, 'id="summary"'), strpos($html, 'data-ad-slot="9"'), 'the first ad comes after the poem and its summary');
    }
}
