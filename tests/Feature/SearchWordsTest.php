<?php

namespace Tests\Feature;

use App\Support\Url;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Owner, 2026-11-28: people search in many ways ("golpo lekhar website", "bengali khela", "dharabahik"…) and Hatpakha
 * should come up. The hub pages carry the words people type, in Bengali and in Latin letters (D332).
 */
class SearchWordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_for_writers_who_search_is_public_and_listed(): void
    {
        $page = $this->get('/golpo-kobita-likhun/')->assertOk()
            ->assertSee('<link rel="canonical" href="'.Url::to('/golpo-kobita-likhun').'">', false)
            ->assertSee('গল্প ও কবিতা লেখার ওয়েবসাইট', false)->assertSee('Golpo Kobita Lekha', false)
            ->assertSee('data-facts', false)->assertSee(Url::to('/submit'), false)->assertSee('ISSN 2321-3035');
        $this->assertStringNotContainsString('noindex', (string) $page->headers->get('X-Robots-Tag'));
        $this->get('/golpo-kobita-likhun')->assertRedirect(Url::to('/golpo-kobita-likhun'));
        $this->get('/sitemap-pages.xml')->assertOk()->assertSee(Url::to('/golpo-kobita-likhun'), false);
        $this->get('/')->assertSee(Url::to('/golpo-kobita-likhun'), false);   // in the menu
    }

    public function test_hub_titles_carry_the_words_people_search_for(): void
    {
        foreach ([
            '/khela/aaj/' => 'Bengali Games', '/khela/' => 'Bangla Word Game', '/khela/dhadha/' => 'Bangla Dhadha',
            '/khela/shobdojobdo/' => 'Shobdojobdo', '/khela/banan/' => 'বাংলা বানান খেলা', '/khela/probad/' => 'Probad',
            '/khela/akshorjal/' => 'Word Search', '/khela/ek-shobde/' => 'বাক্য সংকোচন',
        ] as $path => $word) {
            $title = (string) str($this->get($path)->assertOk()->getContent())->between('<title>', '</title>');
            $this->assertStringContainsString($word, $title, $path);
        }
    }

    /** Owner, 2026-11-29: one page with everything Hatpakha offers, for writers, readers and families (D336). */
    public function test_the_features_page_lists_what_is_live_and_links_to_it(): void
    {
        $this->makePost(['slug' => 'ek', 'title' => 'এক']);
        $page = $this->get('/hatpakhay-ki-ache/')->assertOk()
            ->assertSee('<link rel="canonical" href="'.Url::to('/hatpakhay-ki-ache').'">', false)
            ->assertSee('id="writer"', false)->assertSee('id="reader"', false)->assertSee('id="family"', false)->assertSee('id="khela"', false)
            ->assertSee(Url::to('/submit'), false)->assertSee(Url::to('/khela/aaj'), false)->assertSee(Url::to('/janun/learn-bengali'), false)
            ->assertDontSee('০ জন লেখক');   // a count that is not there is not shown
        $this->assertStringNotContainsString('noindex', (string) $page->headers->get('X-Robots-Tag'));
        $this->get('/sitemap-pages.xml')->assertSee(Url::to('/hatpakhay-ki-ache'), false);
        $this->get('/')->assertSee(Url::to('/hatpakhay-ki-ache'), false);   // in the footer
        $this->get('/golpo-kobita-likhun/')->assertSee(Url::to('/hatpakhay-ki-ache'), false);   // and from the writer page
        \App\Models\Page::create(['slug' => 'about-hatpakha', 'title' => 'হাতপাখার কথা', 'body_html' => '<p>আমাদের কথা</p>', 'status' => 'published']);
        $this->get('/about-hatpakha/')->assertOk()->assertSee(Url::to('/hatpakhay-ki-ache'), false);   // and from the about page, in code

        // SEO review: the brand query in the title, a description within 155 letters, the breadcrumb shown as in JSON-LD
        $html = (string) $page->getContent();
        $title = (string) str($html)->between('<title>', '</title>');
        $this->assertStringContainsString('হাতপাখায় কী কী আছে', html_entity_decode($title));
        preg_match('~<meta name="description" content="([^"]+)"~', $html, $m);
        $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($m[1] ?? str_repeat('x', 200))));
        $this->assertStringContainsString('BreadcrumbList', $html);
        $page->assertSee('aria-current="page"', false);

        // every link on the cards, tiles and games opens (nothing promised that is not there)
        preg_match_all('~href="'.preg_quote(Url::to('/'), '~').'([^"#]*)"~', (string) str($html)->between('<main', '</main>'), $links);
        foreach (array_unique($links[1]) as $path) {
            if (in_array(trim($path, '/'), ['submit'], true)) {
                continue;   // asks to sign in first
            }
            $code = $this->get('/'.$path)->getStatusCode();
            $this->assertContains($code, [200, 301, 302], '/'.$path.' gives '.$code);
        }
        foreach (['/khela/dhadha/', '/khela/shobdojobdo/', '/khela/akshorjal/', '/khela/quiz/', '/janun/learn-bengali/', '/dharabahik/'] as $p) {
            $page->assertSee(Url::to($p), false);
        }

        // the newer parts (owner, 2026-12-11): tools, the calendar, জেনে রাখুন and English, each with its hub and a few named pages
        $page->assertSee('id="tools"', false)->assertSee('id="calendar"', false)->assertSee('id="janun"', false)->assertSee('id="english"', false)
            ->assertSee('<section id="english" lang="en"', false);
        foreach (['/tools/', '/bangla-typing/', '/bijoy-converter/', '/unicode-to-bijoy/', '/bangla-text-on-photo/', '/bangla-invitation-card/',
            '/bangla-age-calculator/', '/bangla-calendar-pdf/', '/janun/bangla-calendar/', '/bangla-date-converter/', '/janun/',
            '/janun/learn-bengali/english/', '/your-name-in-bengali/', '/classic-poems-and-stories/', '/free-printables/',
            '/notun-lekha/', '/sonkolon/', '/khela/lorai/', '/khela/dol/'] as $p) {
            $page->assertSee(Url::to($p), false);
        }
        // pages that answer 404 until their checked content is live are not linked before then (nothing promised that is not there)
        $main = (string) str($html)->between('<main', '</main>');   // the page's own body (the menus have their own rules)
        foreach (['/janun/greetings/', '/janun/names/', '/janun/puja/pujor-somoy/', '/festivals/', '/bengali-baby-names/', '/category/english/'] as $p) {
            $this->assertStringNotContainsString('"'.Url::to($p).'"', $main, $p);
        }
        $this->assertStringNotContainsString(Url::to('/bangla-biodata'), $main);   // removed (D381)
    }

    public function test_the_features_page_links_the_english_section_once_it_has_a_piece(): void
    {
        $english = \App\Models\Section::firstOrCreate(['slug' => 'english'], ['name_bn' => 'English', 'name_en' => 'English', 'format' => 'prose', 'is_active' => true]);
        $this->makePost(['slug' => 'river-song', 'title' => 'River Song', 'section_id' => $english->id]);
        $this->get('/category/english/')->assertOk();
        $this->get('/hatpakhay-ki-ache/')->assertOk()->assertSee('<a href="'.Url::to('/category/english').'"', false);
    }
}
