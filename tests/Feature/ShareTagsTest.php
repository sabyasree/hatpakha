<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\ColoringPage;
use App\Models\GreetingSet;
use App\Models\ReaderEntry;
use App\Models\Section;
use App\Models\Serial;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\Arcade;
use App\Support\BufferPosts;
use App\Support\ColoringPages;
use App\Support\FacebookPage;
use App\Support\Kolom;
use App\Support\MarketingPlan;
use App\Support\PageSearch;
use App\Support\ShareKit;
use App\Support\ShareTags;
use App\Support\TelegramChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * D520 (owner: "when share any thing, try to add hashtags. specially #hatpakha #hatpakhamagazine, and others as
 * required"): a walk over the share surfaces. The tags are in what is sent (the WhatsApp, Telegram and Facebook links,
 * the line the page gives its scripts), never in the page's own words, its canonical or its OG tags.
 */
class ShareTagsTest extends TestCase
{
    use RefreshDatabase;

    private const TWO = '#hatpakha #hatpakhamagazine';

    private string $art;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        config(['arcade.opened' => '2026-12-26', 'ai.enabled' => false]);
        ColoringPages::$dir = 'media/coloring-test';
        ColoringPages::$shareDir = 'images/coloring-test';
        ColoringPages::$art = $this->art = sys_get_temp_dir().'/hp-tags-art-'.getmypid().'-'.mt_rand();
        mkdir($this->art, 0777, true);
        Cache::flush();
        Arcade::flush();
        PageSearch::forget();
    }

    protected function tearDown(): void
    {
        foreach ([public_path('media/coloring-test'), public_path('images/coloring-test'), $this->art] as $dir) {
            foreach (glob($dir.'/*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
        }
        ColoringPages::$dir = 'media/coloring';
        ColoringPages::$shareDir = 'images/coloring';
        ColoringPages::$art = null;
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Every share link of a kind on the page, decoded. @return list<string> */
    private function links(string $html, string $start): array
    {
        preg_match_all('~(?:href|data-fb-share)="('.preg_quote($start, '~').'[^"]*)"~', $html, $m);

        return array_map(fn (string $u) => rawurldecode(html_entity_decode($u, ENT_QUOTES)), $m[1]);
    }

    /** The page's own words: what a reader sees, without scripts, styles and tags. */
    private function seen(string $html): string
    {
        return strip_tags((string) preg_replace('~<(script|style|template)\b.*?</\1>~s', '', $html));
    }

    /** The line of tags the page hands its scripts (partials/share-tags). */
    private function scriptLine(string $html): string
    {
        $this->assertSame(1, preg_match('~var line = (".*?");~', $html, $m), 'the page gives its scripts the tags once');

        return (string) json_decode($m[1]);
    }

    private function assertTagged(string $html, string $more = '', string $what = ''): void
    {
        $wa = $this->links($html, 'https://wa.me/?text=');
        $this->assertNotEmpty($wa, $what.': a WhatsApp link');
        foreach ($wa as $u) {
            $this->assertMatchesRegularExpression('~\n\n'.preg_quote(self::TWO, '~').'( #[^\s#]+){0,3}$~u', $u, $what);
            $this->assertSame(1, substr_count($u, '#hatpakhamagazine'), $what.': said once');
            if ($more !== '') {
                $this->assertStringContainsString(' '.$more, $u, $what);
            }
        }
        foreach ($this->links($html, 'https://www.facebook.com/sharer/sharer.php') as $u) {
            $this->assertStringEndsWith('&hashtag=#hatpakha', $u, $what);
        }
        $this->assertStringNotContainsString('#hatpakha', $this->seen($html), $what.': nothing a reader sees changed');
        preg_match_all('~<(?:link rel="canonical"|meta (?:property="og:|name="twitter:|name="description"))[^>]*>~', $html, $head);
        $this->assertNotEmpty($head[0]);
        $this->assertStringNotContainsString('hatpakhamagazine', implode('', $head[0]), $what.': the canonical and the preview tags are as they were');
    }

    public function test_a_piece_and_a_serial_episode_are_sent_with_their_tags(): void
    {
        $post = $this->makePost(['slug' => 'brishti', 'title' => 'বৃষ্টির দিন']);
        $html = $this->get('/brishti/')->assertOk()->getContent();
        $this->assertTagged($html, '#কবিতা #বাংলাকবিতা #বাংলাসাহিত্য', 'a poem');
        $this->assertStringContainsString('বৃষ্টির দিন — '.$post->url()."\n\n".self::TWO, $this->links($html, 'https://wa.me/?text=')[0], 'the words and the address are as they were, the tags after them');
        $tg = $this->links($html, 'https://t.me/share/url');
        $this->assertCount(1, $tg);
        $this->assertStringContainsString('?url='.$post->url().'&text=বৃষ্টির দিন'."\n\n".self::TWO.' #কবিতা', $tg[0]);
        $this->assertSame(self::TWO.' #কবিতা #বাংলাকবিতা #বাংলাসাহিত্য', $this->scriptLine($html), 'the line-card and the phone\'s share sheet get the same tags');
        $this->assertStringContainsString('<link rel="canonical" href="'.$post->url().'">', $html);

        $writer = User::factory()->create(['email_verified_at' => '2026-12-01 00:00:00']);
        $serial = Serial::create(['title' => 'নদীর ওপারে', 'slug' => 'nodir-opare', 'status' => 'active', 'day' => 6, 'user_id' => $writer->id]);
        $stories = Section::firstOrCreate(['slug' => 'short-stories'], ['name_bn' => 'গল্প', 'format' => 'prose']);
        $this->makePost(['slug' => 'nodi-1', 'title' => 'নদীর ওপারে: পর্ব ১', 'serial_id' => $serial->id, 'episode_no' => 1, 'section_id' => $stories->id, 'format' => 'prose']);
        $this->assertTagged($this->get('/nodi-1/')->assertOk()->getContent(), '#ধারাবাহিক #বাংলাগল্প #বাংলাসাহিত্য', 'a serial episode');

        $this->makePost(['slug' => 'ekti-golpo', 'title' => 'একটি গল্প', 'section_id' => $stories->id, 'format' => 'prose']);
        $this->assertTagged($this->get('/ekti-golpo/')->assertOk()->getContent(), '#গল্প #বাংলাগল্প #বাংলাসাহিত্য', 'a story');

        $travel = Section::firstOrCreate(['slug' => 'travel'], ['name_bn' => 'ভ্রমণ', 'format' => 'prose']);
        $this->makePost(['slug' => 'pahar', 'title' => 'পাহাড়ে', 'section_id' => $travel->id, 'format' => 'prose']);
        $this->assertTagged($this->get('/pahar/')->assertOk()->getContent(), '#ভ্রমণ #বাংলাসাহিত্য', 'another section: its own name as one word');
    }

    public function test_the_writers_page_and_the_writers_share_kit(): void
    {
        $a = Author::create(['slug' => 'megha', 'display_name' => 'Megha Das', 'display_name_bn' => 'মেঘলা দাস']);
        $post = $this->makePost(['slug' => 'brishti', 'title' => 'বৃষ্টির দিন'], $a);
        $this->assertTagged($this->get('/author/megha/')->assertOk()->getContent(), '#বাংলাসাহিত্য #লেখক', 'the writer\'s page');

        $wa = rawurldecode(ShareKit::whatsapp($post));
        $this->assertStringEndsWith(ShareKit::link($post, 'w')."\n\n".self::TWO.' #কবিতা #বাংলাকবিতা #বাংলাসাহিত্য', $wa, 'the counted link is whole, the tags follow it');
        $this->assertStringEndsWith('&hashtag=%23hatpakha', ShareKit::facebook($post));
        $this->assertStringNotContainsString('#', ShareKit::text($post, 'l'), 'the words printed in the e-mail carry no hashtags');
        $this->assertStringNotContainsString('#hatpakha', strip_tags(ShareKit::mail(ShareKit::data($post))), 'nor does the e-mail itself; only its share links do');
    }

    public function test_a_readers_column_entry_its_card_and_the_post_about_the_picks(): void
    {
        $p = Kolom::openWeek();
        $rina = User::factory()->create(['name' => 'রিনা দাস', 'email_verified_at' => '2026-12-01 00:00:00']);
        $e = ReaderEntry::create(['reader_prompt_id' => $p->id, 'user_id' => $rina->id, 'name' => 'রিনা দাস', 'body' => 'মা ছাতা নিয়ে দাঁড়িয়ে ছিল।', 'sender_hash' => 'a']);
        Kolom::pickWeek();
        Carbon::setTestNow('2027-01-02 02:30:00');   // the Saturday after: 8:00 in Kolkata
        $this->assertTrue(Kolom::publish($p->fresh()));

        $html = $this->get('/kolom/'.$p->slug.'/'.$e->id.'/')->assertOk()->getContent();
        $this->assertTagged($html, '#পাঠকেরকলম #বাংলাসাহিত্য', 'a পাঠকের কলম entry');
        $this->assertSame(self::TWO.' #পাঠকেরকলম #বাংলাসাহিত্য', $this->scriptLine($html), 'the card\'s own share (app.js) gets the same line');
        $this->assertStringNotContainsString('#রিনা', $html, 'a reader\'s name is never a tag');

        $social = SocialPost::where('kind', 'kolom')->latest('id')->first();
        foreach (['facebook', 'whatsapp', 'instagram'] as $net) {
            $this->assertSame(1, substr_count($social->texts[$net], '#hatpakhamagazine'), $net);
            $this->assertSame(1, preg_match_all('/#hatpakha(?![a-z])/', $social->texts[$net]), $net);
        }
        $this->assertStringEndsWith("\n\n".self::TWO."\n\nসব কটি পড়ুন, আর নতুন সপ্তাহের বিষয়ে আপনিও লিখুন:\n\n".$p->url(), $social->texts['facebook'], 'on Facebook the link and its own line stay last');
        $this->assertStringContainsString(self::TWO.' #হাতপাখা #পাঠকেরকলম', $social->texts['instagram'], 'they join the caption\'s own tags');
    }

    public function test_a_game_a_tool_a_coloring_page_and_a_greeting(): void
    {
        // an old daily game: the result is worded in the browser, so the page hands over the line
        $html = $this->get('/khela/dhadha/')->assertOk()->getContent();
        $this->assertSame(self::TWO.' #ধাঁধা #বাংলা', $this->scriptLine($html));
        $this->assertStringContainsString('window.hpTag = tag', $html);
        $this->assertStringNotContainsString('#hatpakha', $this->seen($html));

        // a খেলাঘর game: share.js words the result and asks window.hpTag (WhatsApp, X, Facebook, copy, the share sheet)
        $game = collect(Arcade::ready())->first(fn ($g) => Arcade::pageLang($g) === 'bn');
        $html = $this->get(parse_url($game['url'], PHP_URL_PATH))->assertOk()->getContent();
        $this->assertSame(self::TWO.' #শব্দেরখেলা #বাংলা', $this->scriptLine($html));
        $english = collect(Arcade::ready())->first(fn ($g) => Arcade::pageLang($g) === 'en');
        $this->assertNotNull($english);
        $this->assertSame(self::TWO.' #wordgames #puzzles', $this->scriptLine($this->get(parse_url($english['url'], PHP_URL_PATH))->assertOk()->getContent()), 'English tags on an English game');
        $share = (string) file_get_contents(resource_path('js/arcade/share.js'));
        $this->assertSame(4, substr_count($share, 'tg('), 'the share sheet (twice), WhatsApp and the copied text');
        $this->assertStringContainsString('window.hpTag.x(words(), link)', $share);
        $this->assertStringContainsString('window.hpTag.fb(link)', $share);
        $this->assertStringNotContainsString('#hatpakha', $share.file_get_contents(resource_path('js/app.js')).file_get_contents(resource_path('js/tools.js')).file_get_contents(public_path('js/hp-khela.js')),
            'no script keeps its own list of tags: App\Support\ShareTags decides');

        $this->assertTagged($this->get('/bangla-word-counter/')->assertOk()->getContent(), '#বাংলা', 'a tool');

        foreach (array_slice(array_values(array_filter(ColoringPages::plan(), fn ($r) => $r['category'] === 'animals')), 0, 4) as $r) {
            file_put_contents($this->art.'/'.$r['slug'].'.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 850 1100"><title>'.e($r['title']).'</title>'
                .'<g fill="none" stroke="#000" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"><circle cx="425" cy="520" r="260"/><path d="M300 620 Q425 720 550 620"/>'
                .'<circle cx="340" cy="450" r="14" fill="#000"/><rect x="120" y="900" width="610" height="90" fill="#fff"/></g></svg>');
        }
        $this->get('/coloring-pages/')->assertOk();
        $page = ColoringPage::approved()->orderBy('id')->firstOrFail();
        $html = $this->get(parse_url($page->url(), PHP_URL_PATH))->assertOk()->getContent();
        $this->assertSame(self::TWO, $this->scriptLine($html), 'an English page: the two tags, which are plain Latin letters');
        $this->assertStringNotContainsString('#hatpakha', $this->seen($html));
        if (str_contains($html, 'data-pin-description')) {   // the words a Pinterest save carries (only once the share picture is drawn)
            $this->assertStringContainsString(self::TWO.' #coloringpages #kidsactivities"', $html);
        }
        $this->assertSame($page->title.": free printable coloring page\n\n".self::TWO.' #coloringpages #kidsactivities', ShareTags::add($page->title.': free printable coloring page', 'coloring'));

        GreetingSet::create(['slug' => 'birthday', 'status' => 'live', 'body' => ['groups' => [['key' => 'chhoto', 'lines' => [
            ['bn' => 'জন্মদিনের অনেক শুভেচ্ছা, দিনটা আনন্দে কাটুক', 'en' => 'Happy birthday'], ['bn' => 'শুভ জন্মদিন, সারা বছর ভালো থেকো', 'en' => 'Happy birthday'],
        ]]], 'poet' => null]]);
        $html = $this->get('/janun/greetings/birthday/')->assertOk()->getContent();
        $this->assertTagged($html, '#শুভেচ্ছা #বাংলা', 'a greeting');
        $this->assertStringContainsString('data-copy="জন্মদিনের অনেক শুভেচ্ছা, দিনটা আনন্দে কাটুক"', $html, 'the greeting copied by itself is the reader\'s own message: no tags');
    }

    public function test_the_sites_own_posts_always_carry_the_two_tags(): void
    {
        $post = $this->makePost(['slug' => 'brishti', 'title' => 'বৃষ্টির দিন']);
        $s = SocialPost::create(['kind' => 'new_piece', 'title' => 'বৃষ্টির দিন', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'texts' => [
            'facebook' => "নতুন কবিতা: বৃষ্টির দিন।\n\n".$post->url(), 'whatsapp' => 'নতুন কবিতা: '.$post->url(), 'instagram' => "নতুন কবিতা\n\n#হাতপাখা #কবিতা", 'quote' => 'প্রথম লাইন', 'link' => $post->url(),
        ]]);
        $this->assertSame("নতুন কবিতা: বৃষ্টির দিন।\n\n".self::TWO."\n\n".$post->url(), $s->texts['facebook']);
        $this->assertSame('নতুন কবিতা: '.$post->url()."\n\n".self::TWO, $s->texts['whatsapp']);
        $this->assertSame("নতুন কবিতা\n\n".self::TWO.' #হাতপাখা #কবিতা', $s->texts['instagram']);
        $this->assertSame('প্রথম লাইন', $s->texts['quote'], 'only the words for a network are touched');
        [$caption, $comment] = FacebookPage::moveLink($s->texts['facebook']);
        $this->assertStringContainsString(self::TWO, $caption);
        $this->assertSame('লিংক: '.$post->url(), $comment, 'the link still goes into the first comment');

        // a post made before this, or one whose tags were taken out by hand: tagged when it goes out
        $s->forceFill(['texts' => ['facebook' => str_repeat('অনেক কথা। ', 60)."\n\n".$post->url(), 'whatsapp' => 'নতুন: '.$post->url(), 'instagram' => 'পুরোনো ক্যাপশন', 'link' => $post->url()]])->save();
        $s->refresh();
        $this->assertStringNotContainsString('#hatpakha', $s->texts['facebook']);
        foreach ([FacebookPage::payload($s)['message'] ?? FacebookPage::payload($s)['caption'], TelegramChannel::text($s)] as $out) {
            $this->assertSame(1, substr_count($out, self::TWO));
        }
        [$x] = BufferPosts::text($s, 'x');
        $this->assertSame(1, substr_count($x, self::TWO), 'X: the words are cut to fit, the two tags are kept whole');
        $this->assertLessThanOrEqual(280, mb_strlen((string) preg_replace('~https?://\S+~u', str_repeat('x', 23), $x)));
        [$li] = BufferPosts::text($s, 'linkedin');
        $this->assertSame(1, substr_count($li, self::TWO));

        $this->assertStringEndsWith(self::TWO, MarketingPlan::whatsapp(), 'the daily WhatsApp message');
    }
}
