<?php

/**
 * D494: পার্বণ কুইজ (Festival Quiz): NOT READY, on purpose.
 *
 * The only festival questions we may use are the 34 in database/content/arcade/quiz-general-bn.php (topic 'parbon':
 * 18 easy, 16 middle), read in the fact-check of 2026-12-25. An endless game needs 300 items
 * (ArcadeDeal::MIN_ENDLESS_ITEMS) and a daily one a year of days; 34 questions would come round again within a
 * week. No question is invented to fill the gap (real content only). The game opens when a checked list of about 300
 * festival questions exists (a content job: tithi, month, custom, place and food of each পার্বণ, each with a source).
 */
return [
    // no 'ready' key: not ready (see above)
    'fun' => null,
    'pool' => fn (string $level) => count(array_filter(array_merge(...array_values(require database_path('content/arcade/quiz-general-bn.php'))), fn (array $row) => $row[4] === 'parbon')),
    'pool_kind' => 'question',
];
