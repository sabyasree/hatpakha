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

    /**
     * D495: the week's result, by e-mail, on Sunday morning. OFF until the owner turns it on in /desk → নিজে থেকে
     * চলা কাজ (Handover::NOTES, `arcade_weekly`); while it is off this does nothing at all. To a player who scored
     * in the week that just ended, has a verified address, has not switched letters off and has not hidden their
     * name: their place and points in the league, nothing about anyone else. One letter a week at most (claimed
     * before it is sent), each with the one-click stop link the site's other notes use.
     */
    public static function weekly(): int
    {
        if (! Handover::noteSince('arcade_weekly') || ! BulkMail::real()) {
            return 0;
        }
        $week = WeeklyQuiz::week(now('Asia/Kolkata')->subDays(7));
        $rows = array_values(array_filter(GameScores::ranking('sweek', $week), fn ($r) => ! $r['hidden']));
        $users = \App\Models\User::whereIn('id', array_column($rows, 'user_id'))->get()->keyBy('id');
        $sent = 0;
        foreach ($rows as $i => $r) {
            $u = $users[$r['user_id']] ?? null;
            if (! $u || blank($u->email) || $u->mail_opt_out || $u->spam_reason || $u->game_blocked_at || $u->email_verified_at === null || $r['points'] < 1
                || ! ComeBack::claim('arcade_week', $u->id, $week, ['place' => $i + 1])) {
                continue;
            }
            $letter = new \App\Notifications\TemplateMail('arcade_week', ['{স্থান}' => Bn::num((string) ($i + 1)), '{পয়েন্ট}' => Bn::num(number_format($r['points'])),
                '{জন}' => Bn::num((string) count($rows)), '{বন্ধের_লিংক}' => ComeBack::stopLine($u)], Url::to('/khela/board'));
            $sent += (int) MailRetry::send(fn () => $u->notify($letter));
        }

        return $sent;
    }
}
