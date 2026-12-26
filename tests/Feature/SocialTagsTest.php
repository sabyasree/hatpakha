<?php

namespace Tests\Feature;

use App\Filament\Pages\Marketing;
use App\Models\Author;
use App\Models\Section;
use App\Models\SocialPost;
use App\Models\User;
use App\Support\BufferPosts;
use App\Support\InstagramPage;
use App\Support\SocialTags;
use App\Support\TelegramChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** D401 (owner: "when share post to social, how to tag the authors? ... ok, build it"). */
class SocialTagsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SocialPost::query()->update(['status' => 'dismissed']);
    }

    private function writer(array $links, array $more = []): Author
    {
        return Author::create(['slug' => 'w-'.uniqid(), 'display_name' => 'Rina Sen', 'display_name_bn' => 'রিনা সেন', 'links' => $links] + $more);
    }

    private function social(Author $a, array $postAttrs = [], array $texts = []): SocialPost
    {
        $post = $this->makePost(['slug' => 'p-'.uniqid(), 'title' => 'নদীর গান'] + $postAttrs, $a);

        return SocialPost::create(['kind' => 'piece', 'subject_type' => $post->getMorphClass(), 'subject_id' => $post->id, 'title' => 'নদীর গান',
            'texts' => $texts + ['facebook' => "নতুন কবিতা: নদীর গান\n\n".$post->url(), 'instagram' => "নদীর গান\n#হাতপাখা"]]);
    }

    public function test_the_account_name_is_read_from_the_writers_own_links(): void
    {
        $a = $this->writer(['instagram' => 'https://www.instagram.com/rina.poems/?hl=en', 'x' => 'https://twitter.com/RinaSen_', 'telegram' => 'https://t.me/rinasen']);
        $this->assertSame(['rina.poems', 'RinaSen_', 'rinasen'], [SocialTags::handle($a, 'instagram'), SocialTags::handle($a, 'x'), SocialTags::handle($a, 'telegram')]);
        foreach (['https://www.instagram.com/p/Cx12ab/', 'https://instagram.com/reel/abc', 'https://evil.example/instagram.com/rina', 'https://instagram.com/rina/extra/path'] as $bad) {
            $this->assertNull(SocialTags::handle($this->writer(['instagram' => $bad]), 'instagram'), $bad);
        }
        $this->assertNull(SocialTags::handle($this->writer(['x' => 'https://x.com/intent/tweet']), 'x'));
        $this->assertNull(SocialTags::handle($this->writer(['telegram' => 'https://t.me/joinchat/abcdef']), 'telegram'));
        $this->assertNull(SocialTags::handle($this->writer([]), 'instagram'));
    }

    public function test_instagram_gets_the_writers_name_unless_they_said_no_or_it_is_a_childrens_piece(): void
    {
        config(['services.facebook_page.id' => '307497312677802', 'services.facebook_page.token' => 'page-token', 'services.facebook_page.app_secret' => 'secret',
            'services.facebook_page.instagram_id' => '17841400000000000', 'mail.off_live' => 'allow']);
        Http::fake([
            '*/17841400000000000/media' => Http::response(['id' => 'container-1']),
            '*/17841400000000000/media_publish' => Http::response(['id' => 'ig-media-1']),
            '*/ig-media-1*' => Http::response(['permalink' => 'https://www.instagram.com/p/abc/']),
        ]);
        @mkdir(public_path('wp-content/uploads/test-tag'), 0775, true);
        imagejpeg(imagecreatetruecolor(1200, 800), $file = public_path('wp-content/uploads/test-tag/a.jpg'));
        try {
            $s = $this->social($this->writer(['instagram' => 'https://instagram.com/rina.poems']), ['featured_image_path' => 'wp-content/uploads/test-tag/a.jpg']);
            $this->assertTrue(InstagramPage::publish($s)[0]);
            Http::assertSent(fn ($r) => str_ends_with($r->url(), '/media') && $r['caption'] === "নদীর গান\n#hatpakha #hatpakhamagazine #হাতপাখা\n\n@rina.poems");
        } finally {
            @unlink($file);
        }

        $no = $this->social($this->writer(['instagram' => 'https://instagram.com/quiet'], ['social_tag_opt_out' => true]));
        $this->assertSame('', SocialTags::line($no, 'instagram'));
        $desk = $this->social($this->writer(['instagram' => 'https://instagram.com/desk'], ['is_desk' => true]));
        $this->assertSame('', SocialTags::line($desk, 'instagram'));
        $kidsSection = Section::firstOrCreate(['slug' => Section::KIDS], ['name_bn' => 'ছোটদের']);
        $kids = $this->social($this->writer(['instagram' => 'https://instagram.com/child']), ['section_id' => $kidsSection->id]);
        $this->assertSame('', SocialTags::line($kids, 'instagram'), 'Never on a childrens piece');
    }

    public function test_telegram_and_x_carry_the_name_and_x_stays_inside_its_limit(): void
    {
        $a = $this->writer(['x' => 'https://x.com/RinaSen_', 'telegram' => 'https://t.me/rinasen']);
        $s = $this->social($a);
        $this->assertStringEndsWith("\n\n@rinasen", TelegramChannel::text($s));

        $long = $this->social($a, [], ['facebook' => str_repeat('অনেক লম্বা কথা। ', 40)]);
        [$text] = BufferPosts::text($long, 'x');
        $this->assertMatchesRegularExpression('~@RinaSen_\n\n#hatpakha #hatpakhamagazine\n\nhttp\S+$~u', $text, 'The name, then the two tags (D520), the link last');
        $this->assertLessThanOrEqual(280, mb_strlen((string) preg_replace('~https?://\S+~', str_repeat('x', 23), $text)), 'X counts a link as 23');

        $already = $this->social($a, [], ['facebook' => 'কবিতা লিখেছেন @RinaSen_']);
        $this->assertSame(1, substr_count(BufferPosts::text($already, 'x')[0], '@RinaSen_'), 'Not twice');
    }

    public function test_the_desk_shows_whom_to_tag_on_facebook_by_hand(): void
    {
        $s = $this->social($this->writer(['facebook' => 'https://www.facebook.com/rina.sen']));
        $rows = collect(Marketing::where($s))->where('net', 'Facebook');
        $this->assertTrue($rows->contains(fn ($r) => $r['text'] === 'লেখককে নিজে ট্যাগ করুন: রিনা সেন' && $r['link'] === 'https://www.facebook.com/rina.sen'));
    }

    public function test_a_writer_adds_x_and_telegram_and_can_say_no_to_tags(): void
    {
        $user = User::factory()->create(['name' => 'Rina Sen']);
        $this->makePost(['slug' => 'mine-'.uniqid()], Author::create(['slug' => 'rina-'.uniqid(), 'display_name' => 'Rina Sen', 'user_id' => $user->id]));
        $this->actingAs($user)->get('/account/profile/')->assertOk()->assertSee('name="x"', false)->assertSee('name="social_tag_opt_out"', false)
            ->assertSee('দিলে, হাতপাখা আপনার লেখা ইনস্টাগ্রামে শেয়ার করার সময় আপনাকে ট্যাগ করবে।');
        $this->post('/account/profile/', ['name' => 'Rina Sen', 'x' => 'https://evil.example/x'])->assertSessionHasErrors('x');
        $this->post('/account/profile/', ['name' => 'Rina Sen', 'instagram' => 'https://instagram.com/rina.poems', 'x' => 'https://x.com/RinaSen_',
            'telegram' => 'https://t.me/rinasen', 'social_tag_opt_out' => '1'])->assertSessionHasNoErrors();
        $a = Author::firstWhere('user_id', $user->id);
        $this->assertSame(['instagram' => 'https://instagram.com/rina.poems', 'x' => 'https://x.com/RinaSen_', 'telegram' => 'https://t.me/rinasen'], $a->links);
        $this->assertTrue($a->social_tag_opt_out);
        $this->post('/account/profile/', ['name' => 'Rina Sen', 'instagram' => 'https://instagram.com/rina.poems'])->assertSessionHasNoErrors();
        $this->assertFalse($a->fresh()->social_tag_opt_out, 'Unticked: tags again');
    }
}
