<?php

/**
 * D494: মানচিত্র (Map Quiz): NOT READY, on purpose.
 *
 * A map quiz needs drawn borders, and a border drawn by hand cannot be promised right; a wrong map of India or of a
 * district is a public error (and a disputed line is worse). So no outline is drawn. The fallback, a capitals quiz from
 * database/content/arcade/capitals.php (fact-checked 2026-12-25: 79 countries, 26 states), has 105 places: asked both
 * ways that is 210 questions, under the 300 an endless game needs (ArcadeDeal::MIN_ENDLESS_ITEMS). The capitals are
 * already asked in the general quiz file. The game opens when either (a) outlines come from an official, licensed
 * source (Survey of India / state GIS) and are checked by a person, or (b) the checked places list reaches 150.
 */
return [
    // no 'ready' key: not ready (see above)
    'fun' => null,
    'pool' => fn (string $level) => 2 * array_sum(array_map('count', require database_path('content/arcade/capitals.php'))),
    'pool_kind' => 'question',
];
