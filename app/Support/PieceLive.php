<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Post;

/**
 * D252 (owner: "build A"): the day a writer's piece goes live (published now, or a scheduled piece reaching its time),
 * the writer gets one e-mail and a note on their phone: it is out, here is a ready WhatsApp message, here is the
 * picture card. Once a piece; never for the desk's byline; never to someone who switched letters off; checked every
 * ten minutes, so it goes within ten minutes of the piece going live. Pieces out before this was built are not told.
 */
final class PieceLive
{
    public static function send(): int
    {
        if (! BulkMail::real()) {
            return 0;   // D271: wait for real mail (a piece was marked told while mail was off, and the note was lost)
        }
        $sent = 0;
        $due = Post::published()->with('authors.user', 'section')->whereNull('writer_live_told_at')->where('published_at', '>=', now()->subDays(3))->limit(50)->get();
        $store = \Illuminate\Support\Facades\Cache::store('database');
        foreach ($due as $post) {
            $failed = false;
            foreach ($post->authors as $a) {
                $user = $a->user;
                if ($a->is_desk || ! $user || blank($user->email) || $user->spam_reason) {
                    continue;
                }
                $card = ShareKit::page($post);
                if (! $user->mail_opt_out && ! $store->has(self::key($post, $user))) {
                    if (! self::mail($post, $user)) {
                        $failed = true;   // D427: this writer is tried again, and gets no phone note before the letter

                        continue;
                    }
                    $sent++;
                }
                foreach (\App\Models\PushSubscription::where('user_id', $user->id)->get() as $sub) {
                    rescue(fn () => WebPush::send($sub, ['title' => 'আপনার লেখা আজ প্রকাশিত হয়েছে', 'body' => '“'.$post->title.'” এখন হাতপাখায়। বন্ধুদের জানান।', 'url' => $card, 'tag' => 'live-'.$post->id, 'kind' => 'piece-live']), null, false);
                }
            }
            // D427: a letter that failed twice is tried on the next runs (every ten minutes), at most TRIES times
            $store->add('hp.live.tries.'.$post->id, 0, now()->addDays(4));
            if ($failed && (int) $store->increment('hp.live.tries.'.$post->id) < self::TRIES) {
                continue;
            }
            $post->forceFill(['writer_live_told_at' => now()])->saveQuietly();
            AuditLog::record('post.writer_told_live', $post);
        }
        $sent += self::missed();

        return $sent;
    }

    public const TRIES = 6;

    private static function key(Post $post, \App\Models\User $user): string
    {
        return 'hp.live.mailed.'.$post->id.'.'.$user->id;
    }

    /** One letter, tried twice (MailRetry); remembered so a later run never sends it again. */
    private static function mail(Post $post, \App\Models\User $user): bool
    {
        $ok = MailRetry::send(fn () => $user->notify(new \App\Notifications\TemplateMail('piece_live', ['{লেখা}' => $post->title, '{হোয়াটসঅ্যাপ}' => ShareKit::whatsapp($post), '{ছবি}' => ShareKit::page($post), MailTemplates::KIT => ShareKit::mail(ShareKit::data($post))], $post->url(), $post->id)));
        if ($ok) {
            \Illuminate\Support\Facades\Cache::store('database')->put(self::key($post, $user), true, now()->addDays(5));
        }

        return $ok;
    }

    /**
     * D427: a piece marked "told" in the last three days whose writer has no "লেখা প্রকাশিত" letter in the sent letters
     * (the letter failed before this fix, as on 14 December). The letter only, once; no second phone note.
     */
    private static function missed(): int
    {
        $sent = 0;
        $store = \Illuminate\Support\Facades\Cache::store('database');
        $told = Post::published()->with('authors.user')->whereNotNull('writer_live_told_at')->where('published_at', '>=', now()->subDays(3))
            // only pieces this job itself marked, never one marked by hand or by a migration
            ->whereIn('id', AuditLog::where('action', 'post.writer_told_live')->where('subject_type', (new Post)->getMorphClass())->where('created_at', '>=', now()->subDays(4))->select('subject_id'))
            ->limit(100)->get();
        foreach ($told as $post) {
            foreach ($post->authors as $a) {
                $user = $a->user;
                if ($a->is_desk || ! $user || blank($user->email) || $user->spam_reason || $user->mail_opt_out || $store->has(self::key($post, $user))
                    || \App\Models\SentLetter::where('kind', 'piece_live')->where('post_id', $post->id)->where('to_email', $user->email)->exists()) {
                    continue;
                }
                $store->put(self::key($post, $user), true, now()->addDays(5));   // one try only, whatever happens
                $sent += (int) self::mail($post, $user);
            }
        }

        return $sent;
    }
}
