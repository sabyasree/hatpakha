<?php

namespace App\Support;

use App\Models\PushSubscription;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * D494: the খেলাঘর's own reminder. It is OFF until the owner turns it on in /desk → নিজে থেকে চলা কাজ
 * (Handover::NOTES, `arcade_daily`), and while it is off this does nothing at all.
 *
 * One phone notice an evening, only to people who asked for game notices on their phone (the "games" topic of the
 * existing push opt-in), who played a খেলাঘর game in the last seven days and have played nothing today. Never more
 * than one a day, never to someone the day's other notice already reached, and it carries no invented number.
 */
class ArcadeReminders
{
    public static function daily(): int
    {
        if (! Handover::sends('arcade_daily') || ! WebPush::configured() || Arcade::playable() === []) {
            return 0;
        }
        $today = ArcadeScores::day();
        if (Setting::get('arcade.daily_sent_on') === $today) {
            return 0;
        }
        Setting::put('arcade.daily_sent_on', $today);
        $dailyWent = Setting::get('push.daily_sent_on') === $today;
        $busy = DB::table('arcade_scores')->where('day', $today)->distinct()->pluck('user_id')
            ->merge(DB::table('game_scores')->where('day', $today)->distinct()->pluck('user_id'))->unique();
        $due = DB::table('arcade_scores')->where('day', '>=', now('Asia/Kolkata')->subDays(7)->toDateString())->where('day', '<', $today)
            ->whereNotIn('user_id', $busy)->distinct()->limit(3000)->pluck('user_id');
        $message = [
            'title' => 'খেলাঘরে আজকের ধাঁধা এসে গেছে',
            'body' => 'আজকের নতুন ধাঁধাগুলো এখনও বাকি। দু মিনিটের খেলা।',
            'url' => Url::to('/khela/aaj').'?utm_source=hatpakha-push&utm_medium=push&utm_campaign=arcade-daily',
            'tag' => 'arcade', 'kind' => 'arcade',
        ];
        $sent = 0;
        foreach (PushSubscription::whereIn('user_id', $due)->whereJsonContains('topics', 'games')->get() as $sub) {
            if ($dailyWent && in_array('daily', (array) $sub->topics, true)) {
                continue;
            }
            $sent += WebPush::send($sub, $message) ? 1 : 0;
        }

        return $sent;
    }
}
