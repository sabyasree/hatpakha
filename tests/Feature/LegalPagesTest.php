<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sign-up, two-step sign-in, settings and the footer link to these pages by address (QA review, 2026-11-24). Their
 * texts ship with the code (database/content/pages) and are loaded by `hatpakha:import-wp --pages`; a missing one
 * would be a link to nothing on a fresh copy.
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_linked_pages_ship_with_the_code(): void
    {
        foreach (['privacy-policy', 'terms-conditions', 'contact-us', 'about-hatpakha'] as $slug) {
            $file = base_path('database/content/pages/'.$slug.'.html');
            $this->assertFileExists($file, $slug);
            $this->assertGreaterThan(200, strlen((string) file_get_contents($file)), $slug.' has real text');
        }
    }

    /** D398 (owner, 2026-12-09): images people upload are their responsibility; a copyright problem means removal at once. */
    public function test_both_pages_say_who_answers_for_images(): void
    {
        // D400: the privacy policy's wording of the same rule, as the owner approved it.
        foreach (['privacy-policy' => ['ছবি ও স্বত্বাধিকার', 'দায় যিনি ছবিটি দিয়েছেন তাঁর', 'আগে না জানিয়েই', 'সেগুলোর দায় হাতপাখার'],
            'terms-conditions' => ['ছবি ও কপিরাইট', 'হাতপাখা সেই দায় নেয় না', 'আগে না জানিয়েই', 'শুধু সেগুলোর দায় হাতপাখার']] as $slug => $musts) {
            $html = (string) file_get_contents(base_path('database/content/pages/'.$slug.'.html'));
            foreach ($musts as $must) {
                $this->assertStringContainsString($must, $html, $slug);
            }
        }
    }

    public function test_a_page_edited_in_the_desk_gets_the_section_and_keeps_its_words(): void
    {
        // The terms still carry D398's section (the privacy policy was rewritten in D400).
        Page::where('slug', 'terms-conditions')->delete();
        $page = Page::create(['slug' => 'terms-conditions', 'title' => 'শর্তাবলি', 'status' => 'published',
            'body_html' => '<p>নিজের লেখা কথা।</p><h2>৯. দায়সীমা</h2><p>কারও দায় নয়।</p>']);
        $page->forceFill(['edited_in_desk_at' => now()])->save();
        (require base_path('database/migrations/2026_12_09_000100_pages_images_copyright.php'))->up();
        $html = (string) $page->fresh()->body_html;
        $this->assertStringContainsString('নিজের লেখা কথা।', $html, 'The desk edit is kept');
        $this->assertLessThan(strpos($html, 'দায়সীমা'), strpos($html, 'ছবি ও কপিরাইট'), 'Added before the heading');
        (require base_path('database/migrations/2026_12_09_000100_pages_images_copyright.php'))->up();
        $this->assertSame(1, substr_count((string) $page->fresh()->body_html, 'ছবি ও কপিরাইট'), 'Never twice');
    }
}
