<?php

namespace Tests\Feature;

use App\Support\Arcade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Normalizer;
use Tests\TestCase;

/**
 * D494: the eight children's games of the খেলাঘর (shelf "ছোটদের"): their pages, their detail files, and the rule that
 * every word they show is one the site already teaches (the alphabet list, the বাংলা শিখি lists, the checked word lists).
 */
class ArcadeKidsTest extends TestCase
{
    use RefreshDatabase;

    private const SLUGS = ['borno-cheno', 'chhobi-shobdo', 'gunte-shikhi', 'ki-diye-shuru', 'rong-cheno', 'akar-melao', 'chhaya-melao', 'bindu-joro'];

    /** The logo palette (docs/DESIGN.md): the only colours a drawing may use. */
    private const PALETTE = ['#13212C', '#2DAAE2', '#7CCBEE', '#1A86C2', '#12304A', '#CB1B32', '#B0162B', '#7A1022', '#F08D90', '#EFC08D', '#FBEBD8', '#E39A6A', '#FFFBF4', '#DDF1FA', '#FFFFFF'];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', 'Asia/Kolkata'));
        Cache::flush();
        Arcade::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function js(string $slug): string
    {
        return file_get_contents(resource_path('js/arcade/games/'.$slug.'.js'));
    }

    /** Every word (every string) in the site's own content lists, as a set. */
    private function listed(): array
    {
        $words = [];
        foreach (['bornomala', 'learn-bengali', 'learn-course', 'one-word', 'one-word-2', 'word-game', 'akshorjal-words', 'proverbs'] as $file) {
            $rows = require database_path('content/'.$file.'.php');
            array_walk_recursive($rows, function ($w) use (&$words) {
                if (is_string($w)) {
                    $words[trim(preg_replace('/\s*[০-৯]+$/u', '', $w))] = true;      // "এক ১" → "এক"
                }
            });
        }

        return $words;
    }

    public function test_each_ready_game_has_its_page_with_how_to_play_and_nothing_a_child_should_not_see(): void
    {
        foreach (self::SLUGS as $slug) {
            $g = Arcade::all()[$slug];
            $this->assertTrue($g['kids'], $slug);
            $this->assertSame('kids', $g['group'], $slug);
            if (! $g['ready']) {
                $this->get('/khela/'.$slug.'/')->assertNotFound();

                continue;
            }
            $html = $this->get('/khela/'.$slug.'/')->assertOk()->getContent();
            $this->assertStringContainsString(e($g['how'][0]), $html, $slug.': the first how-to step is on the page');
            $this->assertStringContainsString('কীভাবে খেলবেন', $html, $slug);
            $this->assertStringNotContainsString('data-arc-ad', $html, $slug.': never an ad on a children\'s game');
            $this->assertStringNotContainsString('data-arc-remind', $html, $slug.': no reminder');
            $this->assertStringNotContainsString('data-arc-board', $html, $slug.': no board');
            $this->assertFalse(Arcade::hasBoard($g), $slug);
            $this->assertFalse(Arcade::hasAds($g), $slug);
            $this->assertSame(0, Arcade::leagueMax($g, 'sohoj'), $slug.': no league points');
        }
    }

