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
    }
}
