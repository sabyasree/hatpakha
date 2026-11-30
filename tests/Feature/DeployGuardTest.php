<?php

namespace Tests\Feature;

use Tests\TestCase;

/** D355: the every-minute scheduler waits while a release copies files (a half-copied vendor/ crashed a job, 2026-12-01). */
class DeployGuardTest extends TestCase
{
    public function test_the_scheduler_waits_while_a_release_copies_files(): void
    {
        $artisan = file_get_contents(base_path('artisan'));
        $guard = strpos($artisan, "storage/framework/deploying");
        $this->assertNotFalse($guard);
        $this->assertLessThan(strpos($artisan, "require __DIR__.'/vendor/autoload.php'"), $guard, 'Checked before any vendor file is loaded');
        $this->assertStringContainsString("=== 'schedule:run'", $artisan, 'Only the scheduler waits; other commands run as usual');
        $this->assertStringContainsString('< 1800', $artisan, 'A marker left by a stopped release is ignored after 30 minutes');

        $deploy = file_get_contents(base_path('.github/workflows/deploy.yml'));
        $set = strpos($deploy, 'touch storage/framework/deploying');
        $this->assertNotFalse($set);
        $this->assertLessThan(strpos($deploy, 'rsync -az --delete'), $set, 'Set before the upload');
        $this->assertGreaterThan(strpos($deploy, 'php artisan up;'), strpos($deploy, 'rm -f storage/framework/deploying'), 'Removed once the site is back');
    }
}
