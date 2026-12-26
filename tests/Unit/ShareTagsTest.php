<?php

namespace Tests\Unit;

use App\Support\ShareTags;
use PHPUnit\Framework\TestCase;

/**
 * D520 (owner: "when share any thing, try to add hashtags. specially #hatpakha #hatpakhamagazine, and others as
 * required"): the helper that decides the tags: their order, no repeats, at most three more, one token each, and an
 * X post that stays inside its limit by dropping tags, never words.
 */
class ShareTagsTest extends TestCase
{
    public function test_the_two_tags_come_first_then_at_most_three_that_fit(): void
    {
        $this->assertSame(['#hatpakha', '#hatpakhamagazine'], ShareTags::tags());
        $this->assertSame('#hatpakha #hatpakhamagazine #কবিতা #বাংলাকবিতা #বাংলাসাহিত্য', ShareTags::line('poem'));
        $this->assertSame('#hatpakha #hatpakhamagazine #coloringpages #kidsactivities', ShareTags::line('coloring'));
        $this->assertSame('#hatpakha #hatpakhamagazine', ShareTags::line('no-such-kind'));

        $tags = ShareTags::tags('story', ['ভ্রমণ', 'Hatpakha', '#গল্প', 'আরও একটা', 'চতুর্থ']);
        $this->assertSame(['#hatpakha', '#hatpakhamagazine', '#ভ্রমণ', '#গল্প', '#আরওএকটা'], $tags, 'the page\'s own words first, the magazine\'s name not twice, three more at most');
        $this->assertSame(count($tags), count(array_unique(array_map('mb_strtolower', $tags))));
    }

    public function test_a_tag_is_one_token(): void
    {
        $this->assertSame('#শেরওশায়েরি', ShareTags::tag('শের-ও-শায়েরি'));
        $this->assertSame('#পাঠকেরকলম', ShareTags::tag(' পাঠকের কলম! '));
        $this->assertSame('#kids_activities', ShareTags::tag('#kids_activities'));
        $this->assertNull(ShareTags::tag('—!?'));
        $this->assertNull(ShareTags::tag('2026'), 'a bare number is not a hashtag');
        foreach (ShareTags::tags('serial', ['দুই শব্দ']) as $t) {
            $this->assertMatchesRegularExpression('/^#[\p{L}\p{M}\p{N}_]+$/u', $t);
        }
    }

    public function test_the_tags_are_the_last_line_and_are_never_said_twice(): void
    {
        $once = ShareTags::add('বৃষ্টির দিন — https://hatpakha.com/brishti/', 'poem');
        $this->assertSame("বৃষ্টির দিন — https://hatpakha.com/brishti/\n\n#hatpakha #hatpakhamagazine #কবিতা #বাংলাকবিতা #বাংলাসাহিত্য", $once);
        $this->assertSame($once, ShareTags::add($once, 'poem'), 'a result copied and then shared');
        $this->assertSame($once, ShareTags::add($once."\n ", 'poem'));
        $this->assertSame("আমার ফল #HatPakha\n\n#hatpakhamagazine", ShareTags::add('আমার ফল #HatPakha'));
        $this->assertSame("ধাঁধা #১২ #hatpakhamagazinex\n\n#hatpakha #hatpakhamagazine", ShareTags::add('ধাঁধা #১২ #hatpakhamagazinex'), 'only a whole tag counts as there');
        $this->assertSame('#hatpakha #hatpakhamagazine', ShareTags::add(''));
    }

    public function test_each_channel_gets_what_it_can_carry(): void
    {
        $wa = ShareTags::whatsapp('লেখা — https://hatpakha.com/a/', 'kolom');
        $this->assertStringStartsWith('https://wa.me/?text=', $wa);
        $this->assertStringEndsWith(rawurlencode("\n\n#hatpakha #hatpakhamagazine #পাঠকেরকলম #বাংলাসাহিত্য"), $wa);
        $this->assertSame('https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fhatpakha.com%2Fa%2F&hashtag=%23hatpakha', ShareTags::facebook('https://hatpakha.com/a/'));
        $tg = ShareTags::telegram('https://hatpakha.com/a/', 'লেখা', 'story');
        $this->assertStringStartsWith('https://t.me/share/url?url=https%3A%2F%2Fhatpakha.com%2Fa%2F&text=', $tg);
        $this->assertStringContainsString(rawurlencode('#hatpakha #hatpakhamagazine #গল্প'), $tg);
    }

