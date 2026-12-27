<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Issue;
use App\Models\User;
use App\Support\IssueBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D68: an issue as a book: reader view, EPUB for Google Play Books, print page for editors. */
class IssueBookTest extends TestCase
{
    use RefreshDatabase;

    private function issue(): Issue
    {
        $issue = Issue::create(['slug' => '2026-11', 'title' => 'হেমন্ত সংখ্যা', 'status' => 'published', 'published_at' => now(), 'editor_note' => 'হেমন্তের শুভেচ্ছা।']);
        $this->makePost(['status' => 'published', 'slug' => 'a', 'title' => 'নবান্ন', 'issue_id' => $issue->id, 'published_at' => now()->subDay(),
            'body_html' => '<p>ধানের গন্ধ<br>উঠোন জুড়ে</p><p><img src="/x.jpg"></p><script>alert(1)</script>']);

        return $issue;
    }

    public function test_reader_book_view_is_noindex_and_linked_from_the_issue(): void
    {
        $issue = $this->issue();
        $this->get('/sonkha/2026-11/')->assertSee('পত্রিকা খুলুন');   // 2026-11-12: the magazine
        $this->get('/sonkha/2026-11/boi/')->assertOk()->assertSee('নবান্ন')->assertSee('সূচি')->assertSee('noindex', false)->assertDontSee('alert(1)', false)
            ->assertSee('প্রকাশক: Hatpakha Publications');   // D524
    }

    public function test_epub_is_valid_and_carries_the_bengali_font(): void
    {
        $path = IssueBook::epub($this->issue());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $this->assertSame('mimetype', $zip->getNameIndex(0), 'mimetype must come first');
        $this->assertSame('application/epub+zip', $zip->getFromName('mimetype'));
        $this->assertNotFalse($zip->locateName('OEBPS/fonts/NotoSerifBengali-Regular.ttf'));
        $opf = $zip->getFromName('OEBPS/content.opf');
        $this->assertStringContainsString('<dc:language>bn</dc:language>', $opf);
        // D524: the e-book names its publisher, in its data and on its title page
        $this->assertStringContainsString('<dc:publisher>Hatpakha Publications</dc:publisher>', $opf);
        $this->assertStringContainsString('প্রকাশক: Hatpakha Publications', $zip->getFromName('OEBPS/title.xhtml'));
        $chapter = $zip->getFromName('OEBPS/c1.xhtml');
        $this->assertStringContainsString('নবান্ন', $chapter);
        $this->assertStringNotContainsString('<img', $chapter);
        $this->assertStringNotContainsString('<script', $chapter);
        $this->assertNotFalse(simplexml_load_string($chapter), 'Chapters are well-formed XHTML');
        $zip->close();
        @unlink($path);
    }

