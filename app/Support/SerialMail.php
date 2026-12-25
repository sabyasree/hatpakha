<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Serial;
use App\Notifications\NewEpisode;
use App\Notifications\TemplateMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

/**
 * Part D: a reader without an account follows a serial by e-mail, from the end of an episode (research: "the next
 * episode is out" is the note that most reliably brings a reader back). Behind the switch "guest_follow"
 * (Handover::NOTES), OFF until the owner switches it on: while off there is no form, the address refuses, and no
 * episode news goes to these addresses. An address gets nothing but one confirmation letter until its owner clicks
 * the link in it; every episode letter carries a one-click stop. Members keep the existing follow (D108).
 */
final class SerialMail
{
    public static function on(): bool
    {
        return Handover::sends('guest_follow');
    }

    /**
     * A guest asked. The answer is the same whatever happens (no way to learn whether an address is known).
     * One confirmation letter an address and serial a day.
     */
    public static function ask(Serial $serial, string $email): void
    {
        $email = mb_strtolower(trim($email));
        $row = DB::table('serial_mail_follows')->where(['serial_id' => $serial->id, 'email' => $email])->first();
        if ($row?->confirmed_at) {
            return;
        }
        if (! $row) {
            DB::table('serial_mail_follows')->insertOrIgnore(['serial_id' => $serial->id, 'email' => $email, 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('serial_mail_follows')->where(['serial_id' => $serial->id, 'email' => $email])->first();
        }
        if (! $row || ! RateLimiter::attempt('serial-mail:'.hash('sha256', $serial->id.'|'.$email), 1, fn () => true, 86400)) {
            return;
        }
        $url = URL::temporarySignedRoute('serial.mail.confirm', now()->addDays(7), ['follow' => $row->id]);
        rescue(fn () => Notification::route('mail', $email)->notify(new TemplateMail('serial_mail_confirm', ['{ধারাবাহিক}' => $serial->title], $url)), null, true);
    }

    public static function confirm(int $id): ?Serial
    {
        $row = DB::table('serial_mail_follows')->where('id', $id)->first();
        if (! $row) {
            return null;
        }
        DB::table('serial_mail_follows')->where('id', $id)->whereNull('confirmed_at')->update(['confirmed_at' => now(), 'updated_at' => now()]);

        return Serial::find($row->serial_id);
    }

    public static function stop(int $id): void
    {
        DB::table('serial_mail_follows')->where('id', $id)->delete();
    }

    /**
     * A new episode is out: the confirmed addresses hear of it (called from FollowNotifier, once a piece).
     * $skip: addresses of members already told through their account.
     *
     * @param  array<string>  $skip
     */
    public static function tell(Post $post, array $skip = []): int
    {
        if (! self::on() || ! $post->serial_id || ! $post->serial) {
            return 0;
        }
        $skip = array_map('mb_strtolower', $skip);
        $sent = 0;
        foreach (DB::table('serial_mail_follows')->where('serial_id', $post->serial_id)->whereNotNull('confirmed_at')->limit(2000)->get() as $row) {
            if (in_array($row->email, $skip, true) || DB::table('newsletter_subscribers')->where('email', $row->email)->where('suppressed', true)->exists()) {
                continue;   // D271: never to an address that bounced or complained
            }
            $stop = URL::signedRoute('serial.mail.stop', ['follow' => $row->id]);
            $sent += (int) rescue(fn () => Notification::route('mail', $row->email)->notify(new NewEpisode($post, $stop)) ?? true, false, false);
        }

        return $sent;
    }
}
