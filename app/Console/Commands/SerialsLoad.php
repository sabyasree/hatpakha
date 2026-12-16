<?php

namespace App\Console\Commands;

use App\Support\SerialShelf;
use Illuminate\Console\Command;

/**
 * D437: loads the ready-written serials of database/serials/ into the site, one episode a day from tomorrow morning.
 * Safe to run again: nothing is made twice, nothing that exists is changed, an incomplete folder is skipped whole.
 */
class SerialsLoad extends Command
{
    protected $signature = 'hatpakha:serials-load {--dry : check the folders and say what would be loaded, change nothing} {--path= : another folder than database/serials}';

    protected $description = 'Ready-written serials (database/serials) → desk serials, one episode a day (safe to re-run)';

    public function handle(): int
    {
        foreach (SerialShelf::load($this->option('path') ?: null, (bool) $this->option('dry')) as $line) {
            $this->line($line);
        }

        return self::SUCCESS;
    }
}
