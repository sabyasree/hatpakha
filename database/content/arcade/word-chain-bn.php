<?php

/**
 * খেলাঘর (D494): the letter index for শব্দ-শিকল (the next word starts with the last letter of this one).
 * Returns ['words' => [word => [first letter, last letter, level]], 'by_first' => [letter => [words]]].
 * The first letter is the first consonant or vowel of the word; the last letter is the last consonant (or vowel) of
 * its last অক্ষর, without the vowel sign (নদী -> দ, বৃষ্টি -> ট, বই -> ই). Words ending in ং, ঃ or ৎ are left out, and
 * so is any word whose last letter starts no word here (the chain could not go on from it).
 * Nothing is new and nothing is stored: the index is worked out from words-bn.php every time this file is loaded
 * (a few milliseconds; the game should cache the result). On 2026-12-25: 2025 words under 40 start letters,
 * 222 words left out as dead ends.
 */
return (static function (): array {
    $letter = '[\x{0995}-\x{09B9}\x{09CE}\x{09DC}-\x{09DF}]\x{09BC}?';
    $split = '/'.$letter.'(?:\x{09CD}'.$letter.')*[\x{09BE}-\x{09CC}\x{09D7}]*[\x{0981}-\x{0983}]*|[\x{0985}-\x{0994}][\x{0981}-\x{0983}]*|\X/u';
    $base = '/[\x{0985}-\x{0994}\x{0995}-\x{09B9}\x{09DC}-\x{09DF}]\x{09BC}?/u';
    $words = [];
    foreach (require __DIR__.'/words-bn.php' as $level => $rows) {
        foreach ($rows as [$word]) {
            preg_match_all($split, $word, $m);
            $last = end($m[0]);
            if (preg_match('/[\x{0982}\x{0983}\x{09CE}]$/u', $last) || ! preg_match($base, $m[0][0], $first) || ! preg_match_all($base, $last, $ends)) {
                continue;
            }
            $words[$word] = [$first[0], end($ends[0]), $level];
        }
    }
    $starts = array_flip(array_map(static fn (array $w): string => $w[0], $words));
    $words = array_filter($words, static fn (array $w): bool => isset($starts[$w[1]]));
    $byFirst = [];
    foreach ($words as $word => [$first]) {
        $byFirst[$first][] = $word;
    }
    ksort($byFirst);

    return ['words' => $words, 'by_first' => $byFirst];
})();
