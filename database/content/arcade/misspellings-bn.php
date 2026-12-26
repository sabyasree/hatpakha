<?php

/**
 * খেলাঘর (D494): common misspellings for বানান দৌড় and বানান-গোয়েন্দা.
 * Returns ['sohoj' => rows, 'majhari' => rows, 'kothin' => rows]; each row: [correct spelling, [three wrong spellings], note].
 *
 * Nothing is new here: the rows are read from the checked বানান-যাচাই lists (../spelling.php and ../spelling-2.php)
 * every time this file is loaded, so a correction made there reaches the arcade too.
 * Level rule (by the correct word, counted in অক্ষর, a conjunct counting as one): sohoj = 2 letters, or 3 letters with
 * no conjunct; majhari = 3 letters with a conjunct; kothin = 4 letters or more.
 * Counts on 2026-12-25: sohoj 334, majhari 387, kothin 413 (ArcadeContentTest asks for at least 300 in each).
 */
return (static function (): array {
    $letter = '[\x{0995}-\x{09B9}\x{09CE}\x{09DC}-\x{09DF}]\x{09BC}?';
    $count = static fn (string $w): int => (int) preg_match_all('/'.$letter.'(?:\x{09CD}'.$letter.')*[\x{09BE}-\x{09CC}\x{09D7}]*[\x{0981}-\x{0983}]*|[\x{0985}-\x{0994}][\x{0981}-\x{0983}]*|\X/u', $w);
    $out = ['sohoj' => [], 'majhari' => [], 'kothin' => []];
    $seen = [];
    foreach ([__DIR__.'/../spelling.php', __DIR__.'/../spelling-2.php'] as $file) {
        foreach (require $file as [$right, $wrong, $note]) {
            if (isset($seen[$right])) {
                continue;
            }
            $seen[$right] = true;
            $n = $count($right);
            $joined = str_contains($right, "\u{09CD}");
            $level = $n >= 4 ? 'kothin' : ($n === 3 && $joined ? 'majhari' : 'sohoj');
            $out[$level][] = [$right, array_values($wrong), $note];
        }
    }

    return $out;
})();
