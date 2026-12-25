<?php

namespace Tests\Feature;

use App\Support\WordGame;
use Normalizer;
use Tests\TestCase;

/**
 * খেলাঘর (D494): the word, quiz and children's lists under database/content/arcade.
 * A game trusts these files blindly, so every rule a game leans on is checked here:
 * the shape of each row, NFC, no repeats, no empty values, one script per item,
 * the level rules, and exactly one right answer among the options.
 */
class ArcadeContentTest extends TestCase
{
    private const LEVELS = ['sohoj', 'majhari', 'kothin'];

    private const FILES = [
        'words-bn', 'synonyms-bn', 'antonyms-bn', 'rhymes-bn', 'misspellings-bn', 'sentences-bn', 'word-chain-bn',
        'juktakkhor-bn', 'words-en', 'five-letter-en', 'bn-en-pairs', 'odd-one-out', 'quiz-general-bn',
        'quiz-higher-lower', 'quiz-before-after', 'capitals', 'kids-bn', 'proverb-meanings-bn',
    ];

    /** Bengali letters and signs only: a single word, no space, no Latin letter, no digit. */
    private const BN_WORD = '/^[\x{0981}-\x{09E3}\x{200C}]+$/u';

    private static array $loaded = [];

    private function load(string $name): array
    {
        return self::$loaded[$name] ??= require database_path('content/arcade/'.$name.'.php');
    }

    private function letters(string $word): int
    {
        return count(WordGame::letters($word));
    }

    private function assertBnWord(string $word, string $where): void
    {
        $this->assertMatchesRegularExpression(self::BN_WORD, $word, $where.': not a plain Bengali word: '.$word);
    }

