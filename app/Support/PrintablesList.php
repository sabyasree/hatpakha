<?php

namespace App\Support;

use App\Models\PrintableSubscriber;
use App\Notifications\PrintablesLink;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL as SignedUrl;
use Illuminate\Support\Str;

/**
 * D469: the parents-and-teachers list for free printables, and the count of prints and downloads.
 *
 * A single sheet stays free with no sign-up. A whole category of coloring pages at once (the pack) is sent by e-mail:
 * the visitor gives an address, one mail carries a link with their own key, and opening that link confirms the address.
 * The list is apart from the magazine's (PrintableSubscriber, never NewsletterSubscriber). Letters to it go only on the
 * owner's click in /desk → চিঠি (audiences pl_all, pl_en, pl_bn); nothing here sends a campaign by itself.
 *
 * The counter keeps totals per page, action and day: no IP, cookie or identifier.
 */
final class PrintablesList
{
    /** What the counter accepts. */
    public const ACTIONS = ['print', 'download', 'zip', 'pack_ask', 'pack_open', 'join'];

    /** Languages a subscriber can be filed under (the page's language); anything else is filed as English. */
    public const LANGS = ['en', 'bn', 'hi'];

    /** The same address gets at most one mail in this many seconds. */
    public const RESEND_SECONDS = 120;

    /** The newsletter audiences that are this list: audience => language (null = everyone). */
    public const AUDIENCES = ['pl_all' => null, 'pl_en' => 'en', 'pl_bn' => 'bn'];

    public static function lang(?string $lang): string
    {
        return in_array($lang, self::LANGS, true) ? $lang : 'en';
    }

    /** Bengali wording for Bengali pages, English for every other language. */
    public static function bn(?string $lang): bool
    {
        return $lang === 'bn';
    }

    /** The sentence shown beside the form, kept with the subscriber as the proof of what was agreed to. */
    public static function consent(string $lang, string $kind = 'pack'): string
    {
        if (self::bn($lang)) {
            return $kind === 'pack'
                ? 'লিংকটি এখনই ই-মেলে যাবে, আর মাসে মোটামুটি দু’বার নতুন ছাপার পাতার খবর। যখন খুশি বন্ধ করা যায়।'
                : 'একটি নিশ্চিত করার লিংক ই-মেলে যাবে; তারপর মাসে মোটামুটি দু’বার নতুন ছাপার পাতার খবর। যখন খুশি বন্ধ করা যায়।';
        }

        return $kind === 'pack'
            ? 'We will e-mail you the link now, and new free printables about twice a month. Unsubscribe any time.'
            : 'We will e-mail you a link to confirm, then new free printables about twice a month. Unsubscribe any time.';
    }

    /**
     * What the page says after the form is sent: the same words whoever asked, with the address as it was typed, so a
     * slip of the finger is seen at once (UX review, 2026-12-23). The form stays under it for another try.
     */
    public static function answer(string $lang, string $email): string
    {
        $email = mb_strtolower(trim($email));

        return self::bn($lang)
            ? 'লিংকটি '.$email.' ঠিকানায় পাঠানো হয়েছে। কয়েক মিনিটে না এলে স্প্যাম ফোল্ডারটি দেখুন। ঠিকানা ভুল? নিচে আবার লিখুন।'
            : 'We sent the link to '.$email.'. Not there in a few minutes? Look in the spam folder. Wrong address? Enter it again below.';
    }

    /** A page address of this site, letter for letter: "/coloring-pages/animals/". Anything else is null. */
    public static function path(?string $raw): ?string
    {
        $raw = (string) $raw;

        return strlen($raw) <= 120 && preg_match('#^/(?:[a-z0-9]+(?:-[a-z0-9]+)*/){0,4}$#', $raw) ? $raw : null;
    }

    /** One more print, download or pack on a page today. Totals only. */
    public static function count(string $action, string $path, ?CarbonInterface $at = null): bool
    {
        if (! in_array($action, self::ACTIONS, true) || self::path($path) === null) {
            return false;
        }
        $count = DB::getQueryGrammar()->wrap('count');
        DB::table('print_counts')->upsert(
            [['day' => ($at ?? now('Asia/Kolkata'))->toDateString(), 'path' => $path, 'action' => $action, 'count' => 1]],
            ['day', 'path', 'action'],
            ['count' => DB::raw($count.' + 1')],
        );

        return true;
    }

    public static function packUrl(string $category, ?PrintableSubscriber $s = null): string
    {
        return Url::to('/'.ColoringPages::HUB.'/'.$category.'/all').($s ? '?k='.$s->token : '');
    }

    public static function libraryUrl(?PrintableSubscriber $s = null): string
    {
        return Url::to('/printables/library').($s ? '?k='.$s->token : '');
    }

    public static function unsubscribeUrl(int $id): string
    {
        return SignedUrl::signedRoute('printables.unsubscribe', ['subscriber' => $id]);
    }

    /** The subscriber a link's key belongs to, unless they left the list or their mail came back. */
    public static function byToken(mixed $token): ?PrintableSubscriber
    {
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }
        $s = PrintableSubscriber::where('token', $token)->first();