    /** D530 (owner: Google Play Books refused the e-book because of a WebP picture). */
    public function test_the_epub_holds_only_pictures_a_store_takes(): void
    {
        $dir = public_path('media/test-epub');
        @mkdir($dir, 0775, true);
        $img = imagecreatetruecolor(60, 80);
        imagefill($img, 0, 0, imagecolorallocate($img, 45, 170, 226));
        imagewebp($img, $dir.'/cover.webp');
        imagewebp($img, $dir.'/named-wrong.jpg');   // a WebP with a JPEG's name
        imagepng($img, $dir.'/plain.png');
        $cut = imagecreatetruecolor(60, 80);
        imagealphablending($cut, false);
        imagesavealpha($cut, true);
        imagefill($cut, 0, 0, imagecolorallocatealpha($cut, 0, 0, 0, 127));
        imagewebp($cut, $dir.'/clear.webp');
        file_put_contents($dir.'/broken.webp', 'not a picture');
        try {
            $issue = $this->issue();
            $issue->forceFill(['cover_path' => '/media/test-epub/cover.webp'])->save();
            $this->makePost(['status' => 'published', 'slug' => 'b', 'title' => 'ছবির লেখা', 'issue_id' => $issue->id, 'published_at' => now()->subDay(),
                'body_html' => collect(['named-wrong.jpg', 'plain.png', 'clear.webp', 'broken.webp', 'missing.jpg'])->map(fn ($f) => '<p>আগে</p><p><img src="/media/test-epub/'.$f.'" alt="ছবি"></p>')->implode('')]);
            $path = IssueBook::epub($issue->fresh());
            $zip = new \ZipArchive();
            $zip->open($path);
            $opf = $zip->getFromName('OEBPS/content.opf');
            $this->assertStringNotContainsStringIgnoringCase('webp', $opf);
            $this->assertStringContainsString('images/cover.jpg', $opf);
            $kinds = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $this->assertStringEndsNotWith('.webp', $name);
                if (preg_match('/\.(jpg|png|gif)$/', $name)) {
                    $mime = getimagesizefromstring($zip->getFromIndex($i))['mime'];
                    $this->assertContains($mime, ['image/jpeg', 'image/png', 'image/gif'], $name);
                    $this->assertStringContainsString('href="'.substr($name, 6).'" media-type="'.$mime.'"', $opf, 'the list names the real kind');
                    $kinds[] = $mime;
                }
                if (str_ends_with($name, '.xhtml')) {
                    $this->assertStringNotContainsString('src=""', $zip->getFromIndex($i), $name);
                }
            }
            $this->assertContains('image/jpeg', $kinds);
            $zip->close();
            @unlink($path);
            $this->assertSame('png', IssueBook::storePicture($dir.'/clear.webp')[1], 'a see-through picture stays see-through');
            $this->assertSame('jpg', IssueBook::storePicture($dir.'/named-wrong.jpg')[1]);
            $this->assertNull(IssueBook::storePicture($dir.'/broken.webp'));
        } finally {
            array_map('unlink', glob($dir.'/*'));
            @rmdir($dir);
        }
    }

    /** D530 (owner: "for chapa there was cover and interior both option, i need third option with all together"). */
    public function test_the_print_page_has_a_third_file_with_everything(): void
    {
        $js = file_get_contents(public_path('js/hp-print.js'));
        $this->assertStringContainsString("'pr-only-all'", $js);
        $this->assertStringContainsString('সব একসঙ্গে', $js);
        $css = file_get_contents(resource_path('views/issue-magazine.blade.php'));
        $this->assertStringContainsString('.pr-whole, .pr-pothi { display: none !important; }', $css, 'the two printer files stay without the extra cover pages');
        $this->assertStringContainsString('.pr-only-all .pr-whole { display: block !important; }', $css);
    }

    /** D531: Send2Print's cover (A5, stapled, 3 mm bleed) is 302 × 216 mm by their own calculator; Pothi's stays 12.06 × 8.67 in. */
    public function test_the_print_page_has_a_cover_for_each_printer(): void
    {
        $css = file_get_contents(resource_path('views/issue-magazine.blade.php'));
        $this->assertStringContainsString('@page covers2p { size: 302mm 216mm; margin: 0; }', $css);
        $this->assertStringContainsString('@page cover { size: 12.06in 8.67in; margin: 0; }', $css);
        $this->assertStringContainsString('.pr-only-pothi .pr-pothi { display: block !important; }', $css);
        $js = file_get_contents(public_path('js/hp-print.js'));
        foreach (["'pr-only-cover'", "'pr-only-pothi'", "'s2p'"] as $part) {
            $this->assertStringContainsString($part, $js);
        }
    }

    public function test_print_page_is_for_editors_only(): void
    {
        $issue = $this->issue();
        $this->get('/issue-print/'.$issue->id.'/')->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => Role::Writer]))->get('/issue-print/'.$issue->id.'/')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => Role::Editor]))->get('/issue-print/'.$issue->id.'/')->assertOk()
            ->assertSee('Save as PDF')->assertSee('নবান্ন');   // D402: an issue before December keeps its print page
    }

    /** D402: from December 2026 an issue holds real writers' pieces and the desk's editorial only; older issues are left as they are. */
    public function test_from_december_an_issue_holds_real_writers_and_prints_as_a_magazine(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-10 10:00:00');
        $desk = \App\Models\Author::create(['slug' => 'desk', 'display_name' => 'হাতপাখা ডেস্ক', 'is_desk' => true]);
        $editorialSec = \App\Models\Section::firstOrCreate(['slug' => 'editorial'], ['name_bn' => 'সম্পাদকীয়']);
        foreach (['2026-11' => 'হেমন্ত', '2026-12' => 'শীত'] as $slug => $name) {
            $issue = Issue::create(['slug' => $slug, 'title' => $name.' সংখ্যা', 'status' => 'published', 'published_at' => '2026-12-01 03:30:00']);
            $this->makePost(['slug' => 'real-'.$slug, 'title' => $name.'ের কবিতা', 'issue_id' => $issue->id, 'published_at' => '2026-11-20 03:30:00']);
            $this->makePost(['slug' => 'desk-'.$slug, 'title' => $name.'ের ডেস্ক-গল্প', 'issue_id' => $issue->id, 'published_at' => '2026-11-21 03:30:00'], $desk);
            $ed = $this->makePost(['slug' => 'ed-'.$slug, 'title' => $name.'ের সম্পাদকীয়', 'issue_id' => $issue->id, 'section_id' => $editorialSec->id, 'published_at' => '2026-11-22 03:30:00'], $desk);
            $issue->forceFill(['editorial_post_id' => $ed->id])->save();
        }
        $nov = Issue::where('slug', '2026-11')->first();
        $dec = Issue::where('slug', '2026-12')->first();
        $this->assertFalse($nov->writersOnly());
        $this->assertTrue($dec->writersOnly());
        $this->assertSame(['হেমন্তের সম্পাদকীয়', 'হেমন্তের কবিতা', 'হেমন্তের ডেস্ক-গল্প'], IssueBook::pieces($nov)->pluck('title')->all(), 'older issues keep their pieces');
        $this->assertSame(['শীতের সম্পাদকীয়', 'শীতের কবিতা'], IssueBook::pieces($dec)->pluck('title')->all());
        $this->get('/sonkha/2026-12/')->assertOk()->assertSee('শীতের কবিতা')->assertDontSee('শীতের ডেস্ক-গল্প');
        $this->get('/sonkha/2026-11/')->assertOk()->assertSee('হেমন্তের ডেস্ক-গল্প');

        // The printer's magazine: A5 pages laid out by hp-print.js, static fonts, title page, imprint, contents, notices
        $editor = User::factory()->create(['role' => Role::Editor]);
        $this->actingAs($editor)->get('/issue-print/'.$dec->id.'/')->assertOk()
            ->assertSee('js/hp-print.js', false)->assertSee('fonts/print/fonts.css', false)->assertSee('data-max="'.IssueBook::PRINT_PAGES.'"', false)
            ->assertSee('শীতের কবিতা')->assertSee('শীতের সম্পাদকীয়')->assertDontSee('শীতের ডেস্ক-গল্প')
            ->assertSee('সূচি')->assertSee('ISSN 2321-3035')->assertSee('রোজের খেলা আর পত্রিকার কুইজ')->assertSee('hatpakha.com/submit')
            ->assertSee('page: cover', false)->assertSee('মুদ্রক ও মুদ্রণের স্থান')   // the cover spread with bleed; the imprint asks for its missing facts
            ->assertSee('মাসিক পত্রিকা')->assertSee('editor@hatpakha.com')->assertDontSee('মূল্য ₹');
        // set in the desk, the imprint and the price are printed and the warning goes
        \App\Support\PrintInfo::save(['editor' => 'সম্পাদক নাম', 'publisher' => 'প্রকাশক নাম', 'printer' => 'মুদ্রক নাম', 'contact' => '']);
        $dec->forceFill(['print_price' => 60])->save();   // each issue its own price
        $this->actingAs($editor)->get('/issue-print/'.$dec->id.'/')->assertOk()->assertSee('সম্পাদক: সম্পাদক নাম')->assertSee('মুদ্রক: মুদ্রক নাম')
            ->assertSee('মূল্য ₹৬০')->assertSee('editor@hatpakha.com')->assertDontSee('মুদ্রক ও মুদ্রণের স্থান');
        $this->actingAs($editor)->get('/issue-print/'.$nov->id.'/')->assertOk()->assertSee('Save as PDF')->assertSee('হেমন্তের ডেস্ক-গল্প');
    }

    /** D402: the issue planner never offers desk pieces, and the owner can change single pieces of an issue. */
    public function test_pieces_of_an_issue_can_be_changed_one_by_one(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-10 10:00:00');
        $owner = User::factory()->create(['role' => Role::Admin]);
        $desk = \App\Models\Author::create(['slug' => 'desk', 'display_name' => 'হাতপাখা ডেস্ক', 'is_desk' => true]);
        $a = $this->makePost(['slug' => 'a1', 'title' => 'প্রথম']);
        $b = $this->makePost(['slug' => 'b1', 'title' => 'দ্বিতীয়']);
        $c = $this->makePost(['slug' => 'c1', 'title' => 'তৃতীয়']);
        $d = $this->makePost(['slug' => 'd1', 'title' => 'ডেস্কের'], $desk);
        $issue = Issue::create(['slug' => '2027-01', 'title' => 'জানুয়ারি সংখ্যা', 'status' => 'proposed', 'ai_plan' => ['post_ids' => [$a->id, $b->id]]]);

        $this->assertEqualsCanonicalizing([$c->id], \App\Ai\IssuePlanner::candidates($issue)->pluck('id')->all(), 'only real writers, not already chosen');
        \App\Ai\IssuePlanner::swap($issue, [$a->id], [$c->id, $d->id], $owner);
        // D523 (owner: "it need to show everything. So i can search from all"): what the owner picks by hand goes in, a desk
        // piece too (this assertion said "a desk piece cannot be added" until then; changed on purpose). The AI's own
        // list, above, still never offers one.
        $this->assertSame([$b->id, $c->id, $d->id], $issue->fresh()->ai_plan['post_ids']);
        $this->assertSame([$d->id], $issue->fresh()->ai_plan['desk_ok']);

        \App\Ai\IssuePlanner::approve($issue->fresh(), $owner, now());
        \App\Ai\IssuePlanner::swap($issue->fresh(), [$b->id, $d->id], [$a->id], $owner);
        $this->assertSame([], $issue->fresh()->ai_plan['desk_ok']);
        $this->assertSame([$a->id, $c->id], \App\Models\Post::where('issue_id', $issue->id)->orderBy('id')->pluck('id')->all());
        $this->assertNull($b->fresh()->issue_id);
    }

    /** D402 (owner: "we need 48 pages"): strong real writers' pieces are suggested to fill the printed issue, weak ones never. */
    public function test_a_short_issue_is_offered_strong_pieces_to_fill_48_pages(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-11 10:00:00');
        $words = fn (int $n) => '<p>'.str_repeat('শব্দ ', $n).'</p>';
        $chosen = $this->makePost(['slug' => 'ache', 'body_html' => $words(1850)]);   // about 10 pages
        $issue = Issue::create(['slug' => '2027-02', 'title' => 'ফেব্রুয়ারি সংখ্যা', 'status' => 'proposed', 'ai_plan' => ['post_ids' => [$chosen->id]]]);
        $scored = [];
        foreach (range(1, 12) as $i) {
            $p = $this->makePost(['slug' => 'bhalo-'.$i, 'body_html' => $words(740)]);   // about 4.5 pages each
            \App\Models\AiReview::create(['post_id' => $p->id, 'provider' => 'test', 'model' => 'test', 'status' => 'done',
                'report' => ['quality_score' => $i <= 10 ? 8 : 5]]);
            $scored[$i] = $p->id;
        }
        $more = \App\Ai\IssuePlanner::fillSuggestions(\App\Ai\IssuePlanner::chosen($issue), \App\Ai\IssuePlanner::candidates($issue));
        $this->assertNotEmpty($more);
        $this->assertNotContains($scored[11], $more, 'a weak piece is never suggested');
        $pages = IssueBook::printPages(\App\Models\Post::with('authors', 'section')->whereIn('id', array_merge([$chosen->id], $more))->get(), 3);
        $this->assertGreaterThanOrEqual(IssueBook::PRINT_PAGES - 6, $pages);
        $this->assertLessThanOrEqual(IssueBook::PRINT_PAGES, $pages);
        \Illuminate\Support\Carbon::setTestNow();
    }

    /** D402: the printed issue's page estimate, used by the issue planner to stay within 48 pages. */
    public function test_print_page_estimate_grows_with_the_text(): void
    {
        $short = $this->makePost(['status' => 'published', 'slug' => 'chhoto', 'body_html' => '<p>'.str_repeat('শব্দ ', 370).'</p>']);
        $long = $this->makePost(['status' => 'published', 'slug' => 'boro', 'body_html' => '<p>'.str_repeat('শব্দ ', 4000).'</p>']);
        $this->assertEqualsWithDelta(2.45, IssueBook::piecePages($short), 0.01);
        $this->assertGreaterThan(IssueBook::PRINT_PAGES / 2, IssueBook::printPages(collect([$long->load('authors')])));
        $this->assertLessThan(IssueBook::printPages(collect([$long->load('authors')])), IssueBook::printPages(collect([$short->load('authors')])));
    }
    /** D275: a serial in an issue carries its episodes of the month, and the last one says where the rest is. */
    public function test_a_serial_in_an_issue_carries_its_month_of_episodes_and_where_the_rest_is(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-20 10:00:00');
        $issue = Issue::create(['slug' => '2026-12', 'title' => 'ডিসেম্বর সংখ্যা', 'status' => 'published', 'published_at' => '2026-12-01 03:30:00']);
        $serial = \App\Models\Serial::create(['title' => 'লাল কাচ', 'slug' => 'lal-kach', 'status' => 'active', 'day' => 6]);
        $ep = fn (int $n, string $at, array $more = []) => $this->makePost(['status' => 'published', 'slug' => 'lal-kach-'.$n, 'title' => 'লাল কাচ (পর্ব '.$n.'): দৃশ্য '.$n,
            'serial_id' => $serial->id, 'episode_no' => $n, 'published_at' => $at, 'body_html' => '<p>পর্ব '.$n.' এর লেখা</p>'] + $more);
        $ep(1, '2026-12-05 03:30:00', ['issue_id' => $issue->id]);
        $ep(2, '2026-12-12 03:30:00');
        $ep(3, '2026-12-19 03:30:00');
        $ep(4, '2026-12-26 03:30:00', ['status' => 'scheduled']);   // not out yet
        $this->makePost(['status' => 'published', 'slug' => 'kobita', 'title' => 'শীতের কবিতা', 'issue_id' => $issue->id, 'published_at' => '2026-12-02 03:30:00']);

        $pieces = IssueBook::pieces($issue);
        $this->assertSame(['শীতের কবিতা', 'লাল কাচ (পর্ব 1): দৃশ্য 1', 'লাল কাচ (পর্ব 2): দৃশ্য 2', 'লাল কাচ (পর্ব 3): দৃশ্য 3'], $pieces->pluck('title')->all());

        $book = $this->get('/sonkha/2026-12/boi/')->assertOk();
        $book->assertSee('ধারাবাহিক · লাল কাচ')->assertSee('পর্ব 3 এর লেখা', false)->assertSee('চলবে…')->assertSee('পর্ব ৪ থেকে বাকি গল্প পড়ুন হাতপাখার সাইটে। প্রতি শনিবার সকালে নতুন পর্ব।')->assertDontSee('আগামী সংখ্যায়')->assertSee('/dharabahik/lal-kach/', false)->assertDontSee('পর্ব 4 এর লেখা');
        // the issue page lists the serial once, with its episodes and where all of it is
        $page = $this->get('/sonkha/2026-12/')->assertOk()->assertSee('পর্ব ১–৩')->assertSee('সব পর্ব পড়ুন')->assertSee('২টি লেখা');

        // the next monthly issue closes December: January's episodes are not in December's book
        \Illuminate\Support\Carbon::setTestNow('2027-01-03 10:00:00');
        Issue::create(['slug' => '2027-01', 'title' => 'জানুয়ারি সংখ্যা', 'status' => 'published', 'published_at' => '2027-01-01 03:30:00']);
        $ep(5, '2027-01-02 03:30:00');
        $titles = IssueBook::pieces($issue->fresh())->pluck('title')->all();
        $this->assertNotContains('লাল কাচ (পর্ব 4): দৃশ্য 4', $titles, 'D278: three episodes at most in one issue');
        $this->assertNotContains('লাল কাচ (পর্ব 5): দৃশ্য 5', $titles);
        $this->get('/sonkha/2026-12/boi/')->assertSee('পর্ব ৪ থেকে বাকি গল্প পড়ুন হাতপাখার সাইটে।')->assertSee('সব পর্ব পড়ুন →')->assertSee('class="mag-qr"', false);
        // D276: on paper the place is written out in words, with a QR code; January's issue says where the start is
        $this->actingAs(User::factory()->create(['role' => Role::Editor]))->get('/issue-print/'.$issue->id.'/')->assertOk()
            ->assertSee('ধারাবাহিক · লাল কাচ')->assertSee('পর্ব ৪ থেকে বাকি গল্প পড়ুন হাতপাখার সাইটে।')->assertSee('class="serial-end"', false)->assertSee('data:image/svg+xml;base64,', false);
        $jan = Issue::where('slug', '2027-01')->first();
        $this->makePost(['status' => 'published', 'slug' => 'lal-kach-6', 'title' => 'লাল কাচ (পর্ব 6): দৃশ্য 6', 'serial_id' => $serial->id, 'episode_no' => 6, 'published_at' => '2027-01-03 03:30:00', 'issue_id' => $jan->id]);
        // D278: January does not carry the serial again (December did); readers go on on the site
        $this->assertNotContains('লাল কাচ (পর্ব 6): দৃশ্য 6', IssueBook::pieces($jan->fresh())->pluck('title')->all());

        // the e-book says it too
        $path = IssueBook::epub($issue->fresh());
        $zip = new \ZipArchive();
        $zip->open($path);
        $all = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $all .= (string) $zip->getFromIndex($i);
        }
        $zip->close();
        @unlink($path);
        $this->assertStringContainsString('ধারাবাহিক · লাল কাচ', $all);
        $this->assertStringContainsString('lal-kach', $all);
        \Illuminate\Support\Carbon::setTestNow();
    }
}
