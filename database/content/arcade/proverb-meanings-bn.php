<?php

/**
 * খেলাঘর (D494): proverbs with their meanings, for a "প্রবাদের মানে" round in the quiz games.
 * Each row: [the proverb, its plain one-line meaning]. No levels.
 * Nothing is new: the rows are read from the checked প্রবাদ পূরণ list (../proverbs.php) every time this file is loaded,
 * so a correction made there reaches the arcade too. Count on 2026-12-25: 507.
 */
return array_map(static fn (array $row): array => [$row[0], $row[2]], require __DIR__.'/../proverbs.php');