        return $s && $s->active() && hash_equals($s->token, $token) ? $s : null;
    }

    /** A link from the mail was opened: that confirms the address; a pack is counted. */
    public static function opened(PrintableSubscriber $s, bool $pack): void
    {
        $s->forceFill([
            'status' => 'subscribed', 'consented_at' => $s->consented_at ?? now(), 'last_seen_at' => now(),
            'packs_opened' => $s->packs_opened + ($pack ? 1 : 0),
        ])->save();
    }

    /**
     * The form was sent. A new address is filed as unconfirmed; a known one is left as it is. One mail goes with the
     * link (a pack's, or the library's), unless its mail bounced or it was mailed in the last two minutes. An address
     * that had left the list gets the link too, and comes back only by opening it. Returns whether a mail went (the page never says).
     */
    public static function ask(string $email, string $lang, ?string $role, string $kind, ?string $path, ?string $category = null): bool
    {
        $email = mb_strtolower(trim($email));
        $lang = self::lang($lang);
        $kind = $kind === 'pack' ? 'pack' : 'card';
        $role = in_array($role, PrintableSubscriber::ROLES, true) ? $role : null;
        $s = PrintableSubscriber::where('email', $email)->first();
        if ($s && $s->status === 'bounced') {
            return false;   // the mail came back, or the mail service reported a complaint: never mailed again
        }
        if ($s && $s->last_mail_at && $s->last_mail_at->gt(now()->subSeconds(self::RESEND_SECONDS))) {
            return false;
        }
        if ($s && $s->status === 'unsubscribed') {
            // Someone who left types the address in again (UX review, 2026-12-23): they may come back. The row waits as
            // unconfirmed with a NEW key, so no link from an old mail can bring it back: only opening this mail's link
            // does, and that is the fresh consent. Until then no letter goes to it.
            $s->forceFill(['status' => 'unconfirmed', 'token' => Str::random(40), 'consented_at' => null, 'unsubscribed_at' => null, 'confirm_sent_at' => now(),
                'lang' => $lang, 'source_kind' => $kind, 'source_path' => self::path($path), 'consent_text' => self::consent($lang, $kind)]);
        }
        if (! $s) {
            $s = new PrintableSubscriber(['email' => $email, 'lang' => $lang, 'status' => 'unconfirmed', 'token' => Str::random(40),
                'source_kind' => $kind, 'source_path' => self::path($path), 'consent_text' => self::consent($lang, $kind), 'confirm_sent_at' => now()]);
        }
        $s->role = $s->role ?: $role;
        $s->last_mail_at = now();
        $s->save();
        Notification::route('mail', $email)->notify(new PrintablesLink($s, $category));

        return true;
    }

    /** The owner's "remove", or the link under a letter: the row stays, and no letter goes to it unless the person signs up again and opens the new link. */
    public static function unsubscribe(PrintableSubscriber $s): void
    {
        if ($s->status !== 'unsubscribed') {
            $s->forceFill(['status' => 'unsubscribed', 'unsubscribed_at' => now()])->save();
        }
    }

    /**
     * A bounce or a spam complaint reported by the mail service: filed as "bounced", which the form never lifts (a
     * person who unsubscribed by the link may come back by the form; an address reported as spam or dead may not).
     */
    public static function suppress(string $email, string $why): void
    {
        PrintableSubscriber::whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->where('status', '!=', 'bounced')
            ->update(['status' => 'bounced', 'unsubscribed_at' => now()]);
    }

    /** Addresses a letter to this list goes to: [email, id], confirmed and still on the list, of the audience's language. */
    public static function recipients(string $audience)
    {
        $lang = self::AUDIENCES[$audience] ?? null;

        return PrintableSubscriber::mailable()->when($lang, fn ($q) => $q->where('lang', $lang))->get(['id', 'email']);
    }

    /** The packs there are: category slug => [title, pictures], only categories shown to readers. */
    public static function packs(): array
    {
        $cats = ColoringPages::categories();
        $out = [];
        foreach (ColoringPages::listed() as $slug => $n) {
            $out[$slug] = ['title' => $cats[$slug]['title'], 'name' => $cats[$slug]['name'], 'count' => $n];
        }

        return $out;
    }

    /** /desk: how many, by language, by parent or teacher, by where they came from. */
    public static function totals(): array
    {
        $by = fn (string $col) => PrintableSubscriber::mailable()->selectRaw($col.' as k, count(*) as n')->groupBy($col)->pluck('n', 'k')->map(fn ($n) => (int) $n)->all();
        $status = PrintableSubscriber::selectRaw('status as k, count(*) as n')->groupBy('status')->pluck('n', 'k')->map(fn ($n) => (int) $n)->all();

        return [
            'confirmed' => $status['subscribed'] ?? 0, 'waiting' => $status['unconfirmed'] ?? 0,
            'unsubscribed' => ($status['unsubscribed'] ?? 0) + ($status['bounced'] ?? 0),
            'lang' => $by('lang'), 'role' => $by('role'), 'source' => $by('source_kind'),
        ];
    }

    /** /desk: the pages printed and downloaded most in the last $days days: [path, prints, downloads, total]. */
    public static function top(int $days, int $limit = 20, ?CarbonInterface $now = null): array
    {
        $rows = DB::table('print_counts')->where('day', '>=', self::since($days, $now))->whereIn('action', ['print', 'download', 'zip'])->get(['path', 'action', 'count']);
        $out = [];
        foreach ($rows as $r) {
            $out[$r->path] ??= ['path' => $r->path, 'print' => 0, 'download' => 0, 'total' => 0];
            $out[$r->path][$r->action === 'print' ? 'print' : 'download'] += (int) $r->count;
            $out[$r->path]['total'] += (int) $r->count;
        }
        usort($out, fn ($a, $b) => [$b['total'], $a['path']] <=> [$a['total'], $b['path']]);

        return array_slice($out, 0, $limit);
    }

    /** /desk: how often an action happened in the last $days days, on every page together. */
    public static function sum(string $action, int $days, ?CarbonInterface $now = null): int
    {
        return (int) DB::table('print_counts')->where('day', '>=', self::since($days, $now))->where('action', $action)->sum('count');
    }

    private static function since(int $days, ?CarbonInterface $now): string
    {
        return ($now ?? now('Asia/Kolkata'))->copy()->subDays($days - 1)->toDateString();
    }
}
