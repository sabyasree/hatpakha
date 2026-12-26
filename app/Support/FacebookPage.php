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
 * Posting the marketing team's posts to the Hatpakha Facebook Page (owner, 2026-11-12), with the Page's own token.
 *
 *   - "ফেসবুকে দিন" posts one now; "সময় ঠিক করুন" posts it at a chosen time (the scheduler checks every 5 minutes).
 *   - Automatic mode (a switch in /desk → মার্কেটিং, off until the owner turns it on, D42) posts the oldest ready post
 *     twice a day, at good reading times, and never a piece that is not live.
 *   - Only from the live site: staging never posts to the real Page.
 *   - A post with a link shows Facebook's preview (our picture and title); a poster goes up as a photo.
 */
final class FacebookPage
{
    public const AUTO = 'facebook.auto';

    public static function configured(): bool
    {
        return filled(config('services.facebook_page.id')) && filled(config('services.facebook_page.token'));
    }

    /** Configured, and this is the live site (or a test that says so). */
    public static function ready(): bool
    {
        return self::configured() && MailGuard::live();
    }

    public static function auto(): bool
    {
        return Setting::get(self::AUTO) === '1';
    }

    /**
     * What would go up. D405: a post with a picture goes up as that picture, and its link waits for our first comment
     * (Facebook shows posts carrying a link to few people); only a post with no picture at all is a link post.
     */
    public static function payload(SocialPost $s): array
    {
        $text = trim((string) ($s->texts['facebook'] ?? ''));
        $picture = $s->kind === 'poster' && filled($s->texts['image'] ?? null) ? asset(ltrim((string) $s->texts['image'], '/')) : InstagramPage::picture($s);
        if ($picture) {
            [$caption, $comment] = self::moveLink(MarketingAnalyst::tag($text, $s, 'facebook'));

            return ['edge' => 'photos', 'caption' => ShareTags::ensure($caption), 'url' => $picture, '_comment' => $comment];   // D520
        }
        $link = Marketing::link($s);
        $message = trim(preg_replace('/\s*'.preg_quote($link, '/').'\s*$/u', '', $text));   // the preview shows the link

        return ['edge' => 'feed', 'message' => ShareTags::ensure($message), 'link' => MarketingAnalyst::tag($link, $s, 'facebook')];   // D183: Analytics can tell which post brought a reader
    }

    /**
     * D405: the link at the end of a post's text leaves it for our first comment. The line before it ("পুরো লেখা:")
     * now says where the link is, and the comment carries that line with the link.
     *
     * @return array{0: string, 1: ?string} [the text, the comment]
     */
    public static function moveLink(string $text): array
    {
        if (! preg_match('~\s*(https?://\S+)\s*$~u', $text, $m)) {
            return [$text, null];
        }
        $lines = explode("\n", rtrim(substr($text, 0, strlen($text) - strlen($m[0]))));
        $label = 'লিংক';
        if (preg_match('/^(.+?)\s*:$/u', trim((string) end($lines)), $l)) {
            $label = $l[1];
            array_pop($lines);
        }
        $body = rtrim(implode("\n", $lines));

        return [($body !== '' ? $body."\n\n" : '').$label.': প্রথম কমেন্টে 👇', $label.': '.$m[1]];
    }

    /** D405: our own first comment with the link, right after the post. Quiet when Facebook refuses it. */
    private static function linkComment(SocialPost $s, string $postId, ?string $comment): void
    {
        if (blank($comment)) {
            return;
        }
        [$res] = self::graph($postId.'/comments', ['message' => $comment]);
        if ($id = $res?->json('id')) {
            $s->forceFill(['texts' => ['fb_link_comment' => (string) $id] + (array) $s->texts])->save();
        } else {
            AuditLog::record('marketing.comment_failed', null, ['social_post' => $s->id, 'error' => self::why($res)]);
        }
    }

    /** May this one go up? Text present, not already up, and its piece or issue is live. */
    public static function postable(SocialPost $s): ?string
    {
        if ($s->fb_post_id || ($s->status ?? 'ready') !== 'ready') {   // a new row's status is the database default
            return __('আগেই পোস্ট হয়েছে, বা তালিকা থেকে সরানো');
        }
        if (blank($s->texts['facebook'] ?? null)) {
            return __('ফেসবুকের লেখা নেই');
        }
        $subject = $s->subject;
        if (($subject instanceof Post && ! $subject->isLive()) || ($subject instanceof Issue && $subject->status !== 'published')) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');
        }

