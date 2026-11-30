<?php

namespace App\Support;

use App\Filament\Pages\Marketing;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SocialPost;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Posting to the Hatpakha LinkedIn page (D342; owner, 2026-11-29: "now try to do auto post for LinkedIn").
 *
 *   - LinkedIn gives no lasting page key: an admin signs in once from /desk (মার্কেটিং → LinkedIn), with LinkedIn's
 *     own sign-in, and the key it returns is kept encrypted. It lasts about two months; when LinkedIn also gives a
 *     refresh key, it is renewed by itself, otherwise the desk asks for a new sign-in a week before it runs out.
 *   - Automatic mode (a switch, off until the owner turns it on, D42) posts one a weekday at 10:40 Kolkata: the oldest
 *     post of the last week the marketing team made about a piece, an issue, a writer or an announcement. No riddles,
 *     games or reels: LinkedIn readers come for the magazine. Its text is the Facebook text the team already wrote.
 *   - A piece or issue goes up as a link card (our picture, title, the address); a poster as a picture.
 *   - Only from the live site: staging never posts to the real page.
 */
final class LinkedInPage
{
    public const AUTO = 'linkedin.auto';

    public const TOKEN = 'linkedin.token';

    /** What LinkedIn readers are shown: the magazine, not the daily games. */
    public const KINDS = ['piece', 'issue', 'spotlight', 'collection', 'poster', 'custom', 'contest'];

    private const API = 'https://api.linkedin.com/rest/';

    public static function configured(): bool
    {
        return filled(config('services.linkedin.client_id')) && filled(config('services.linkedin.client_secret')) && filled(config('services.linkedin.organization_id'));
    }

    public static function connected(): bool
    {
        $t = self::stored();

        return $t !== null && ($t['expires_at'] > now()->getTimestamp() || self::canRefresh($t));
    }

    public static function ready(): bool
    {
        return self::configured() && self::connected() && MailGuard::live();
    }

    public static function auto(): bool
    {
        return Setting::get(self::AUTO) === '1';
    }

    public static function redirectUri(): string
    {
        return rtrim(url('/'), '/').'/desk/linkedin-connect';
    }

    /** LinkedIn's sign-in page, for the admin to allow posting on the page. */
    public static function authorizeUrl(string $state): string
    {
        return 'https://www.linkedin.com/oauth/v2/authorization?'.http_build_query([
            'response_type' => 'code',
            'client_id' => (string) config('services.linkedin.client_id'),
            'redirect_uri' => self::redirectUri(),
            'state' => $state,
            'scope' => 'w_organization_social',
        ]);
    }

