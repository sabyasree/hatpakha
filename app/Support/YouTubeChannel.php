<?php

namespace App\Support;

use App\Filament\Pages\Marketing;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SocialPost;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * The reels on the Hatpakha YouTube channel, as Shorts (D417; owner, 2026-12-12: "we can post all the reels in
 * youtube channel… build the system to post automatically").
 *
 *   - An admin signs in once with Google from /desk (মার্কেটিং → YouTube), with the account that owns the channel. The
 *     lasting key Google returns is kept encrypted; the hourly key is renewed by itself. The Google app is the one of
 *     "Google দিয়ে ঢুকুন" (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET): no new key in ENV_FILE.
 *   - What goes: every reel the studio has drawn (a line from a piece, the riddle, the serial's "tomorrow" reel) that
 *     the owner has not put aside, the newest first, so today's reel goes today and the older ones follow. Six a day
 *     at most, three hours apart. Nothing is drawn or written for YouTube: the video and words are the reel's own.
 *   - The owner's switch stops it (on once connected: the owner asked for automatic). Only from the live site.
 *   - YouTube has no way for a program to write channel posts (the "Posts" tab): videos only.
 */
final class YouTubeChannel
{
    public const AUTO = 'youtube.auto';

    public const TOKEN = 'youtube.token';

    private const SCOPE = 'https://www.googleapis.com/auth/youtube.upload';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const UPLOAD_URL = 'https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet%2Cstatus';

    public static function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public static function connected(): bool
    {
        return self::stored() !== null;
    }

    public static function ready(): bool
    {
        return self::configured() && self::connected() && MailGuard::live();
    }

    /** On unless the owner switched it off. */
    public static function auto(): bool
    {
        return Setting::get(self::AUTO) !== '0';
    }

    public static function redirectUri(): string
    {
        return rtrim(url('/'), '/').'/desk/youtube-connect';
    }

    /** Google's sign-in page, for the admin to allow uploads to the channel. */
    public static function authorizeUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'response_type' => 'code',
            'client_id' => (string) config('services.google.client_id'),
            'redirect_uri' => self::redirectUri(),
            'state' => $state,
            'scope' => self::SCOPE,
            'access_type' => 'offline',   // a lasting key, so nobody has to sign in again each hour
            'prompt' => 'consent',
        ]);
    }

    /** The code Google sends back, swapped for the keys. @return array{0: bool, 1: string} */
    public static function exchange(string $code): array
    {
        $res = rescue(fn () => Http::asForm()->timeout(25)->post(self::TOKEN_URL, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => self::redirectUri(),
            'client_id' => (string) config('services.google.client_id'),
            'client_secret' => (string) config('services.google.client_secret'),
        ]), null, false);
        if (! $res?->successful() || blank($res->json('access_token'))) {
            return [false, self::why($res)];
        }
        if (blank($res->json('refresh_token'))) {
            return [false, __('Google স্থায়ী চাবি দেয়নি; আবার সাইন ইন করুন।')];
        }
        self::keep((string) $res->json('access_token'), (int) $res->json('expires_in'), (string) $res->json('refresh_token'));

        return [true, ''];
    }

    /** @return array{access: string, expires_at: int, refresh: string}|null */
    public static function stored(): ?array
    {
        $raw = Setting::get(self::TOKEN);
        if (blank($raw)) {
            return null;
        }
        $t = rescue(fn () => json_decode(Crypt::decryptString((string) $raw), true), null, false);

        return is_array($t) && filled($t['refresh'] ?? null) ? $t + ['access' => '', 'expires_at' => 0] : null;
    }

    public static function disconnect(): void
    {
        Setting::put(self::TOKEN, null);
    }

    private static function keep(string $access, int $seconds, string $refresh): void
    {
        Setting::put(self::TOKEN, Crypt::encryptString((string) json_encode(['access' => $access, 'expires_at' => now()->getTimestamp() + $seconds, 'refresh' => $refresh])));
    }

    /** The hourly key, renewed with the lasting one when it is near its end. */
    private static function token(): ?string
    {
        $t = self::stored();
        if (! $t) {
            return null;
        }
        if ($t['access'] !== '' && $t['expires_at'] > now()->addMinutes(5)->getTimestamp()) {
            return (string) $t['access'];
        }
        $res = rescue(fn () => Http::asForm()->timeout(25)->post(self::TOKEN_URL, [
            'grant_type' => 'refresh_token',
            'refresh_token' => (string) $t['refresh'],
            'client_id' => (string) config('services.google.client_id'),
            'client_secret' => (string) config('services.google.client_secret'),
        ]), null, false);
        if (! $res?->successful() || blank($res->json('access_token'))) {
            return null;
        }
        self::keep((string) $res->json('access_token'), (int) $res->json('expires_in'), (string) $t['refresh']);

        return (string) $res->json('access_token');
    }

    /** The reel's video file on this server, when it is there and of a size YouTube and we can handle. */
    public static function file(SocialPost $s): ?string
    {
        $path = $s->media['video'] ?? null;
        $file = is_string($path) && preg_match('~^media/cards/[\w/]+\.mp4$~', $path) ? public_path($path) : null;

        return $file && is_file($file) && filesize($file) > 0 && filesize($file) <= 60 * 1024 * 1024 ? $file : null;
    }

    /** May this one go to YouTube? null = yes, else why not. */
    public static function postable(SocialPost $s): ?string
    {
        if ($s->yt_video_id) {
            return __('আগেই YouTube-এ দেওয়া হয়েছে');
        }
        if ($s->format !== 'reel') {
            return __('শুধু রিল YouTube-এ যায়');
        }
        if (! self::file($s)) {
            return __('রিলের ভিডিও এখনও তৈরি হয়নি');
        }
        $subject = $s->subject;
        if (($s->subject_type && ! $subject) || ($subject instanceof Post && ! $subject->isLive()) || ($subject instanceof Issue && $subject->status !== 'published')) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');
        }
        if ($subject instanceof Post && \App\Ai\Marketer::kids($subject)) {
            return __('ছোটদের বিভাগের লেখা এখন নিজে থেকে যায় না');   // D185
        }

        return null;
    }

    private static function waiting()
    {
        return SocialPost::with('subject')->where('format', 'reel')->whereIn('status', ['ready', 'posted'])->whereNotNull('media')
            ->whereNull('yt_video_id')->whereNull('yt_error');
    }

    /** How many reels are still to go up. */
    public static function left(): int
    {
        return self::waiting()->count();
    }

    /** Which reel goes next: the newest that has not gone and has not failed. */
    public static function next(): ?SocialPost
    {
        return self::waiting()->latest('id')->limit(30)->get()->first(fn (SocialPost $s) => self::postable($s) === null);
    }

    /** Six times a day when the switch is on: one reel. */
    public static function autoPost(): ?SocialPost
    {
        if (! self::ready() || ! self::auto()) {
            return null;
        }
        $s = self::next();

        return $s && self::publish($s)[0] ? $s : null;
    }

    /** The video's title on YouTube: what it is about, never our desk label. At most 100 letters, no angle brackets. */
    public static function title(SocialPost $s): string
    {
        $reel = (array) ($s->design['reel'] ?? []);
        $subject = $s->subject;
        if ($s->kind === 'riddle' && filled($reel['clue'] ?? null)) {
            $title = 'ধাঁধা: '.$reel['clue'];
        } elseif ($subject instanceof Post) {
            $title = $subject->title.(filled($reel['by'] ?? null) && $s->kind !== 'serial' ? ' | '.$reel['by'] : '');
        } else {
            $title = trim(preg_replace('/^রিল:\s*/u', '', (string) $s->title));
        }
        $title = trim(preg_replace('/\s+/u', ' ', str_replace(['<', '>'], '', $title)));
        $tail = ' | হাতপাখা';

        return mb_strlen($title) + mb_strlen($tail) <= 100 ? $title.$tail : rtrim(mb_substr($title, 0, 99)).'…';
    }

    /** The words under the video: the reel's own text, then the address (counted in Analytics as from YouTube). */
    public static function description(SocialPost $s): string
    {
        $text = ShareTags::ensure(trim((string) ($s->texts['instagram'] ?? $s->texts['facebook'] ?? '')));   // D520
        $link = MarketingAnalyst::tag(Marketing::link($s), $s, 'youtube');
        $about = 'হাতপাখা — বাংলা অনলাইন সাহিত্য পত্রিকা (ISSN 2321-3035): '.Url::to('/');

        return mb_substr(str_replace(['<', '>'], '', trim($text."\n\n".$link."\n\n".$about)), 0, 4800);
    }

    /** @return array{0: bool, 1: string} [uploaded, YouTube's video id or the reason] */
    public static function publish(SocialPost $s, ?int $by = null): array
    {
        if (! self::configured()) {
            return [false, __('Google অ্যাপের চাবি দেওয়া নেই')];
        }
        if (! MailGuard::live()) {
            return [false, __('শুধু আসল সাইট থেকে YouTube-এ ভিডিও যায়')];
        }
        if ($why = self::postable($s)) {
            return [false, $why];
        }
        if (! ($token = self::token())) {
            return [false, __('YouTube-এ আবার সাইন ইন করতে হবে (মার্কেটিং পাতায়)')];
        }
        $file = (string) self::file($s);
        $about = [
            'snippet' => ['title' => self::title($s), 'description' => self::description($s), 'categoryId' => '24',
                'defaultLanguage' => 'bn', 'defaultAudioLanguage' => 'bn',
                'tags' => ['হাতপাখা', 'বাংলা সাহিত্য', $s->kind === 'riddle' ? 'বাংলা ধাঁধা' : 'বাংলা কবিতা ও গল্প', 'Hatpakha', 'Bengali literature']],
            'status' => ['privacyStatus' => 'public', 'selfDeclaredMadeForKids' => false, 'embeddable' => true],
        ];
        // step 1: tell YouTube about the video; it answers with the address to send the file to
        $start = rescue(fn () => Http::withToken($token)->withHeaders(['X-Upload-Content-Length' => (string) filesize($file), 'X-Upload-Content-Type' => 'video/mp4'])
            ->timeout(40)->post(self::UPLOAD_URL, $about), null, false);
        $to = $start?->header('Location');
        if (! $start?->successful() || blank($to) || ! str_starts_with((string) $to, 'https://www.googleapis.com/')) {
            return self::failed($s, $start);
        }
        // step 2: the file itself
        $res = rescue(fn () => Http::withToken($token)->withBody((string) file_get_contents($file), 'video/mp4')->timeout(240)->put((string) $to), null, false);
        $id = $res?->json('id');
        if (! $res?->successful() || ! is_string($id) || ! preg_match('/^[\w-]{6,40}$/', $id)) {
            return self::failed($s, $res);
        }
        $s->forceFill(['yt_video_id' => $id, 'yt_error' => null])->save();
        AuditLog::record('marketing.youtube', null, ['social_post' => $s->id, 'yt' => $id, 'by' => $by]);

        return [true, $id];
    }

    /** Where a reel can be seen on YouTube. */
    public static function linkTo(SocialPost $s): ?string
    {
        return $s->yt_video_id ? 'https://www.youtube.com/shorts/'.$s->yt_video_id : null;
    }

    /** @return array{0: false, 1: string} */
    private static function failed(SocialPost $s, $res): array
    {
        $why = self::why($res);
        // a refused sign-in or a full day's allowance is not the reel's fault: it is tried again later
        if (! in_array($res?->status(), [401, 403, 429], true) && $res !== null) {
            $s->forceFill(['yt_error' => $why])->save();
        }
        AuditLog::record('marketing.youtube_failed', null, ['social_post' => $s->id, 'error' => $why]);

        return [false, $why];
    }

    private static function why($res): string
    {
        $said = $res?->json('error.message') ?? $res?->json('error_description') ?? (is_string($res?->json('error')) ? $res->json('error') : null);

        return mb_substr((string) ($said ?? ($res ? 'HTTP '.$res->status() : 'no connection')), 0, 280);
    }
}