    /** Bengali text: no Latin letter anywhere. */
    private function assertBnText(string $text, string $where): void
    {
        $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $text, $where.': Latin letters in Bengali text: '.$text);
        $this->assertMatchesRegularExpression('/[\x{0985}-\x{09B9}০-৯]/u', $text, $where.': no Bengali in: '.$text);
    }

    private function assertLevels(array $data, string $where): void
    {
        $this->assertSame(self::LEVELS, array_keys($data), $where.': the three levels, in order');
    }

    public function test_every_file_loads_quietly_and_holds_only_clean_text(): void
    {
        $found = array_map(fn (string $p): string => basename($p, '.php'), glob(database_path('content/arcade/*.php')));
        sort($found);
        $expected = self::FILES;
        sort($expected);
        // the lists of this test must all be there; a game's own data file (checked by that game's test) may sit beside them
        $this->assertSame([], array_values(array_diff($expected, $found)), 'An arcade list is missing');

        foreach (self::FILES as $name) {
            ob_start();
            $data = require database_path('content/arcade/'.$name.'.php');
            $printed = ob_get_clean();
            $this->assertSame('', $printed, $name.' prints something');
            $this->assertIsArray($data, $name);
            $this->assertNotEmpty($data, $name);

            $bad = [];
            array_walk_recursive($data, function ($value, $key) use (&$bad): void {
                foreach ([$value, $key] as $v) {
                    if (! is_string($v)) {
                        continue;
                    }
                    if ($v === '' || trim($v) !== $v || ! Normalizer::isNormalized($v, Normalizer::FORM_C) || preg_match('/\s{2}|[\x{00A0}\x{200B}\x{200D}\x{FEFF}]/u', $v)) {
                        $bad[] = $v;
                    }
                }
            });
            $this->assertSame([], $bad, $name.': empty, untrimmed, non-NFC or oddly spaced text');
        }
    }

    public function test_bengali_words_follow_the_level_rules(): void
    {
        $data = $this->load('words-bn');
        $this->assertLevels($data, 'words-bn');
        $seen = [];
        foreach ($data as $level => $rows) {
            $this->assertGreaterThanOrEqual(600, count($rows), 'words-bn '.$level);
            foreach ($rows as $row) {
                $this->assertCount(3, $row);
                [$word, $n, $source] = $row;
                $this->assertBnWord($word, 'words-bn');
                $this->assertSame($word, implode('', WordGame::letters($word)), $word);
                $this->assertSame($this->letters($word), $n, 'Letter count of '.$word);
                $this->assertContains($source, ['word-game', 'word-game-hard', 'akshorjal', 'learn-course', 'one-word', 'new'], $word);
                $this->assertArrayNotHasKey($word, $seen, 'Listed twice: '.$word);
                $seen[$word] = true;
                $joined = str_contains($word, "\u{09CD}");
                $ok = match ($level) {
                    'sohoj' => $n >= 2 && $n <= 3 && ! $joined,
                    'majhari' => $n === 4 || ($n === 3 && $joined),
                    'kothin' => $n >= 4 && $n <= 6,
                };
                $this->assertTrue($ok, $word.' ('.$n.') does not belong in '.$level);
            }
        }
        // Where this server's ICU counts a conjunct as one cluster, its count agrees with ours for plain words.
        if (grapheme_strlen('ক্ষমা') === 2) {
            foreach ($data['sohoj'] as [$word, $n]) {
                $this->assertSame($n, grapheme_strlen($word), $word);
            }
        }
    }

    public function test_the_word_chain_can_always_go_on(): void
    {
        $chain = $this->load('word-chain-bn');
        $this->assertSame(['words', 'by_first'], array_keys($chain));
        $this->assertGreaterThanOrEqual(1500, count($chain['words']));
        $listed = 0;
        foreach ($chain['by_first'] as $letter => $words) {
            $this->assertSame(1, $this->letters((string) $letter), 'One letter: '.$letter);
            foreach ($words as $word) {
                $this->assertSame($letter, $chain['words'][$word][0], $word);
                $listed++;
            }
        }
        $this->assertSame(count($chain['words']), $listed);
        foreach ($chain['words'] as $word => [$first, $last, $level]) {
            $this->assertStringStartsWith($first, $word);
            $this->assertStringContainsString($last, WordGame::letters($word)[$this->letters($word) - 1], $word);
            $this->assertArrayHasKey($last, $chain['by_first'], 'No word starts with the last letter of '.$word);
            $this->assertContains($level, self::LEVELS);
        }
    }

    public function test_synonyms_and_antonyms_are_clean_pairs(): void
    {
        $syn = $this->load('synonyms-bn');
        $this->assertLevels($syn, 'synonyms-bn');
        $pairs = [];
        foreach ($syn as $level => $rows) {
            foreach ($rows as $row) {
                $this->assertCount(2, $row);
                [$a, $b] = $row;
                $this->assertBnWord($a, 'synonyms-bn');
                $this->assertBnWord($b, 'synonyms-bn');
                $this->assertNotSame($a, $b);
                $key = $a < $b ? $a.'|'.$b : $b.'|'.$a;
                $this->assertArrayNotHasKey($key, $pairs, 'Synonym pair listed twice: '.$key);
                $pairs[$key] = true;
            }
        }
        $this->assertGreaterThanOrEqual(300, count($pairs));

        $ant = $this->load('antonyms-bn');
        $this->assertLevels($ant, 'antonyms-bn');
        $words = [];
        $count = 0;
        foreach ($ant as $rows) {
            foreach ($rows as $row) {
                $this->assertCount(2, $row);
                foreach ($row as $word) {
                    $this->assertBnWord($word, 'antonyms-bn');
                    $this->assertArrayNotHasKey($word, $words, 'Antonym word used twice: '.$word);
                    $words[$word] = true;
                }
                $count++;
            }
        }
        $this->assertGreaterThanOrEqual(300, $count);

        // A pair of opposites must never also be offered as a pair that means the same.
        foreach ($ant as $rows) {
            foreach ($rows as [$a, $b]) {
                $this->assertArrayNotHasKey($a < $b ? $a.'|'.$b : $b.'|'.$a, $pairs, $a.' / '.$b.' is in both lists');
            }
        }
    }

    public function test_rhyme_groups_never_share_a_sound_or_a_word(): void
    {
        $groups = $this->load('rhymes-bn');
        $this->assertGreaterThanOrEqual(120, count($groups));
        $sounds = [];
        $words = [];
        foreach ($groups as $row) {
            $this->assertCount(2, $row);
            [$sound, $list] = $row;
            $this->assertBnText($sound, 'rhymes-bn');
            $this->assertArrayNotHasKey($sound, $sounds, 'Rhyme sound in two groups: '.$sound);
            $sounds[$sound] = true;
            $this->assertGreaterThanOrEqual(3, count($list), $sound);
            foreach ($list as $word) {
                $this->assertBnWord($word, 'rhymes-bn');
                $this->assertArrayNotHasKey($word, $words, 'Rhyme word in two groups: '.$word);
                $words[$word] = true;
            }
        }
    }

    public function test_misspellings_come_from_the_checked_spelling_lists(): void
    {
        $data = $this->load('misspellings-bn');
        $this->assertLevels($data, 'misspellings-bn');
        $source = [];
        foreach (['spelling', 'spelling-2'] as $file) {
            foreach (require database_path('content/'.$file.'.php') as $row) {
                $source[$row[0]] = true;
            }
        }
        $seen = [];
        foreach ($data as $level => $rows) {
            $this->assertGreaterThanOrEqual(300, count($rows), 'misspellings-bn '.$level);
            foreach ($rows as [$right, $wrong, $note]) {
                $this->assertArrayHasKey($right, $source, $right);
                $this->assertArrayNotHasKey($right, $seen, 'Listed twice: '.$right);
                $seen[$right] = true;
                $this->assertCount(3, $wrong, $right);
                $this->assertCount(3, array_unique($wrong), $right);
                $this->assertNotContains($right, $wrong, 'The right spelling is among the wrong ones: '.$right);
                $this->assertNotSame('', $note);
                $n = $this->letters($right);
                $joined = str_contains($right, "\u{09CD}");
                $this->assertSame($n >= 4 ? 'kothin' : ($n === 3 && $joined ? 'majhari' : 'sohoj'), $level, $right);
            }
        }
        $this->assertCount(count($source), $seen, 'Every checked spelling is used once');
    }

    public function test_sentences_have_the_words_their_level_asks_for(): void
    {
        $data = $this->load('sentences-bn');
        $this->assertLevels($data, 'sentences-bn');
        $seen = [];
        $total = 0;
        foreach ($data as $level => $rows) {
            $this->assertGreaterThanOrEqual(120, count($rows), 'sentences-bn '.$level);
            foreach ($rows as $row) {
                $this->assertCount(2, $row);
                [$sentence, $words] = $row;
                $this->assertBnText($sentence, 'sentences-bn');
                $this->assertSame($sentence, implode(' ', $words).'।', $sentence);
                $this->assertArrayNotHasKey($sentence, $seen, 'Sentence listed twice: '.$sentence);
                $seen[$sentence] = true;
                $n = count($words);
                $this->assertSame(match (true) { $n === 4 => 'sohoj', $n === 5 => 'majhari', $n === 6, $n === 7 => 'kothin', default => 'none' }, $level, $sentence);
                $this->assertGreaterThan(1, count(array_unique($words)), $sentence);
                $total++;
            }
        }
        $this->assertGreaterThanOrEqual(400, $total);
    }

    public function test_conjuncts_are_built_from_their_parts_and_shown_in_their_examples(): void
    {
        $rows = $this->load('juktakkhor-bn');
        $this->assertGreaterThanOrEqual(150, count($rows));
        $seen = [];
        foreach ($rows as $row) {
            $this->assertCount(3, $row);
            [$conjunct, $parts, $examples] = $row;
            $this->assertArrayNotHasKey($conjunct, $seen, 'Conjunct listed twice: '.$conjunct);
            $seen[$conjunct] = true;
            $this->assertGreaterThanOrEqual(2, count($parts), $conjunct);
            $this->assertTrue(count($examples) >= 1 && count($examples) <= 2, $conjunct);
            $this->assertCount(count($examples), array_unique($examples), $conjunct);
            foreach ($examples as $word) {
                $this->assertBnWord($word, 'juktakkhor-bn');
                // The conjunct itself, not a part of a bigger one (ন্ত inside ন্ত্র does not count).
                $this->assertMatchesRegularExpression('/(?<!\x{09CD})'.preg_quote($conjunct, '/').'(?!\x{09CD})/u', $word, $word.' does not show '.$conjunct);
            }
        }
    }

    public function test_english_words_are_plain_lower_case_and_of_the_right_length(): void
    {
        $data = $this->load('words-en');
        $this->assertLevels($data, 'words-en');
        $seen = [];
        foreach ($data as $level => $words) {
            $this->assertGreaterThanOrEqual(800, count($words), 'words-en '.$level);
            foreach ($words as $word) {
                $this->assertMatchesRegularExpression('/^[a-z]+$/', $word);
                $this->assertArrayNotHasKey($word, $seen, 'Listed twice: '.$word);
                $seen[$word] = true;
                $n = strlen($word);
                $this->assertSame($n <= 2 || $n > 7 ? 'none' : ($n <= 4 ? 'sohoj' : ($n === 5 ? 'majhari' : 'kothin')), $level, $word);
            }
        }

        $five = $this->load('five-letter-en');
        $this->assertSame(['answers', 'allowed'], array_keys($five));
        $this->assertGreaterThanOrEqual(500, count($five['answers']));
        $allowed = array_flip($five['allowed']);
        $this->assertCount(count($five['allowed']), $allowed, 'An allowed guess is listed twice');
        $this->assertCount(count($five['answers']), array_unique($five['answers']), 'An answer is listed twice');
        foreach ($five['allowed'] as $word) {
            $this->assertMatchesRegularExpression('/^[a-z]{5}$/', $word);
        }
        foreach ($five['answers'] as $word) {
            $this->assertArrayHasKey($word, $allowed, 'Answer cannot be guessed: '.$word);
            $this->assertArrayHasKey($word, $seen, 'Answer is not a common word: '.$word);
        }
    }

    public function test_bengali_english_pairs_have_one_meaning_each(): void
    {
        $data = $this->load('bn-en-pairs');
        $this->assertLevels($data, 'bn-en-pairs');
        $bn = [];
        $en = [];
        foreach ($data as $rows) {
            foreach ($rows as $row) {
                $this->assertCount(3, $row);
                [$b, $e, $source] = $row;
                $this->assertBnWord($b, 'bn-en-pairs');
                $this->assertMatchesRegularExpression('/^[a-z]+( [a-z]+)*$/', $e, $b);
                $this->assertContains($source, ['learn-course', 'learn-bengali', 'new'], $b);
                $this->assertArrayNotHasKey($b, $bn, 'Bengali word twice: '.$b);
                $this->assertArrayNotHasKey($e, $en, 'English word twice: '.$e);
                $bn[$b] = $en[$e] = true;
            }
        }
        $this->assertGreaterThanOrEqual(400, count($bn));
    }

    public function test_odd_one_out_sets_have_four_different_items_and_a_reason(): void
    {
        $data = $this->load('odd-one-out');
        $this->assertSame(['bn', 'en'], array_keys($data));
        foreach ($data as $lang => $levels) {
            $this->assertLevels($levels, 'odd-one-out '.$lang);
            $seen = [];
            foreach ($levels as $level => $rows) {
                $this->assertGreaterThanOrEqual(300, count($rows), 'odd-one-out '.$lang.' '.$level);
                foreach ($rows as $row) {
                    $this->assertCount(3, $row);
                    [$items, $odd, $reason] = $row;
                    $this->assertCount(4, $items);
                    $this->assertCount(4, array_unique($items), implode(' ', $items));
                    $this->assertContains($odd, [0, 1, 2, 3]);
                    $this->assertStringContainsString($items[$odd], $reason, 'The reason names the odd one');
                    foreach ($items as $item) {
                        if ($lang === 'bn') {
                            $this->assertBnText($item, 'odd-one-out');
                        } else {
                            $this->assertMatchesRegularExpression('/^[a-z]+$/', $item);
                        }
                    }
                    if ($lang === 'bn') {
                        $this->assertBnText($reason, 'odd-one-out');
                    } else {
                        $this->assertDoesNotMatchRegularExpression('/[\x{0980}-\x{09FF}]/u', $reason);
                    }
                    $sorted = $items;
                    sort($sorted);
                    $key = implode('|', $sorted);
                    $this->assertArrayNotHasKey($key, $seen, 'Same four twice: '.$key);
                    $seen[$key] = true;
                }
            }
        }
    }

    public function test_quiz_questions_have_four_options_and_one_right_answer(): void
    {
        $data = $this->load('quiz-general-bn');
        $this->assertLevels($data, 'quiz-general-bn');
        $seen = [];
        foreach ($data as $level => $rows) {
            $this->assertGreaterThanOrEqual(80, count($rows), 'quiz-general-bn '.$level);   // after the second fact-check a list is as long as its checked facts, never padded
            foreach ($rows as $row) {
                $this->assertCount(5, $row);
                [$question, $options, $right, $why, $topic] = $row;
                $this->assertArrayNotHasKey($question, $seen, 'Question twice: '.$question);
                $seen[$question] = true;
                $this->assertStringEndsWith('?', $question);
                $this->assertCount(4, $options, $question);
                $this->assertCount(4, array_unique($options), 'Two options are the same: '.$question);
                $this->assertContains($right, [0, 1, 2, 3], $question);
                $this->assertSame(1, count(array_keys($options, $options[$right], true)), $question);
                $this->assertGreaterThan(5, mb_strlen($why), $question);
                $this->assertContains($topic, ['bhasha', 'sahitya', 'bhugol', 'bigyan', 'parbon', 'itihas', 'rajdhani'], $question);
                foreach ([$question, $why, ...$options] as $text) {
                    $this->assertBnText($text, 'quiz-general-bn');
                }
            }
        }
        $this->assertGreaterThanOrEqual(300, count($seen));
    }

    public function test_capitals_are_listed_once_and_feed_the_quiz(): void
    {
        $data = $this->load('capitals');
        $this->assertSame(['countries', 'states'], array_keys($data));
        $quiz = [];
        foreach ($this->load('quiz-general-bn') as $rows) {
            foreach ($rows as [$question, $options, $right, , $topic]) {
                if ($topic === 'rajdhani') {
                    $quiz[$question] = $options[$right];
                }
            }
        }
        $places = [];
        foreach ($data as $kind => $rows) {
            $this->assertGreaterThanOrEqual(25, count($rows), $kind);
            foreach ($rows as $row) {
                $this->assertCount(3, $row);
                [$place, $capital, $level] = $row;
                $this->assertBnText($place, 'capitals');
                $this->assertBnText($capital, 'capitals');
                $this->assertContains($level, self::LEVELS);
                $this->assertArrayNotHasKey($place, $places, 'Listed twice: '.$place);
                $places[$place] = true;
                $asked = array_filter($quiz, fn (string $q): bool => str_starts_with($q, $place), ARRAY_FILTER_USE_KEY);
                $this->assertSame([$capital], array_values($asked), 'The quiz gives another capital for '.$place);
            }
        }
        $this->assertCount(count($places), $quiz);
    }

    public function test_higher_lower_pairs_have_a_clear_winner(): void
    {
        $data = $this->load('quiz-higher-lower');
        $this->assertSame(['categories', 'pairs'], array_keys($data));
        $this->assertLevels($data['pairs'], 'quiz-higher-lower');
        $figures = [];
        $seen = [];
        foreach ($data['categories'] as $id => $category) {
            $this->assertCount(4, $category);
            [$question, $unit, $ratio, $source] = $category;
            $this->assertBnText($question, 'quiz-higher-lower');
            $this->assertBnText($unit, 'quiz-higher-lower');
            $this->assertGreaterThan(1, $ratio);
            $this->assertNotSame('', $source);
        }
        foreach ($data['pairs'] as $level => $rows) {
            $this->assertGreaterThanOrEqual(100, count($rows), 'quiz-higher-lower '.$level);
            foreach ($rows as $row) {
                $this->assertCount(5, $row);
                [$id, $a, $va, $b, $vb] = $row;
                $this->assertArrayHasKey($id, $data['categories']);
                $this->assertIsInt($va);
                $this->assertIsInt($vb);
                $this->assertGreaterThan(0, min($va, $vb));
                $this->assertNotSame($a, $b);
                $r = max($va, $vb) / min($va, $vb);
                $this->assertGreaterThanOrEqual($data['categories'][$id][2], $r, $a.' / '.$b.' are too close to call');
                $this->assertSame($r >= 2 ? 'sohoj' : ($r >= 1.3 ? 'majhari' : 'kothin'), $level, $a.' / '.$b);
                foreach ([[$a, $va], [$b, $vb]] as [$label, $value]) {
                    $this->assertBnText($label, 'quiz-higher-lower');
                    $this->assertSame($figures[$id][$label] ??= $value, $value, 'Two figures for '.$label);
                }
                $key = $id.'|'.($a < $b ? $a.'|'.$b : $b.'|'.$a);
                $this->assertArrayNotHasKey($key, $seen, 'Pair twice: '.$key);
                $seen[$key] = true;
            }
        }
        $this->assertGreaterThanOrEqual(200, count($seen));
    }

    public function test_dated_events_are_in_order_and_listed_once(): void
    {
        $rows = $this->load('quiz-before-after');
        $this->assertGreaterThanOrEqual(240, count($rows));
        $seen = [];
        $last = 0;
        $years = [];
        foreach ($rows as $row) {
            $this->assertCount(2, $row);
            [$event, $year] = $row;
            $this->assertBnText($event, 'quiz-before-after');
            $this->assertIsInt($year);
            $this->assertTrue($year >= 1000 && $year <= 2025, $event);
            $this->assertGreaterThanOrEqual($last, $year, 'Out of order: '.$event);
            $last = $year;
            $this->assertArrayNotHasKey($event, $seen, 'Event twice: '.$event);
            $seen[$event] = true;
            $years[$year] = true;
        }
        $this->assertGreaterThanOrEqual(150, count($years), 'Enough different years to pair');
    }

    public function test_the_childrens_lists_match_the_checked_alphabet_and_numbers(): void
    {
        $kids = $this->load('kids-bn');
        $this->assertSame(['letters', 'numbers', 'colours', 'shapes'], array_keys($kids));

        $alphabet = require database_path('content/bornomala.php');
        $this->assertCount(count($alphabet), $kids['letters']);
        foreach ($kids['letters'] as $i => $row) {
            $this->assertSame([$alphabet[$i][0], $alphabet[$i][1], $alphabet[$i][2], $alphabet[$i][3]], $row);
            $this->assertStringContainsString($row[0], $row[1], 'The word shows the letter '.$row[0]);
            $this->assertContains($row[3], ['vowel', 'consonant']);
        }
        $this->assertCount(count($kids['letters']), array_unique(array_column($kids['letters'], 0)));

        $this->assertCount(20, $kids['numbers']);
        foreach ($kids['numbers'] as $i => [$n, $digits, $word, $english]) {
            $this->assertSame($i + 1, $n);
            $this->assertSame((string) $n, strtr($digits, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));
            $this->assertSame(\App\Support\BengaliBasics::NUMBERS[$n], $word);
            $this->assertMatchesRegularExpression('/^[a-z]+$/', $english);
        }

        foreach (['colours', 'shapes'] as $list) {
            $this->assertGreaterThanOrEqual(8, count($kids[$list]), $list);
            $this->assertCount(count($kids[$list]), array_unique(array_column($kids[$list], 0)), $list);
            $this->assertCount(count($kids[$list]), array_unique(array_column($kids[$list], 1)), $list);
            foreach ($kids[$list] as [$bn, $en]) {
                $this->assertBnWord($bn, $list);
                $this->assertMatchesRegularExpression('/^[a-z]+( [a-z]+)?$/', $en);
            }
        }
    }

    public function test_proverb_meanings_follow_the_checked_proverbs(): void
    {
        $rows = $this->load('proverb-meanings-bn');
        $proverbs = require database_path('content/proverbs.php');
        $this->assertCount(count($proverbs), $rows);
        $this->assertGreaterThanOrEqual(300, count($rows));
        foreach ($rows as $i => $row) {
            $this->assertSame([$proverbs[$i][0], $proverbs[$i][2]], $row);
            $this->assertGreaterThan(5, mb_strlen($row[1]), $row[0]);
        }
    }
}
