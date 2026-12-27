<?php

namespace Tests\Feature;

use App\Support\ActivityPacks;
use App\Support\SheetPictures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D527: a page whose sheets are drawn in the browser shows each kind of sheet as a picture, and tells image search of it. */
class SheetPicturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_planned_page_has_its_pictures_and_no_picture_is_left_over(): void
    {
        $used = [];
        foreach (SheetPictures::plan() as $slug => $how) {
            $pics = SheetPictures::for($slug);
            $this->assertNotEmpty($pics, $slug.': run scripts/make-sheet-pictures.cjs');
            if (isset($how['sheets'])) {
                $this->assertSame(array_keys($how['sheets']), array_keys($pics), $slug);
            } else {
                $this->assertLessThanOrEqual($how['max'], count($pics), $slug);
            }
            $this->assertSame(count($pics), count(array_unique(array_column($pics, 3))), $slug.': two pictures with one label');
            foreach ($pics as $key => [, $w, $h, $label]) {
                $this->assertGreaterThan(300, min($w, $h), $slug);
                $this->assertGreaterThan(3, mb_strlen($label), $slug.': '.$label);
                $this->assertDoesNotMatchRegularExpression('/[<>]|^\d+ The /', $label, $slug);
                $file = public_path(SheetPictures::DIR.'/'.$slug.'-'.$key.'.png');
                $this->assertLessThan(80 * 1024, filesize($file), basename($file).' is too heavy');
                $used[] = basename($file);
            }
        }
        $this->assertEqualsCanonicalizing($used, array_map('basename', glob(public_path(SheetPictures::DIR.'/*.png'))));
    }

    public function test_the_pages_show_them_and_the_sitemap_names_them(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
        foreach (['addition-worksheets', 'reward-chart-printable', 'letter-m-tracing-worksheet', 'dot-to-dot-printables', 'roll-and-cover-printables', 'printable-mazes', 'color-by-number'] as $slug) {
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'data-sheet-gallery'), $slug);
            $this->assertStringNotContainsString('data-kids-preview', $html, $slug.': the one-picture preview gives way to the gallery');
            foreach (SheetPictures::for($slug) as [$src, $w, $h, $label]) {
                $this->assertStringContainsString('<img src="'.$src.'" width="'.$w.'" height="'.$h.'" loading="lazy"', $html, $slug);
                $this->assertStringContainsString('<figcaption>'.e($label).'</figcaption>', $html, $slug);
                $this->assertStringContainsString('<image:loc>'.$src.'</image:loc>', $xml, $slug);
            }
        }
        // a page whose choices look alike keeps its one picture
        $this->get('/chore-chart-printable/')->assertOk()->assertSee('data-kids-preview', false)->assertDontSee('data-sheet-gallery', false);
    }

    public function test_a_pack_shows_each_sheet_beside_its_words_with_a_button_for_that_one(): void
    {
        $xml = $this->get('/sitemap-pages.xml')->getContent();
        foreach (ActivityPacks::slugs() as $slug) {
            $html = $this->get('/'.$slug.'/')->assertOk()->getContent();
            foreach (SheetPictures::for($slug) as $key => [$src]) {
                $this->assertSame(1, substr_count($html, '<img src="'.$src.'"'), $slug.' '.$key);
                $this->assertSame(1, substr_count($html, 'data-pk-only="'.$key.'"'), $slug.' '.$key);
                $this->assertStringContainsString('<image:loc>'.$src.'</image:loc>', $xml, $slug.' '.$key);
            }
        }
    }
}