    /** The code LinkedIn sends back, swapped for the key. @return array{0: bool, 1: string} */
    public static function exchange(string $code): array
    {
        $res = rescue(fn () => Http::asForm()->timeout(25)->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => self::redirectUri(),
            'client_id' => (string) config('services.linkedin.client_id'),
            'client_secret' => (string) config('services.linkedin.client_secret'),
        ]), null, false);
        if (! $res?->successful() || blank($res->json('access_token'))) {
            return [false, self::why($res)];
        }
        self::keep((array) $res->json());

        return [true, ''];
    }

    /** @return array{access: string, expires_at: int, refresh: ?string, refresh_expires_at: int}|null */
    public static function stored(): ?array
    {
        $raw = Setting::get(self::TOKEN);
        if (blank($raw)) {
            return null;
        }
        $t = rescue(fn () => json_decode(Crypt::decryptString((string) $raw), true), null, false);

        return is_array($t) && filled($t['access'] ?? null) ? $t + ['refresh' => null, 'refresh_expires_at' => 0, 'expires_at' => 0] : null;
    }

    public static function expiresAt(): ?Carbon
    {
        $t = self::stored();

        return $t ? Carbon::createFromTimestamp((int) $t['expires_at']) : null;
    }

    /** A sign-in is needed again within a week (and cannot be renewed by itself). */
    public static function expiringSoon(): bool
    {
        $t = self::stored();

        return $t !== null && ! self::canRefresh($t) && $t['expires_at'] < now()->addDays(7)->getTimestamp();
    }

    public static function disconnect(): void
    {
        Setting::put(self::TOKEN, null);
    }

    private static function keep(array $r): void
    {
        $t = [
            'access' => (string) $r['access_token'],
            'expires_at' => now()->getTimestamp() + (int) ($r['expires_in'] ?? 0),
            'refresh' => filled($r['refresh_token'] ?? null) ? (string) $r['refresh_token'] : null,
            'refresh_expires_at' => filled($r['refresh_token'] ?? null) ? now()->getTimestamp() + (int) ($r['refresh_token_expires_in'] ?? 0) : 0,
        ];
        Setting::put(self::TOKEN, Crypt::encryptString((string) json_encode($t)));
    }

    private static function canRefresh(array $t): bool
    {
        return filled($t['refresh'] ?? null) && (int) ($t['refresh_expires_at'] ?? 0) > now()->getTimestamp();
    }

    /** The key to use now, renewed first when it is near its end and LinkedIn gave a refresh key. */
    private static function token(): ?string
    {
        $t = self::stored();
        if (! $t) {
            return null;
        }
        if ($t['expires_at'] < now()->addDays(3)->getTimestamp() && self::canRefresh($t)) {
            $res = rescue(fn () => Http::asForm()->timeout(25)->post('https://www.linkedin.com/oauth/v2/accessToken', [
                'grant_type' => 'refresh_token',
                'refresh_token' => (string) $t['refresh'],
                'client_id' => (string) config('services.linkedin.client_id'),
                'client_secret' => (string) config('services.linkedin.client_secret'),
            ]), null, false);
            if ($res?->successful() && filled($res->json('access_token'))) {
                self::keep((array) $res->json());
                $t = (array) self::stored();
            }
        }

        return $t['expires_at'] > now()->getTimestamp() ? (string) $t['access'] : null;
    }

    private static function api(string $token)
    {
        return Http::withToken($token)->withHeaders([
            'LinkedIn-Version' => (string) config('services.linkedin.version'),
            'X-Restli-Protocol-Version' => '2.0.0',
        ])->timeout(40);
    }

    private static function owner(): string
    {
        return 'urn:li:organization:'.config('services.linkedin.organization_id');
    }

    /**
     * LinkedIn reads post text as its "little text" format: these characters must be escaped or the text is cut short.
     */
    public static function escape(string $text): string
    {
        return (string) preg_replace('/([\\\\|{}@\[\]()<>#*_~])/u', '\\\\$1', $text);
    }

    /** May this one go to LinkedIn? null = yes, else why not. */
    public static function postable(SocialPost $s): ?string
    {
        if ($s->li_post_id) {
            return __('আগেই LinkedIn-এ পোস্ট হয়েছে');
        }
        if (! in_array($s->kind, self::KINDS, true) || $s->format === 'reel') {
            return __('এই ধরনের পোস্ট LinkedIn-এ যায় না');
        }
        if (blank($s->texts['facebook'] ?? null)) {
            return __('পোস্টের লেখা নেই');
        }
        $subject = $s->subject;
        if ($s->subject_type && ! $subject) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');   // hidden from the public query (a draft), or gone
        }
        if (($subject instanceof Post && ! $subject->isLive()) || ($subject instanceof Issue && $subject->status !== 'published')) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');
        }

        return null;
    }

    /** Which post goes next: the oldest of the last week's that has not gone and has not failed. */
    public static function next(): ?SocialPost
    {
        return SocialPost::with('subject')->whereIn('kind', self::KINDS)->whereIn('status', ['ready', 'posted'])
            ->whereNull('li_post_id')->whereNull('li_error')->where('created_at', '>=', now()->subDays(7))
            ->oldest()->limit(30)->get()->first(fn (SocialPost $s) => self::postable($s) === null);
    }

    /** Weekdays at 10:40 Kolkata, when automatic mode is on: one post. */
    public static function autoPost(): ?SocialPost
    {
        if (! self::ready() || ! self::auto()) {
            return null;
        }
        $s = self::next();

        return $s && self::publish($s)[0] ? $s : null;
    }

    /** @return array{0: bool, 1: string} [posted, LinkedIn's post id or the reason] */
    public static function publish(SocialPost $s, ?int $by = null): array
    {
        if (! self::configured()) {
            return [false, __('LinkedIn-এর চাবি দেওয়া নেই')];
        }
        if (! MailGuard::live()) {
            return [false, __('শুধু আসল সাইট থেকে LinkedIn-এ পোস্ট হয়')];
        }
        if (! ($token = self::token())) {
            return [false, __('LinkedIn-এ আবার সাইন ইন করতে হবে (মার্কেটিং পাতায়)')];
        }
        if ($why = self::postable($s)) {
            return [false, $why];
        }

        $text = trim((string) $s->texts['facebook']);
        $subject = $s->subject;
        $picture = InstagramPage::picture($s) ?? (($subject instanceof Post || $subject instanceof Issue) ? self::ogImage($subject) : null);
        $image = $picture ? self::upload($token, $picture) : null;

        if ($subject instanceof Post || $subject instanceof Issue || filled($s->texts['link'] ?? null)) {
            // a link card: the address goes in the card, not in the text
            $link = Marketing::link($s);
            $commentary = trim(preg_replace('/\s*'.preg_quote($link, '/').'\s*$/u', '', $text));
            $content = ['article' => array_filter([
                'source' => MarketingAnalyst::tag($link, $s, 'linkedin'),
                'title' => mb_substr((string) ($subject->title ?? $s->title), 0, 200),
                'thumbnail' => $image,
            ])];
        } else {
            $commentary = MarketingAnalyst::tag($text, $s, 'linkedin');
            $content = $image ? ['media' => ['id' => $image]] : null;
        }

        $body = array_filter([
            'author' => self::owner(),
            'commentary' => self::escape(mb_substr($commentary, 0, 2900)),
            'visibility' => 'PUBLIC',
            'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
            'content' => $content,
            'lifecycleState' => 'PUBLISHED',
            'isReshareDisabledByAuthor' => false,
        ], fn ($v) => $v !== null);
        $res = rescue(fn () => self::api($token)->post(self::API.'posts', $body), null, false);
        $id = $res?->header('x-restli-id') ?: $res?->json('id');
        if (! $res?->successful() || blank($id)) {
            $why = self::why($res);
            $s->forceFill(['li_error' => $why])->save();
            AuditLog::record('marketing.linkedin_failed', null, ['social_post' => $s->id, 'error' => $why]);

            return [false, $why];
        }
        $s->forceFill(['li_post_id' => (string) $id, 'li_error' => null])->save();
        AuditLog::record('marketing.linkedin', null, ['social_post' => $s->id, 'li' => (string) $id, 'by' => $by]);

        return [true, (string) $id];
    }

    /** Where a post can be seen on LinkedIn. */
    public static function linkTo(SocialPost $s): ?string
    {
        // D358: a post sent through Buffer has no LinkedIn address of its own here
        return $s->li_post_id && ! str_starts_with((string) $s->li_post_id, 'buffer:') ? 'https://www.linkedin.com/feed/update/'.$s->li_post_id.'/' : null;
    }

    /** The piece's or issue's own share picture (the one Facebook shows), when it is a file on this server. */
    private static function ogImage(Post|Issue $subject): ?string
    {
        $path = $subject instanceof Post ? ($subject->featured_image_path ?? null) : ($subject->cover_path ?? null);
        $file = $path ? public_path(ltrim((string) $path, '/')) : null;

        return $file && is_file($file) && preg_match('/\.(jpe?g|png)$/i', $file) ? asset(ltrim((string) $path, '/')) : null;
    }

    /** Hand LinkedIn one picture from this server. @return ?string its image URN */
    private static function upload(string $token, string $url): ?string
    {
        $file = public_path(ltrim((string) parse_url($url, PHP_URL_PATH), '/'));
        if (! is_file($file) || filesize($file) > 8 * 1024 * 1024) {
            return null;
        }
        $init = rescue(fn () => self::api($token)->post(self::API.'images?action=initializeUpload', ['initializeUploadRequest' => ['owner' => self::owner()]]), null, false);
        $to = $init?->json('value.uploadUrl');
        $urn = $init?->json('value.image');
        if (! $to || ! $urn) {
            return null;
        }
        $put = rescue(fn () => Http::withToken($token)->withBody((string) file_get_contents($file), 'application/octet-stream')->timeout(60)->put($to), null, false);

        return $put?->successful() ? (string) $urn : null;
    }

    private static function why($res): string
    {
        $said = $res?->json('message') ?? $res?->json('error_description') ?? $res?->json('error');

        return mb_substr((string) ($said ?? ($res ? 'HTTP '.$res->status() : 'no connection')), 0, 280);
    }
}
