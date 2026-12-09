<?php

namespace App\Support;

use App\Models\EditorTask;
use Illuminate\Support\Facades\DB;

/**
 * D399: what the privacy policy (section ৯) promises to delete, deleted. Runs nightly with the other clean-ups
 * (reading history, site errors, old letters).
 */
final class Retention
{
    public static function prune(): void
    {
        // Which newsletter link was tapped: a year, then gone.
        DB::table('newsletter_clicks')->where('created_at', '<', now()->subYear())->delete();
        // A help-chat question passed to the editor: a year after it was answered.
        EditorTask::where('type', 'question')->where('status', '!=', 'open')->where('done_at', '<', now()->subYear())->delete();
    }
}