        return null;
    }

    /** @return array{0: bool, 1: string} [posted, Facebook's post id or the reason] */
    public static function publish(SocialPost $s, ?int $by = null): array
    {
        if (! self::ready()) {
            return [false, self::configured() ? __('শুধু আসল সাইট থেকে ফেসবুকে পোস্ট হয়') : __('ফেসবুকের চাবি দেওয়া নেই')];
        }
        if ($why = self::postable($s)) {
            return [false, $why];
        }
        $p = self::payload($s);
        $edge = $p['edge'];
        $comment = $p['_comment'] ?? null;
        unset($p['edge'], $p['_comment']);
        $token = (string) config('services.facebook_page.token');
        $params = $p + ['access_token' => $token];
        if (filled($secret = config('services.facebook_page.app_secret'))) {
            $params['appsecret_proof'] = hash_hmac('sha256', $token, (string) $secret);
        }
        $url = 'https://graph.facebook.com/'.config('services.facebook_page.graph_version').'/'.config('services.facebook_page.id').'/'.$edge;
        $res = rescue(fn () => Http::asForm()->timeout(25)->post($url, $params), null, false);
        $id = $res?->json('post_id') ?? $res?->json('id');
        if (! $res || ! $res->successful() || ! $id) {
            $why = mb_substr((string) ($res?->json('error.message') ?? ($res ? 'HTTP '.$res->status() : 'no connection')), 0, 280);
            $s->forceFill(['fb_error' => $why, 'fb_scheduled_at' => null])->save();
            AuditLog::record('marketing.facebook_failed', null, ['social_post' => $s->id, 'error' => $why]);

            return [false, $why];
        }
        $s->forceFill(['fb_post_id' => (string) $id, 'fb_error' => null, 'fb_scheduled_at' => null])->save();
        self::linkComment($s, (string) $id, $comment);
        $s->settle($by);   // D170: stays in the list while Instagram is still to do
        AuditLog::record('marketing.facebook', null, ['social_post' => $s->id, 'fb' => (string) $id, 'by' => $by]);

        return [true, (string) $id];
    }

    /**
     * D170 (owner): post one card as a photo on the Page, with the Facebook text (link included, since a photo post
     * shows no link preview). A post may carry several cards over time, so an earlier Facebook post doesn't stop it.
     *
     * @return array{0: bool, 1: string}
     */
    public static function publishCard(SocialPost $s, string $cardPath, string $key, ?int $by = null): array
    {
        if (! self::ready()) {
            return [false, self::configured() ? __('শুধু আসল সাইট থেকে ফেসবুকে পোস্ট হয়') : __('ফেসবুকের চাবি দেওয়া নেই')];
        }
        if (blank($s->texts['facebook'] ?? null)) {
            return [false, __('ফেসবুকের লেখা নেই')];
        }
        $subject = $s->subject;
        if (($subject instanceof Post && ! $subject->isLive()) || ($subject instanceof Issue && $subject->status !== 'published')) {
            return [false, __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়')];
        }
        $token = (string) config('services.facebook_page.token');
        [$caption, $comment] = self::moveLink(MarketingAnalyst::tag(trim((string) $s->texts['facebook']), $s, 'facebook'));   // D405
        $params = ['caption' => ShareTags::ensure($caption), 'url' => asset(ltrim($cardPath, '/')), 'access_token' => $token];   // D520
        if (filled($secret = config('services.facebook_page.app_secret'))) {
            $params['appsecret_proof'] = hash_hmac('sha256', $token, (string) $secret);
        }
        $url = 'https://graph.facebook.com/'.config('services.facebook_page.graph_version').'/'.config('services.facebook_page.id').'/photos';
        $res = rescue(fn () => Http::asForm()->timeout(25)->post($url, $params), null, false);
        $id = $res?->json('post_id') ?? $res?->json('id');
        if (! $res || ! $res->successful() || ! $id) {
            $why = mb_substr((string) ($res?->json('error.message') ?? ($res ? 'HTTP '.$res->status() : 'no connection')), 0, 280);
            AuditLog::record('marketing.facebook_failed', null, ['social_post' => $s->id, 'card' => $key, 'error' => $why]);

            return [false, $why];
        }
        $s->forceFill(['fb_post_id' => $s->fb_post_id ?: (string) $id, 'fb_error' => null] + InstagramPage::cardPosted($s, $key, 'facebook', (string) $id))->save();
        self::linkComment($s, (string) $id, $comment);
        AuditLog::record('marketing.facebook', null, ['social_post' => $s->id, 'fb' => (string) $id, 'card' => $key, 'by' => $by]);
        $s->settle($by);

        return [true, (string) $id];
    }

    /** Every 5 minutes: the posts whose chosen time has come. */
    public static function due(): int
    {
        if (! self::ready()) {
            return 0;
        }
        $n = 0;
        foreach (SocialPost::whereNotNull('fb_scheduled_at')->where('fb_scheduled_at', '<=', now())->whereNull('fb_post_id')->where('status', 'ready')->oldest('fb_scheduled_at')->limit(3)->get() as $s) {
            if (self::publish($s)[0]) {
                $n++;
                self::alsoInstagram($s);
            }
        }

        return $n;
    }

    /** Twice a day, when automatic mode is on: the oldest ready post from the last two weeks (pieces, issues, collections, posters…). */
    public static function autoPost(): ?SocialPost
    {
        if (! self::ready() || ! self::auto()) {
            return null;
        }
        $s = self::nextAuto();
        if (! $s || ! self::publish($s)[0]) {
            return null;
        }
        self::alsoInstagram($s);

        return $s;   // one per run
    }

    /** A timed or automatic post goes to Instagram too, when there is a picture Instagram accepts (owner, 2026-11-12). */
    private static function alsoInstagram(SocialPost $s): void
    {
        if (InstagramPage::ready() && InstagramPage::postable($s->fresh()) === null) {
            rescue(fn () => InstagramPage::publish($s->fresh()), null, false);
        }
    }

    /** Which post automatic mode sends next (shown to the owner on the marketing page). */
    public static function nextAuto(): ?SocialPost
    {
        $candidates = SocialPost::with('subject')->where('kind', '!=', 'weekly')->where('status', 'ready')->whereNull('fb_post_id')
            ->whereNull('fb_scheduled_at')->whereNull('fb_error')->where('created_at', '>=', now()->subDays(14))->oldest()->limit(20)->get();

        return $candidates->first(fn (SocialPost $s) => self::postable($s) === null);
    }

    /** One Graph call with the Page token. @return array{0: ?\Illuminate\Http\Client\Response, 1: array} */
    private static function graph(string $path, array $params, bool $get = false): array
    {
        $token = (string) config('services.facebook_page.token');
        $params += ['access_token' => $token];
        if (filled($secret = config('services.facebook_page.app_secret'))) {
            $params['appsecret_proof'] = hash_hmac('sha256', $token, (string) $secret);
        }
        $url = 'https://graph.facebook.com/'.config('services.facebook_page.graph_version').'/'.ltrim($path, '/');
        $res = rescue(fn () => $get ? Http::timeout(25)->get($url, $params) : Http::asForm()->timeout(40)->post($url, $params), null, false);

        return [$res, $params];
    }

    private static function why($res): string
    {
        // the upload server answers in its own shape (debug_info), not error.message
        $said = $res?->json('error.message') ?? $res?->json('debug_info.message') ?? $res?->json('message');
        $said ??= $res && trim((string) $res->body()) !== '' && ! $res->successful() ? 'HTTP '.$res->status().': '.trim(strip_tags((string) $res->body())) : null;

        return mb_substr((string) ($said ?? ($res ? 'HTTP '.$res->status() : 'no connection')), 0, 280);
    }

    /**
     * D182: send a planned post in its own format. A card goes up as a photo, a poem as several photos in one post,
     * a reel as a reel; anything else the old way (text with a link preview). The text is the Facebook text as it is
     * (the link is its last line).
     *
     * @return array{0: bool, 1: string}
     */
    public static function send(SocialPost $s, ?int $by = null): array
    {
        $images = array_values((array) ($s->media['images'] ?? []));
        $video = $s->media['video'] ?? null;
        if ($s->format === 'link' || ($s->format === 'reel' ? ! $video : ! $images)) {
            return self::publish($s, $by);
        }
        if (! self::ready()) {
            return [false, self::configured() ? __('শুধু আসল সাইট থেকে ফেসবুকে পোস্ট হয়') : __('ফেসবুকের চাবি দেওয়া নেই')];
        }
        if ($why = self::postable($s)) {
            return [false, $why];
        }
        $page = (string) config('services.facebook_page.id');
        $text = MarketingAnalyst::tag(trim((string) $s->texts['facebook']), $s, 'facebook');
        $comment = null;
        if ($s->format !== 'reel') {
            [$text, $comment] = self::moveLink($text);   // D405: the link goes in our first comment
        }
        $text = ShareTags::ensure($text);   // D520
        $id = null;
        $res = null;
        if ($s->format === 'reel') {
            [$res] = self::graph($page.'/video_reels', ['upload_phase' => 'start']);
            $videoId = $res?->json('video_id');
            if ($videoId) {
                // The file is on this server, so hand Facebook the video itself. Asking Facebook to fetch it from our
                // address failed with a bare "HTTP 422" (14 Nov 2026); fetching stays only as the fallback.
                $to = 'https://rupload.facebook.com/video-upload/'.config('services.facebook_page.graph_version').'/'.$videoId;
                $auth = ['Authorization' => 'OAuth '.config('services.facebook_page.token')];
                $file = public_path(ltrim($video, '/'));
                $up = is_file($file) ? rescue(fn () => Http::withHeaders($auth + ['offset' => '0', 'file_size' => (string) filesize($file)])
                    ->withBody((string) file_get_contents($file), 'application/octet-stream')->timeout(120)->post($to), null, false) : null;
                if (! $up || ! $up->successful()) {
                    $byUrl = rescue(fn () => Http::withHeaders($auth + ['file_url' => asset(ltrim($video, '/'))])->timeout(60)->post($to), null, false);
                    $up = $byUrl && ($byUrl->successful() || ! $up) ? $byUrl : $up;
                }
                if ($up && $up->successful()) {
                    [$res] = self::graph($page.'/video_reels', ['upload_phase' => 'finish', 'video_id' => $videoId, 'video_state' => 'PUBLISHED', 'description' => $text]);
                    $id = $res?->successful() ? (string) $videoId : null;
                } else {
                    $res = $up;
                }
            }
        } elseif (count($images) === 1) {
            [$res] = self::graph($page.'/photos', ['caption' => $text, 'url' => asset(ltrim($images[0], '/'))]);
            $id = $res?->json('post_id') ?? $res?->json('id');
        } else {
            $attached = [];
            foreach ($images as $i => $img) {
                [$res] = self::graph($page.'/photos', ['published' => 'false', 'url' => asset(ltrim($img, '/'))]);
                if (! ($photo = $res?->json('id'))) {
                    $attached = [];
                    break;
                }
                $attached["attached_media[$i]"] = json_encode(['media_fbid' => (string) $photo]);
            }
            if ($attached) {
                [$res] = self::graph($page.'/feed', ['message' => $text] + $attached);
                $id = $res?->json('id');
            }
        }
        if (! $id) {
            $why = self::why($res);
            $s->forceFill(['fb_error' => $why])->save();
            AuditLog::record('marketing.facebook_failed', null, ['social_post' => $s->id, 'format' => $s->format, 'error' => $why]);

            return [false, $why];
        }
        $s->forceFill(['fb_post_id' => (string) $id, 'fb_error' => null, 'fb_scheduled_at' => null])->save();
        self::linkComment($s, (string) $id, $comment);
        $s->settle($by);
        AuditLog::record('marketing.facebook', null, ['social_post' => $s->id, 'fb' => (string) $id, 'format' => $s->format, 'by' => $by]);

        return [true, (string) $id];
    }

    /**
     * Facebook takes a reel in and only then processes it, so "accepted" is not yet "on the Page". For a day after
     * sending, ask how it went: ready (with its address), still processing, or failed (noted as the post's error).
     */
    public static function checkReels(): int
    {
        if (! self::ready()) {
            return 0;
        }
        $n = 0;
        foreach (SocialPost::where('format', 'reel')->whereNotNull('fb_post_id')->where('updated_at', '>=', now()->subDay())->limit(20)->get() as $s) {
            if (in_array($s->texts['fb_state'] ?? '', ['ready', 'error'], true)) {
                continue;
            }
            [$res] = self::graph($s->fb_post_id, ['fields' => 'status,permalink_url'], true);
            $state = (string) ($res?->json('status.video_status') ?? '');
            if (! $res?->successful() || $state === '') {
                continue;
            }
            $link = (string) $res->json('permalink_url');
            $texts = ['fb_state' => $state === 'ready' ? 'ready' : ($state === 'error' ? 'error' : 'processing')] + ($link !== '' ? ['fb_link' => 'https://www.facebook.com'.(str_starts_with($link, '/') ? $link : '/'.$link)] : []) + (array) $s->texts;
            $s->forceFill(['texts' => $texts] + ($state === 'error' ? ['fb_error' => 'Facebook could not process the video'] : []))->save();
            $n++;
        }

        return $n;
    }

    /** Where a post can be seen on Facebook. */
    public static function linkTo(SocialPost $s): ?string
    {
        if (! $s->fb_post_id) {
            return null;
        }

        return (string) ($s->texts['fb_link'] ?? 'https://www.facebook.com/'.($s->format === 'reel' && $s->media ? 'reel/' : '').$s->fb_post_id);
    }

    /** Our own comment under our post (a riddle's answer the next morning). Needs the Page's permission to comment; quiet if it has none. */
    public static function comment(SocialPost $s): bool
    {
        if (! self::ready() || ! $s->fb_post_id || $s->fb_comment_id || blank($s->comment)) {
            return false;
        }
        [$res] = self::graph($s->fb_post_id.'/comments', ['message' => (string) $s->comment]);
        $id = $res?->json('id');
        $s->forceFill(['fb_comment_id' => $id ? (string) $id : 'failed', 'comment_at' => null])->save();
        if (! $id) {
            AuditLog::record('marketing.comment_failed', null, ['social_post' => $s->id, 'error' => self::why($res)]);
        }

        return (bool) $id;
    }

    /** What each permission of the Page token lets the marketing plan do (owner: "how to check you can comment on Facebook?"). */
    public const NEEDS = [
        'pages_manage_posts' => 'ফেসবুকে পোস্ট, ছবি ও রিল দেওয়া',
        'pages_read_engagement' => 'পোস্টে কত কমেন্ট, শেয়ার হল তা পড়া',
        'pages_manage_engagement' => 'ধাঁধার উত্তর আমাদের পোস্টের নিচে কমেন্ট করা',
        'read_insights' => 'কতজন পোস্ট দেখলেন (রিচ) আর অনুসরণকারীর সংখ্যা পড়া',
        'instagram_basic' => 'ইনস্টাগ্রাম অ্যাকাউন্টটি চেনা',
        'instagram_content_publish' => 'ইনস্টাগ্রামে ছবি ও রিল দেওয়া',
        'instagram_manage_insights' => 'ইনস্টাগ্রামে কতজন দেখলেন, সেভ করলেন তা পড়া',
        'pages_read_user_content' => 'ফেসবুকে পাঠকের কমেন্ট পড়া (উত্তর দেওয়ার জন্য)',
        'instagram_manage_comments' => 'ইনস্টাগ্রামে পাঠকের কমেন্ট পড়া ও উত্তর দেওয়া',
    ];

    /**
     * Ask Facebook what the Page token is allowed to do and when it runs out.
     *
     * @return array{ok: bool, scopes: list<string>, expires: ?string, error: ?string}
     */
    public static function permissions(): array
    {
        if (! self::ready()) {
            return ['ok' => false, 'scopes' => [], 'expires' => null, 'error' => self::configured() ? (string) __('শুধু আসল সাইট থেকে ফেসবুকে পোস্ট হয়') : (string) __('ফেসবুকের চাবি দেওয়া নেই')];
        }
        [$res] = self::graph('debug_token', ['input_token' => (string) config('services.facebook_page.token')], true);
        $d = (array) ($res?->json('data') ?? []);
        if (! $res?->successful() || ! ($d['is_valid'] ?? false)) {
            return ['ok' => false, 'scopes' => [], 'expires' => null, 'error' => (string) ($d['error']['message'] ?? self::why($res))];
        }
        $exp = (int) ($d['expires_at'] ?? 0);

        return ['ok' => true, 'scopes' => array_values(array_map('strval', (array) ($d['scopes'] ?? []))), 'expires' => $exp > 0 ? \Illuminate\Support\Carbon::createFromTimestamp($exp)->timezone('Asia/Kolkata')->format('d/m/Y') : null, 'error' => null];
    }

    public static function followers(): ?int
    {
        if (! self::ready()) {
            return null;
        }
        [$res] = self::graph((string) config('services.facebook_page.id'), ['fields' => 'followers_count'], true);

        return $res?->successful() && $res->json('followers_count') !== null ? (int) $res->json('followers_count') : null;
    }

    /** What readers did with a post: reactions, comments, shares, and how many saw it (when the token may read that). */
    public static function numbers(SocialPost $s): array
    {
        if (! self::ready() || ! $s->fb_post_id) {
            return [];
        }
        [$res] = self::graph($s->fb_post_id, ['fields' => 'shares,comments.summary(true).limit(0),reactions.summary(true).limit(0)'], true);
        $out = [];
        if ($res?->successful()) {
            $out = ['reactions' => (int) $res->json('reactions.summary.total_count'), 'comments' => (int) $res->json('comments.summary.total_count'), 'shares' => (int) $res->json('shares.count')];
        }
        foreach (['post_total_media_view_unique', 'post_impressions_unique'] as $metric) {   // D405: Meta renamed reach to "viewers" in 2025; the old name is the fallback
            [$ins] = self::graph($s->fb_post_id.'/insights', ['metric' => $metric], true);
            if ($ins?->successful() && ($reach = $ins->json('data.0.values.0.value')) !== null) {
                $out['reach'] = (int) $reach;
                break;
            }
        }

        return $out;
    }
}
