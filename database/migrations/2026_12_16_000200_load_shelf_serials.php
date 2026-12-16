<?php

use Illuminate\Database\Migrations\Migration;

/**
 * D437 (owner, 2026-12-16: "give me 50 episodes serials… do that data migration and add into live site"): the
 * ready-written serials in database/serials/ are loaded, one episode a day from tomorrow morning. Safe to run again
 * (php artisan hatpakha:serials-load): nothing is made twice and nothing already there is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        try {
            foreach (\App\Support\SerialShelf::load() as $line) {
                echo '  '.$line.PHP_EOL;
            }
        } catch (\Throwable $e) {   // a release is never stopped by this: the command can be run again by hand
            report($e);
            echo '  serials not loaded: '.$e->getMessage().PHP_EOL;
        }
    }

    public function down(): void {}
};
