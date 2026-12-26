<?php

namespace App\Support;

use App\Filament\Pages\Marketing;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SocialPost;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * D391 (owner: "add auto share and post to telegram"): the marketing team's posts, once they have gone out on
 * Facebook (or been marked posted), also go to the Hatpakha Telegram channel, by a bot the owner made and made an admin
 * there. The card or the piece's picture with the text, or the text with its link preview. Same rules as the other
 * networks: never a piece that is not live, never from staging; at most PER_DAY a day, GAP_HOURS apart, 8 am to 10 pm
 * India time. On by the owner's word; the switch on /desk → মার্কেটিং turns it off.
 */
final class TelegramChannel
{
    public const AUTO = 'telegram.auto';

    public const PER_DAY = 4;

    public const GAP_HOURS = 2;

    public static function configured(): bool
    {
        return filled(config('services.telegram.bot_token')) && filled(config('services.telegram.channel'));
    }

    public static function ready(): bool
    {
        return self::configured() && MailGuard::live();
    }

    /** On unless the owner switched it off. */
    public static function auto(): bool
    {
        return Setting::get(self::AUTO) !== '0';
    }

    /** May this one go to Telegram? null = yes, else why not. */
    public static function postable(SocialPost $s): ?string
    {
        if ($s->tg_message_id) {
            return __('আগেই টেলিগ্রামে পোস্ট হয়েছে');
        }
        if (blank($s->texts['telegram'] ?? $s->texts['facebook'] ?? null)) {
            return __('পোস্টের লেখা নেই');
        }
        $subject = $s->subject;
        if ($s->subject_type && ! $subject) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');
        }
        if (($subject instanceof Post && ! $subject->isLive()) || ($subject instanceof Issue && $subject->status !== 'published')) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');
        }

        return null;
    }

    /** The oldest post of the last three days that readers have already seen elsewhere and Telegram has not. */
    public static function next(): ?SocialPost
    {
        return SocialPost::with('subject')
            ->where(fn ($q) => $q->whereNotNull('fb_post_id')->orWhere('status', 'posted'))
            ->whereNull('tg_message_id')->whereNull('tg_error')->where('created_at', '>=', now()->subDays(3))
            ->oldest()->limit(30)->get()->first(fn (SocialPost $s) => self::postable($s) === null);
    }

    /** Every half hour from the schedule: one post when the switch is on, the day's count and the gap allow it. */
    public static function autoPost(): ?SocialPost
    {
        if (! self::ready() || ! self::auto()) {
            return null;
        }
        $now = now('Asia/Kolkata');
        if ($now->hour < 8 || $now->hour >= 22) {
            return null;
        }
        $today = SocialPost::where('tg_posted_at', '>=', $now->copy()->startOfDay()->utc())->count();
        $last = SocialPost::max('tg_posted_at');
        if ($today >= self::PER_DAY || ($last && Carbon::parse($last)->gt(now()->subHours(self::GAP_HOURS)))) {
            return null;
        }
        $s = self::next();

        return $s && self::publish($s)[0] ? $s : null;
    }

    /** The text as it goes up: the post's own words, the link tagged for Analytics, the link added when missing. */
    public static function text(SocialPost $s): string
    {
        $text = SocialTags::add(ShareTags::ensure(trim((string) ($s->texts['telegram'] ?? $s->texts['facebook'] ?? '')), true), $s, 'telegram');   // D401
        $link = Marketing::link($s);
        if (! str_contains($text, $link)) {
            $text .= "\n\n".$link;
        }

        return ShareTags::ensure(MarketingAnalyst::tag($text, $s, 'telegram'));   // D520: there whatever the words were
    }

    /** @return array{0: bool, 1: string} [posted, the message's address or the reason] */
    public static function publish(SocialPost $s, ?int $by = null): array
    {
        if (! self::configured()) {
            return [false, __('টেলিগ্রামের চাবি দেওয়া নেই')];
        }
        if (! MailGuard::live()) {
            return [false, __('শুধু আসল সাইট থেকে টেলিগ্রামে পোস্ট হয়')];
        }
        if ($why = self::postable($s)) {
            return [false, $why];
        }
        $text = self::text($s);
        $picture = InstagramPage::picture($s);
        $chat = (string) config('services.telegram.channel');
        // a picture takes at most 1024 letters of caption; longer text goes as a message, with the link's own preview
        [$method, $body] = $picture && mb_strlen($text) <= 1024
            ? ['sendPhoto', ['chat_id' => $chat, 'photo' => $picture, 'caption' => $text]]
            : ['sendMessage', ['chat_id' => $chat, 'text' => mb_substr($text, 0, 4096)]];
        $res = rescue(fn () => Http::asJson()->timeout(30)->post('https://api.telegram.org/bot'.config('services.telegram.bot_token').'/'.$method, $body), null, false);
        $id = $res?->json('result.message_id');
        if (! $res?->successful() || ! $res->json('ok') || blank($id)) {
            $why = mb_substr((string) ($res?->json('description') ?? ($res ? 'HTTP '.$res->status() : 'no connection')), 0, 280);
            $s->forceFill(['tg_error' => $why])->save();
            AuditLog::record('marketing.telegram_failed', null, ['social_post' => $s->id, 'error' => $why]);

            return [false, $why];
        }
        $s->forceFill(['tg_message_id' => (string) $id, 'tg_posted_at' => now(), 'tg_error' => null])->save();
        AuditLog::record('marketing.telegram', null, ['social_post' => $s->id, 'tg' => (string) $id, 'by' => $by]);

        return [true, (string) self::linkTo($s)];
    }

    /** Where a post can be seen: t.me/<channel>/<message>. */
    public static function linkTo(SocialPost $s): ?string
    {
        $channel = ltrim((string) config('services.telegram.channel'), '@');

        return $s->tg_message_id && preg_match('/^[A-Za-z0-9_]{5,}$/', $channel) ? 'https://t.me/'.$channel.'/'.$s->tg_message_id : null;
    }
}