    public function test_the_detail_files_are_complete_and_declare_the_one_level(): void
    {
        foreach (self::SLUGS as $slug) {
            $d = require database_path('arcade/'.$slug.'.php');
            foreach (['ready', 'fun', 'since', 'how', 'levels', 'qa', 'score', 'pool', 'data'] as $key) {
                $this->assertArrayHasKey($key, $d, $slug.': '.$key);
            }
            $this->assertNull($d['fun'], $slug.': the play-tester sets the mark');
            $this->assertGreaterThanOrEqual(4, count($d['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($d['qa']), $slug);
            $this->assertSame(['sohoj'], array_keys($d['levels']), $slug.': children play one easy level');
            $this->assertGreaterThan(20, mb_strlen($d['levels']['sohoj']), $slug);
            $this->assertSame('high', $d['score']['dir'], $slug);
            $this->assertGreaterThan(0, $d['score']['max'], $slug);
            foreach ([...$d['how'], $d['levels']['sohoj'], ...array_merge(...$d['qa'])] as $text) {
                $this->assertSame($text, Normalizer::normalize($text, Normalizer::FORM_C), $slug.': NFC');
                $this->assertDoesNotMatchRegularExpression('/[\[\]{}]|TODO|lorem/i', $text, $slug.': real text only');
            }
            // every answer in the questions is said as a sentence, and nobody is timed
            $this->assertStringContainsString('সময়ের তাড়া নেই', implode(' ', $d['how']).$d['levels']['sohoj'], $slug.': says there is no clock');
            $data = ($d['data'])('2026-12-28', 'sohoj');
            $this->assertNotEmpty($data, $slug);
            $this->assertLessThan(8000, strlen(json_encode($data, JSON_UNESCAPED_UNICODE)), $slug.': a small slice for the page');

            $js = $this->js($slug);
            $this->assertStringContainsString("hpArcade.mount('".$slug."'", $js);
            $this->assertStringContainsString('short:', $js, $slug.': a short round for mix mode');
            $this->assertStringContainsString('kd-lang', $js, $slug.': the EN/বাংলা instruction switch');
            $this->assertDoesNotMatchRegularExpression('/setInterval|requestAnimationFrame|addEventListener|ctx\.timer\(/', $js, $slug.': no clock, and listeners only through the shell');
            preg_match_all('/#[0-9A-Fa-f]{6}\b/', $js, $m);
            foreach (array_unique($m[0]) as $hex) {
                $this->assertContains(strtoupper($hex), self::PALETTE, $slug.': '.$hex.' is not a logo colour');
            }
        }
    }

    public function test_every_picture_word_is_one_the_site_teaches(): void
    {
        $pics = require database_path('content/arcade/kids-pictures.php');
        $this->assertCount(32, $pics);
        $taught = array_fill_keys(array_column(require database_path('content/bornomala.php'), 1), true);
        $learn = file_get_contents(database_path('content/learn-bengali.php')).file_get_contents(database_path('content/learn-course.php'));
        $seen = [];
        foreach ($pics as $key => [$word, $english, $roman]) {
            $this->assertMatchesRegularExpression('/^[a-z]+$/', $key);
            $this->assertSame($word, Normalizer::normalize($word, Normalizer::FORM_C), $key.': NFC');
            $this->assertTrue(isset($taught[$word]) || str_contains($learn, "['".$word."', '"), $key.': '.$word.' is not in the alphabet list or the বাংলা শিখি lists');
            $this->assertNotContains($word, $seen, $key.': a word twice');
            $seen[] = $word;
            $this->assertNotSame('', $english, $key);
            if ($roman !== '') {
                $this->assertStringContainsString("['".$word."', '".$roman."'", $learn, $key.': the Roman reading is the list\'s own');
            }
        }
        // every drawing a game uses has its word, and the games draw only what is named here
        foreach (['chhobi-shobdo', 'ki-diye-shuru', 'gunte-shikhi', 'chhaya-melao', 'bindu-joro'] as $slug) {
            $js = $this->js($slug);
            $art = substr($js, (int) strpos($js, 'const ART = {'), (int) strpos($js, "\n};", (int) strpos($js, 'const ART = {')) - (int) strpos($js, 'const ART = {'));
            preg_match_all('/^    ([a-z]+): \'/m', $art, $m);
            $this->assertNotEmpty($m[1], $slug);
            foreach ($m[1] as $key) {
                $this->assertArrayHasKey($key, $pics, $slug.': the drawing "'.$key.'" has no word');
            }
        }
        // the dots of বিন্দু জোড়ো: a drawing for each, 5 to 10 dots, none too close for a small finger
        preg_match_all('/^        ([a-z]+): (\[\[.*?\](?:, \'o\')?\]),$/m', $this->js('bindu-joro'), $m);
        $this->assertCount(11, $m[1]);
        foreach ($m[1] as $i => $key) {
            $this->assertArrayHasKey($key, $pics, $key);
            $dots = array_values(array_filter(json_decode(str_replace("'o'", '"o"', $m[2][$i]), true), 'is_array'));
            $this->assertGreaterThanOrEqual(5, count($dots), $key);
            $this->assertLessThanOrEqual(10, count($dots), $key.': the digits a child of this age knows');
            foreach ($dots as $a => $p) {
                foreach (array_slice($dots, $a + 1) as $q) {
                    $this->assertGreaterThanOrEqual(15, hypot($p[0] - $q[0], $p[1] - $q[1]), $key.': two dots too close');
                }
            }
        }
    }

    public function test_letters_numbers_colours_and_shapes_come_from_the_sites_lists(): void
    {
        $w = require database_path('content/arcade/kids-words.php');
        $listed = $this->listed();

        $this->assertCount(47, $w['letters'], '11 vowels and 36 consonants; the three signs that cannot stand alone are left out');
        $alphabet = [];
        foreach (require database_path('content/bornomala.php') as $row) {
            $alphabet[$row[0]] = $row[1];
        }
        $letters = array_column($w['letters'], 0);
        $this->assertSame($letters, array_values(array_unique($letters)), 'no letter twice');
        foreach ($w['letters'] as [$letter, $word, , $sound]) {
            $this->assertSame($alphabet[$letter], $word, $letter.': the alphabet page\'s own word');
            $this->assertStringContainsString($letter, $word, $letter.': the word shows the letter');
            $this->assertNotSame('', $sound, $letter.': a sound from the course');
            $this->assertSame($letter, Normalizer::normalize($letter, Normalizer::FORM_C));
        }
        // the look-alike table of বর্ণ চেনো names only letters of the list
        preg_match("/nfc\('([^']+)'\)/u", $this->js('borno-cheno'), $m);
        foreach (explode('|', $m[1]) as $row) {
            [$k, $v] = explode(':', $row);
            foreach ([$k, ...explode(' ', $v)] as $letter) {
                $this->assertContains(Normalizer::normalize($letter, Normalizer::FORM_C), $letters, 'look-alike '.$letter);
            }
            $this->assertNotContains($k, explode(' ', $v), $k.' is not its own look-alike');
        }

        $this->assertSame(['এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়', 'দশ'], array_column($w['numbers'], 0));
        $this->assertSame(['one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'], array_column($w['numbers'], 1));

        $this->assertSame(['lal', 'nil', 'shada', 'golapi', 'sonali'], array_column($w['colours'], 0));
        foreach ($w['colours'] as [$id, $word]) {
            $this->assertArrayHasKey($word, $listed, $word.' is not in the site\'s lists');
            $this->assertStringContainsString($id.": '#", $this->js('rong-cheno'), $id.': the game has this colour');
        }

        $this->assertCount(10, $w['shapes']);
        foreach ($w['shapes'] as $key => [$name, $english]) {
            foreach (explode(' ', $name) as $part) {
                $this->assertArrayHasKey($part, $listed, $part.' is not in the site\'s lists');
            }
            $this->assertSame($name, Normalizer::normalize($name, Normalizer::FORM_C));
            $this->assertNotSame('', $english);
            $this->assertMatchesRegularExpression('/\b'.$key.': \'/', $this->js('akar-melao'), $key.': the game draws this shape');
        }
    }
}
