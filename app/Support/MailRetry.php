<?php

namespace App\Support;

/**
 * D427 (owner sent the site errors of 14 December: "451 4.4.2 Timeout waiting for data from client" in PieceLive and
 * CommentNews): a mail service closes a connection left idle between two letters, and the next letter fails on it.
 * One more try on a fresh connection; a second failure is reported and the caller decides what to do.
 */
final class MailRetry
{
    public static function send(callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (\Throwable $first) {
            rescue(function () {
                foreach (array_keys((array) config('mail.mailers')) as $name) {
                    app('mail.manager')->purge($name);   // the next letter opens a new connection
                }
            }, null, false);
            try {
                $send();

                return true;
            } catch (\Throwable $second) {
                report($second);

                return false;
            }
        }
    }
}
