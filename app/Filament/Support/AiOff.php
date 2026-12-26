<?php

namespace App\Filament\Support;

use App\Ai\Claude;
use App\Ai\Team;
use Filament\Notifications\Notification;

/**
 * D512: no false success. A desk button that hands work to the AI team says "এখন হলো না" and why, in the
 * desk's language, when the AI is switched off, paused or has no key, instead of "the team has taken the job".
 */
class AiOff
{
    /** Jobs that need no AI (the same list as TeamJobs). */
    private const NO_AI = ['chief.check', 'chief.team_review', 'editor.followups'];

    /** A reason from Claude::blocked() and its kin (written in English for the logs), in the desk's language. */
    public static function say(?string $reason): string
    {
        $r = strtolower((string) $reason);

        return match (true) {
            str_contains($r, 'coloring') => __('রং করার ছবি আঁকানো এই সার্ভারে বন্ধ আছে। Claude-কে বলুন: ENV_FILE-এ COLORING_AI_DRAW।'),
            str_contains($r, 'switched off') => __('এআই বন্ধ আছে।'),
            str_contains($r, 'paused by an admin') => __('এআই থামানো আছে। সেটিং ও এআই → "এআই সেটিং ও খরচ" পাতা থেকে আবার চালু করা যায়।'),
            str_contains($r, 'not the live site') => __('এটি মূল সাইট নয়; এখানে এআই কাজ করে না, খরচও হয় না।'),
            str_contains($r, 'no api key') => __('এআই-এর চাবি এই সার্ভারে বসানো নেই। Claude-কে বলুন: ENV_FILE-এ ANTHROPIC_API_KEY।'),
            str_contains($r, 'no openai key') || str_contains($r, 'openai_image_model') => __('ছবি আঁকার এআই-এর চাবি এই সার্ভারে বসানো নেই। Claude-কে বলুন: ENV_FILE-এ OPENAI_API_KEY আর OPENAI_IMAGE_MODEL।'),
            str_contains($r, 'paused') || str_contains($r, 'থামানো') => __('দলের এই সদস্য এখন থামানো আছে। সেটিং ও এআই → "এআই দল" পাতা থেকে চালু করা যায়।'),
            default => (string) $reason,
        };
    }

    /** Why work handed to this member of the AI team would not be done now; null when it would. */
    public static function why(?string $agent = null, ?string $job = null): ?string
    {
        if ($agent && $job && in_array("{$agent}.{$job}", self::NO_AI, true)) {
            return null;
        }
        $why = Claude::blocked() ?? ($agent && Team::paused($agent) ? 'member paused' : null);

        return $why === null ? null : self::say($why);
    }

    /** True, with an honest notice shown, when the work would not be done. Call it before queueing the work. */
    public static function stops(?string $agent = null, ?string $job = null): bool
    {
        if (($why = self::why($agent, $job)) === null) {
            return false;
        }
        Notification::make()->title(__('এখন হলো না'))->body($why.' '.__('কাজটি নেওয়া হয়নি।'))->warning()->persistent()->send();

        return true;
    }
}
