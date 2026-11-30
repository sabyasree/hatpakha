<?php

namespace App\Support;

use App\Filament\Pages\Marketing;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SocialPost;
use Illuminate\Support\Facades\Http;

/**
 * Posting to X (@Hatpakha) through Buffer (D358; owner, 2026-12-01: "can I use some other free service to post to X",
 * then connected X to a free Buffer account). X itself charges per post since February 2026; Buffer's free plan
 * includes its API (3 channels, about 1,000 calls a channel a month), so the magazine posts at no cost.
 *
 *   - The key (BUFFER_API_KEY) lives only in ENV_FILE. The X channel is found in the Buffer account by itself
 *     (the first channel whose service is X/Twitter) and remembered; BUFFER_X_CHANNEL_ID can name it instead.
 *   - Automatic mode (a switch, off until the owner turns it on, D42) posts one a weekday at 18:40 Kolkata: the same
 *     choice as LinkedIn (a piece, an issue, a writer, an announcement; no riddles, games or reels), with the
 *     Facebook text cut to fit X and the link last, so X draws the piece's own card.
 *   - Only from the live site: staging never posts to the real account.
 */
final class XPosts
{
    public const AUTO = 'x.auto';

    public const CHANNEL = 'x.buffer_channel';

    private const API = 'https://api.buffer.com';

    /** X's limit; a link always counts as 23 (X shortens it), Bengali letters count as one each. */
    private const MAX = 280;

    private const LINK = 23;

    public static function configured(): bool
    {
        return filled(config('services.buffer.key'));
    }

    public static function ready(): bool
    {
        return self::configured() && MailGuard::live();
    }

    public static function auto(): bool
    {
        return Setting::get(self::AUTO) === '1';
    }

    /** @return array<string, mixed>|null the GraphQL "data", or null (the reason is in $why) */
    private static function call(string $query, array $variables = [], ?string &$why = null): ?array
    {
        $res = rescue(fn () => Http::withToken((string) config('services.buffer.key'))->acceptJson()->timeout(30)
            ->post(self::API, array_filter(['query' => $query, 'variables' => $variables ?: null])), null, false);
        if (! $res) {
            $why = 'no connection';

            return null;
        }
        if ($res->status() === 429) {
            $why = 'Buffer: too many requests today';

            return null;
        }
        if ($err = $res->json('errors.0.message')) {
            $why = 'Buffer: '.mb_substr((string) $err, 0, 250);

            return null;
        }
        if (! $res->successful()) {
            $why = 'Buffer: HTTP '.$res->status();

            return null;
        }

        return (array) $res->json('data');
    }

    /** The X channel in the Buffer account: named in ENV_FILE, remembered, or looked up once. */
    public static function channel(?string &$why = null): ?string
    {
        if (filled($id = config('services.buffer.x_channel'))) {
            return (string) $id;
        }
        if (filled($id = Setting::get(self::CHANNEL))) {
            return (string) $id;
        }
        $orgs = self::call('query { account { organizations { id } } }', [], $why);
        foreach ((array) ($orgs['account']['organizations'] ?? []) as $org) {
            $org = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($org['id'] ?? ''));   // written into the query, so only safe letters
            if ($org === '') {
                continue;
            }
            $data = self::call('query { channels(input: { organizationId: "'.$org.'" }) { id service } }', [], $why);
            foreach ((array) ($data['channels'] ?? []) as $c) {
                if (in_array(strtolower((string) ($c['service'] ?? '')), ['twitter', 'x'], true)) {
                    Setting::put(self::CHANNEL, (string) $c['id']);

                    return (string) $c['id'];
                }
            }
        }
        $why ??= __('Buffer-এ X যুক্ত নেই');

