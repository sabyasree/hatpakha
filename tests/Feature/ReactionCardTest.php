<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Section;
use App\Models\User;
use App\Support\Feelings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** D356: the response card right under the last line; counts only from 5 answers; a question that fits the feeling. */
class ReactionCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00', 'Asia/Kolkata'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_card_sits_right_under_the_last_line_once(): void
    {
        config(['services.adsense.slots' => ['article' => '3'], 'services.adsense.force' => true]);
        $post = $this->makePost(['slug' => 'nodi', 'body_html' => '<p>শেষ লাইনটা এখানে।</p>']);
        $html = $this->get('/nodi/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-feelings'), 'One card, never two');
        $end = strpos($html, 'শেষ লাইনটা এখানে।');
        $mark = strpos($html, '>সমাপ্ত</div>');
        $card = strpos($html, 'data-reaction-card');
        $this->assertTrue($end < $mark && $mark < $card, 'Text, the end mark, then the card');
        $this->assertLessThan(strpos($html, 'data-ad-slot="3"'), $card, 'No ad between the text and the card');
        $this->assertStringContainsString('data-open-comment', $html, 'A reader who only wants to write can open the box');
        $this->assertStringContainsString('id="comment-form" data-after-feel', $html, 'Without JavaScript the form is simply there');
    }

    public function test_each_feeling_carries_its_own_sentence_and_question(): void
    {
        $this->makePost(['slug' => 'nodi']);
        $html = $this->get('/nodi/')->assertOk()->getContent();
        foreach (Feelings::LIST as $key => [$label, $said]) {
            $this->assertStringContainsString('data-feeling="'.$key.'" data-said="'.$said.'" data-ask="'.Feelings::QUESTIONS[$key].'"', $html);
        }
        $this->assertSame(array_keys(Feelings::LIST), array_keys(Feelings::QUESTIONS));
        $this->assertStringContainsString('জনকে ভাবিয়েছে', Feelings::LIST['think'][1], 'ভাবিয়ে তুলল takes জনকে, not জনের');
    }

    public function test_counts_are_shown_only_from_five_answers(): void
    {
        $quiet = $this->makePost(['slug' => 'quiet']);
        $quiet->forceFill(['feeling_counts' => ['touched' => 2, 'think' => 1]])->saveQuietly();
        $html = $this->get('/quiet/')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-show-counts', $html);
        $this->assertDoesNotMatchRegularExpression('/data-count class="tabular-nums">[^<]/u', $html, 'No "২" or "১" on a quiet piece');

        $read = $this->makePost(['slug' => 'read']);
        $read->forceFill(['feeling_counts' => ['touched' => 9, 'stay' => 13]])->saveQuietly();
        $html = $this->get('/read/')->assertOk()->getContent();
        $this->assertStringContainsString('data-show-counts', $html);
        $this->assertStringContainsString('<span data-count class="tabular-nums">১৩</span>', $html);
    }

    public function test_the_writer_line_only_where_a_writer_will_see_it(): void
    {
        $withAccount = Author::create(['slug' => 'lekhok', 'display_name' => 'লেখক', 'user_id' => User::factory()->create()->id]);
        $this->makePost(['slug' => 'has-writer'], $withAccount);
        $this->assertStringContainsString('data-writer-sees="1"', $this->get('/has-writer/')->getContent());

        $this->makePost(['slug' => 'old-poet']);   // an author with no account: a desk byline or an old poet
        $html = $this->get('/old-poet/')->getContent();
        $this->assertStringContainsString('data-writer-sees=""', $html);
        $this->assertStringNotContainsString('লেখক জানতে পারবেন', $html);
    }

    public function test_a_childrens_piece_has_feelings_and_sending_on_but_no_comment_box(): void
    {
        $kids = Section::firstOrCreate(['slug' => Section::KIDS], ['name_bn' => 'ছোটদের', 'format' => 'prose']);
        $this->makePost(['slug' => 'chhora', 'section_id' => $kids->id]);
        $html = $this->get('/chhora/')->assertOk()->getContent();
        $this->assertStringContainsString('data-feelings', $html);
        $this->assertStringNotContainsString('id="comment-form"', $html);
        $this->assertMatchesRegularExpression('/<a data-after-feel href="https:\/\/wa\.me\//', $html);
    }

    public function test_a_serial_keeps_its_episode_buttons_above_the_card(): void
    {
        $view = file_get_contents(resource_path('views/post.blade.php'));
        $this->assertLessThan(strpos($view, "@include('partials.reaction-card')"), strpos($view, "@include('partials.episode-nav', ['nav' => \$nav, 'where' => 'end'])"));
        $this->assertLessThan(strpos($view, "@include('partials.after-piece')"), strpos($view, "@include('partials.reaction-card')"));
    }
}
