<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Url;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D422 (owner): /lekhoker-pata/ and /author-profile/ explain the free writer's page, in Bengali and English. */
class WriterPageGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_pages_are_public_indexed_linked_to_each_other_and_in_the_sitemap(): void
    {
        $bn = Url::to('/lekhoker-pata');
        $en = Url::to('/author-profile');
        $page = $this->get('/lekhoker-pata/')->assertOk()
            ->assertSee('<link rel="canonical" href="'.$bn.'">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="'.$en.'">', false)
            ->assertSee('বিনামূল্যে')->assertSee('লেখকের ঘর')->assertSee(Url::to('/submit'), false)->assertSee('data-facts', false);
        $this->assertStringNotContainsString('noindex', (string) $page->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('লেখকের পাতা', (string) str($page->getContent())->between('<title>', '</title>'));

        $page = $this->get('/author-profile/')->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('<link rel="canonical" href="'.$en.'">', false)
            ->assertSee('<link rel="alternate" hreflang="bn" href="'.$bn.'">', false)
            ->assertSee('Free')->assertSee(Url::to('/submit'), false);
        $this->assertStringContainsString('Author Profile', (string) str($page->getContent())->between('<title>', '</title>'));

        $this->get('/lekhoker-pata')->assertRedirect($bn);
        $this->get('/author-profile')->assertRedirect($en);
        $this->get('/sitemap-pages.xml')->assertOk()->assertSee($bn, false)->assertSee($en, false);
    }

    public function test_no_writer_is_shown_unless_their_page_is_really_filled_in(): void
    {
        $this->get('/lekhoker-pata/')->assertOk()->assertDontSee('data-examples', false);
    }

    public function test_a_piece_cannot_take_either_address(): void
    {
        foreach (['lekhoker-pata', 'author-profile'] as $slug) {
            $this->assertSame($slug.'-2', Post::create(['title' => 'x', 'slug' => $slug, 'status' => 'draft', 'body_html' => '<p>x</p>'])->slug);
        }
    }

    /** D448: the sample addresses printed on the two guide pages open a sample page, not "not found". */
    public function test_the_sample_address_shows_a_sample_page_and_real_writers_still_redirect(): void
    {
        $page = $this->get('/@'.rawurlencode('আপনার-নাম').'/')->assertOk()
            ->assertSee('data-writer-demo', false)->assertSee('এই ঠিকানাটি আপনার হতে পারে')
            ->assertSee(Url::to('/submit'), false)->assertSee(Url::to('/lekhoker-pata'), false);
        $this->assertStringContainsString('noindex', $page->getContent().$page->headers->get('X-Robots-Tag'));
        $this->get('/@your-name')->assertOk()->assertSee('This address can be yours')->assertSee(Url::to('/author-profile'), false);
        $this->get('/@nobody-here')->assertNotFound();
        $this->get('/sitemap-pages.xml')->assertOk()->assertDontSee('/@', false);
    }
}