        return null;
    }

    /** May this one go to X? null = yes, else why not. */
    public static function postable(SocialPost $s): ?string
    {
        if ($s->x_post_id) {
            return __('আগেই X-এ পোস্ট হয়েছে');
        }
        if (! in_array($s->kind, LinkedInPage::KINDS, true) || $s->format === 'reel') {
            return __('এই ধরনের পোস্ট X-এ যায় না');
        }
        if (blank($s->texts['facebook'] ?? null)) {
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

    /** Which post goes next: the oldest of the last week's that has not gone to X and has not failed there. */
    public static function next(): ?SocialPost
    {
        return SocialPost::with('subject')->whereIn('kind', LinkedInPage::KINDS)->whereIn('status', ['ready', 'posted'])
            ->whereNull('x_post_id')->whereNull('x_error')->where('created_at', '>=', now()->subDays(7))
            ->oldest()->limit(30)->get()->first(fn (SocialPost $s) => self::postable($s) === null);
    }

    /** Weekdays at 18:40 Kolkata, when automatic mode is on: one post. */
    public static function autoPost(): ?SocialPost
    {
        if (! self::ready() || ! self::auto()) {
            return null;
        }
        $s = self::next();

        return $s && self::publish($s)[0] ? $s : null;
    }

    /**
     * The X text: the Facebook text without its link, cut at a sentence or word to fit, then the tagged link last
     * (X draws the piece's card from it). A post with no link gets its picture instead.
     */
    public static function text(SocialPost $s): array
    {
        $text = trim((string) $s->texts['facebook']);
        $subject = $s->subject;
        $link = ($subject instanceof Post || $subject instanceof Issue || filled($s->texts['link'] ?? null)) ? Marketing::link($s) : null;
        if ($link) {
            $text = trim((string) preg_replace('/\s*'.preg_quote($link, '/').'\S*/u', '', $text));
        }
        $room = self::MAX - ($link ? self::LINK + 2 : 0);
        if (mb_strlen($text) > $room) {
            $cut = mb_substr($text, 0, $room - 1);
            $at = max((int) mb_strrpos($cut, '।'), (int) mb_strrpos($cut, '?'), (int) mb_strrpos($cut, '!'), (int) mb_strrpos($cut, "\n"));
            $text = $at > $room / 2 ? rtrim(mb_substr($cut, 0, $at + 1)) : rtrim((string) preg_replace('/\s+\S*$/u', '', $cut)).'…';
        }

        return [$link ? $text."\n\n".MarketingAnalyst::tag($link, $s, 'x') : $text, $link === null];
    }

    /** @return array{0: bool, 1: string} [posted, Buffer's post id or the reason] */
    public static function publish(SocialPost $s, ?int $by = null): array
    {
        if (! self::configured()) {
            return [false, __('Buffer-এর চাবি দেওয়া নেই')];
        }
        if (! MailGuard::live()) {
            return [false, __('শুধু আসল সাইট থেকে X-এ পোস্ট হয়')];
        }
        if ($why = self::postable($s)) {
            return [false, $why];
        }
        $why = null;
        if (! ($channel = self::channel($why))) {
            return [false, (string) $why];
        }

        [$text, $withPicture] = self::text($s);
        $picture = $withPicture ? InstagramPage::picture($s) : null;
        $input = array_filter([
            'text' => $text,
            'channelId' => $channel,
            'schedulingType' => 'automatic',
            'mode' => 'customScheduled',
            'dueAt' => now()->addMinutes(2)->utc()->format('Y-m-d\TH:i:s.v\Z'),
            'assets' => $picture ? [['image' => ['url' => $picture]]] : null,
        ], fn ($v) => $v !== null);
        $data = self::call('mutation Post($input: CreatePostInput!) { createPost(input: $input) { ... on PostActionSuccess { post { id } } ... on MutationError { message } } }', ['input' => $input], $why);
        $id = $data['createPost']['post']['id'] ?? null;
        if (! $id) {
            $why = (string) ($data['createPost']['message'] ?? $why ?? 'Buffer: no answer');
            $s->forceFill(['x_error' => mb_substr($why, 0, 300)])->save();
            AuditLog::record('marketing.x_failed', null, ['social_post' => $s->id, 'error' => $why]);

            return [false, $why];
        }
        $s->forceFill(['x_post_id' => (string) $id, 'x_error' => null])->save();
        AuditLog::record('marketing.x', null, ['social_post' => $s->id, 'buffer' => (string) $id, 'by' => $by]);

        return [true, (string) $id];
    }
}
