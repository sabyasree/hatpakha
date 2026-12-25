<?php

namespace App\Console\Commands;

use App\Support\ArcadeDeal;
use Illuminate\Console\Command;

/**
 * D496: makes and keeps what the খেলাঘর's pages would otherwise make on a reader's first visit: every game's পথ of
 * stages (ধাপে ধাপে alone takes about 2.5 seconds) and the day's puzzles. A release clears the cache, so the deploy
 * runs this before the site comes back up; the nightly dealing runs the same. Safe to run at any time: what is
 * already kept is left alone.
 */
class ArcadeWarm extends Command
{
    protected $signature = 'hatpakha:arcade-warm';

    protected $description = 'Make and keep the arcade games\' stage lists and the day\'s puzzles, so no reader waits for them';

    public function handle(): int
    {
        $t = microtime(true);
        [$stages, $days] = ArcadeDeal::warm();
        $this->info(sprintf('Arcade: %d stage lists and %d daily puzzles ready in %.1f s.', $stages, $days, microtime(true) - $t));

        return self::SUCCESS;
    }
}