    public function test_an_x_post_stays_inside_280_by_dropping_tags_never_words(): void
    {
        $url = 'https://hatpakha.com/khela/ghor/okkhor-brishti/?c=120';
        parse_str((string) parse_url(ShareTags::x('ছোট লেখা', $url, 'game'), PHP_URL_QUERY), $q);
        $this->assertSame('ছোট লেখা', $q['text']);
        $this->assertSame($url, $q['url']);
        $this->assertSame('hatpakha,hatpakhamagazine,শব্দেরখেলা,বাংলা', $q['hashtags']);

        foreach ([200, 225, 240, 250, 256, 300] as $n) {
            $text = str_repeat('ক', $n);
            parse_str((string) parse_url(ShareTags::x($text, $url, 'game'), PHP_URL_QUERY), $q);
            $this->assertSame($text, $q['text'], 'the words are never cut');
            $tags = array_filter(explode(',', $q['hashtags'] ?? ''));
            $length = ShareTags::xLength($text) + 1 + 23 + array_sum(array_map(fn ($t) => 2 + mb_strlen($t), $tags));
            if ($n <= 256) {
                $this->assertLessThanOrEqual(280, $length, "{$n} letters");
            }
            $this->assertSame(array_slice(['hatpakha', 'hatpakhamagazine', 'শব্দেরখেলা', 'বাংলা'], 0, count($tags)), array_values($tags), 'dropped from the end, the magazine\'s own kept longest');
        }
        parse_str((string) parse_url(ShareTags::x(str_repeat('ক', 240), $url, 'game'), PHP_URL_QUERY), $q);
        $this->assertSame('hatpakha', $q['hashtags']);
        $this->assertStringNotContainsString('hashtags=', ShareTags::x(str_repeat('ক', 250), $url, 'game'));
        $this->assertSame(4, ShareTags::xLength('ক🙂a'), 'an emoji counts two on X');
    }

    public function test_the_sites_own_posts_always_carry_the_two_tags_once(): void
    {
        $this->assertSame("নতুন লেখা\n\n#hatpakha #hatpakhamagazine", ShareTags::ensure('নতুন লেখা'));
        $this->assertSame("ক্যাপশন\n\n#hatpakha #hatpakhamagazine #হাতপাখা #বাংলাসাহিত্য", ShareTags::ensure("ক্যাপশন\n\n#হাতপাখা #বাংলাসাহিত্য"), 'they join the post\'s own line of tags');
        $this->assertSame("ক্যাপশন\n\n#hatpakhamagazine #Hatpakha #কবিতা", ShareTags::ensure("ক্যাপশন\n\n#Hatpakha #কবিতা"));
        $same = "ক্যাপশন #hatpakha\n\n#hatpakhamagazine";
        $this->assertSame($same, ShareTags::ensure($same));

        // Facebook: the link stays last (FacebookPage moves it into the first comment)
        $this->assertSame("লেখা\n\n#hatpakha #hatpakhamagazine\n\nhttps://hatpakha.com/a/", ShareTags::ensure("লেখা\n\nhttps://hatpakha.com/a/", true));
        $this->assertSame("লেখা\n\n#hatpakha #hatpakhamagazine\n\nপড়ুন:\n\nhttps://hatpakha.com/a/", ShareTags::ensure("লেখা\n\nপড়ুন:\n\nhttps://hatpakha.com/a/", true));
        $this->assertSame('লেখা: https://hatpakha.com/a/', ShareTags::ensure('লেখা: https://hatpakha.com/a/', true), 'a link inside the last sentence: left alone, tagged when posted');
        $this->assertSame("লেখা: https://hatpakha.com/a/\n\n#hatpakha #hatpakhamagazine", ShareTags::ensure('লেখা: https://hatpakha.com/a/'));

        $this->assertSame("লেখা\n\n#কবিতা", ShareTags::without("লেখা\n\n#hatpakha #hatpakhamagazine #কবিতা"));
        $this->assertSame('লেখা #hatpakhax', ShareTags::without('লেখা #hatpakhax'));
    }
}
