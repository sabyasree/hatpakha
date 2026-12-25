<?php

namespace App\Support;

use App\Models\Post;
use App\Models\PushSubscription;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * D127/D128: who gets a phone notification when a piece goes live, and the once-a-day note.
 * Each browser hears about a piece at most once, whichever way it asked (account follows or topics).
 */
final class PushNotifier
{
    /** A new piece: followers of its serial or writers, through their account or a topic on the browser. Returns how many were delivered. */
    public static function forPost(Post $post): int
    {
        if (! WebPush::configured()) {
            return 0;
        }
        $link = $post->url().'?utm_source=hatpakha-push&utm_medium=push';
        $done = [];
        $sent = 0;
        $send = function ($subs, array $message) use (&$done, &$sent) {
            foreach ($subs as $sub) {
                if (! isset($done[$sub->id])) {
                    $done[$sub->id] = true;
                    $sent += WebPush::send($sub, $message) ? 1 : 0;
                }
            }
        };

        if ($post->serial_id && $post->serial) {
            $users = DB::table('serial_follows')->where('serial_id', $post->serial_id)->pluck('user_id');
            $send(self::subscribers($users, 'serial:'.$post->serial_id),
                ['title' => $post->serial->title.': নতুন পর্ব', 'body' => Bn::trim($post->episodeLabel().' · '.$post->title, ' ·'), 'url' => $link, 'tag' => 'serial-'.$post->serial_id, 'kind' => 'serial'] + self::extras($post));
        }
        foreach ($post->authors->where('is_desk', false) as $author) {
            $users = DB::table('follows')->where('author_id', $author->id)->pluck('user_id');
            $send(self::subscribers($users, 'author:'.$author->id),
                ['title' => $author->publicName().'-এর নতুন লেখা', 'body' => $post->title, 'url' => $link, 'tag' => 'post-'.$post->id, 'kind' => 'post'] + self::extras($post));
        }

        // D132: readers who asked for every new piece of a section (e.g. only কবিতা). No account needed.
        // D434: a daily desk serial reaches the section's subscribers only with the episodes it is marketed with (1, 6, 11… and the last)
        if ($post->section_id && $post->section && (! $post->serial_id || ! $post->serial || $post->serial->marketsEpisode((int) $post->episode_no))) {
            $send(PushSubscription::whereJsonContains('topics', 'section:'.$post->section_id)->limit(5000)->get(),
                ['title' => $post->section->name_bn.': নতুন লেখা', 'body' => $post->title, 'url' => $link, 'tag' => 'post-'.$post->id, 'kind' => 'section'] + self::extras($post));
        }

        return $sent;
    }

    /**
     * D440: what a notice about one piece carries besides its words: the piece's picture when it has a wide one, and
     * the mark that lets the phone offer "পরে পড়ব" beside "পড়ুন". Only our own addresses.
     *
     * @return array{image?: string, later?: bool}
     */
    public static function extras(?Post $post): array
    {
        if (! $post) {
            return [];
        }

        return ['later' => true] + ($post->hasLargeImage() ? ['image' => asset($post->featured_image_path)] : []);
    }

    /** The piece an address of ours opens, or null (a list, a game, another site). */
    public static function postAt(?string $url): ?Post
    {
        $path = trim((string) parse_url((string) $url, PHP_URL_PATH), '/');
        if ($path === '' || str_contains($path, '/') || ! str_starts_with((string) $url, rtrim(url('/'), '/').'/')) {
            return null;
        }

        return Post::published()->where('slug', Slug::normalize($path))->first();
    }

    /** D132: the owner's announcement goes out in batches of 200 a minute (so a big list never times out). */
    public static function announceBatch(int $size = 200): int
    {
        // D440: one with a time set waits for it
        $a = \App\Models\PushAnnouncement::whereIn('status', ['queued', 'sending'])
            ->where(fn ($q) => $q->whereNull('send_at')->orWhere('send_at', '<=', now()))->oldest('id')->first();
        if (! $a || ! WebPush::configured()) {
            return 0;
        }
        $a->status === 'queued' && $a->forceFill(['status' => 'sending'])->save();
        $subs = self::audience($a->audience)->where('id', '>', $a->last_id)->orderBy('id')->limit($size)->get();
        $extra = array_filter(['image' => $a->image, 'later' => self::postAt($a->url) !== null]);
        $sent = 0;
        foreach ($subs as $sub) {
            $sent += WebPush::send($sub, ['title' => $a->title, 'body' => $a->body, 'url' => $a->url, 'tag' => 'announce-'.$a->id, 'kind' => 'announce'] + $extra) ? 1 : 0;
        }
        $a->forceFill(['last_id' => $subs->max('id') ?? $a->last_id, 'sent' => $a->sent + $sent])->save();
        if ($subs->count() < $size) {
            $a->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
            \App\Models\AuditLog::record('push.announced', null, ['announcement' => $a->id, 'sent' => $a->sent]);
        }

        return $sent;
    }

    /** D440: the groups an announcement can go to (key => label for the desk). */
    public const AUDIENCES = [
        'all' => 'ফোনে খবর চালু থাকা সবাই',
        'daily' => 'শুধু যাঁরা রোজকার খবর চেয়েছেন',
        'serials' => 'যাঁরা কোনো ধারাবাহিকের খবর চেয়েছেন',
        'games' => 'যাঁরা খেলার রিমাইন্ডার চেয়েছেন',
        'account' => 'যাঁদের অ্যাকাউন্ট আছে',
    ];

    /** The phones of one group. An unknown group is nobody, never everybody. */
    public static function audience(string $audience)
    {
        return match ($audience) {
            'all' => PushSubscription::query(),
            'daily', 'games' => PushSubscription::whereJsonContains('topics', $audience),
            'serials' => PushSubscription::where('topics', 'like', '%"serial:%'),
            'account' => PushSubscription::whereNotNull('user_id'),
            default => PushSubscription::whereRaw('1 = 0'),
        };
    }

    /** Browsers linked to one of these accounts (topic "account"), or that asked for this topic. */
    private static function subscribers($userIds, string $topic)
    {
        return PushSubscription::query()
            ->where(fn ($q) => $q->where(fn ($a) => $a->whereIn('user_id', $userIds)->whereJsonContains('topics', 'account'))->orWhereJsonContains('topics', $topic))
            ->limit(5000)->get();
    }

    /** Once a day (evening): the pieces published since the last note. Nothing new, nothing sent. */
    public static function daily(): int
    {
        if (! WebPush::configured() || ! config('services.webpush.daily', true)) {
            return 0;
        }
        $since = Setting::get('push.daily_last');
        $since = $since ? \Illuminate\Support\Carbon::parse($since) : now()->subDay();
        $posts = Post::published()->where('published_at', '>', max($since, now()->subDays(2)))->where('published_at', '<=', now())
            ->where('noindex', false)->latest('published_at')->get(['id', 'slug', 'title', 'published_at', 'featured_image_path', 'featured_image_width']);
        Setting::put('push.daily_last', now()->toIso8601String());
        if ($posts->isEmpty()) {
            return 0;
        }
        Setting::put('push.daily_sent_on', now('Asia/Kolkata')->toDateString());
        $n = $posts->count();
        // D312: today's Bengali date first (West Bengal when checked, else Bangladesh), e.g. "১১ অগ্রহায়ণ · আজ হাতপাখায় …"
        $d = \App\Http\Controllers\BanglaCalendarController::today();
        $bn = rescue(fn () => BanglaDate::wb($d) ?? BanglaDate::bd($d), null, false);
        $date = $bn ? Bn::num((string) $bn[2]).' '.BanglaDate::MONTHS[$bn[1] - 1].' · ' : '';
        $message = [
            'title' => $date.($n === 1 ? 'আজ হাতপাখায় নতুন লেখা' : 'আজ হাতপাখায় '.Bn::num((string) $n).'টি নতুন লেখা'),
            'body' => $posts->take(3)->pluck('title')->implode(' · ').($n > 3 ? ' …' : ''),
            'url' => ($n === 1 ? $posts->first()->url() : url('/').'/').'?utm_source=hatpakha-push&utm_medium=push&utm_campaign=daily',
            'tag' => 'daily', 'kind' => 'daily',
        ] + ($n === 1 ? self::extras($posts->first()) : []);
        $sent = 0;
        PushSubscription::whereJsonContains('topics', 'daily')->chunkById(500, function ($subs) use ($message, &$sent) {
            foreach ($subs as $sub) {
                $sent += WebPush::send($sub, $message) ? 1 : 0;
            }
        });

        return $sent;
    }

    /**
     * D182, the streak-saver: at 20:45, a reader who played yesterday (two days or more in a row) and not yet today
     * gets one reminder, on the phones where they switched on "খেলার রিমাইন্ডার". Never more than one note a day: a
     * phone that already got today's new-pieces note is skipped. Two wordings are tried (odd and even accounts);
     * the link says which, so the numbers show the better one.
     */
    public static function streakSaver(): int
    {
        if (! WebPush::configured()) {
            return 0;
        }
        $today = now('Asia/Kolkata')->toDateString();
        $dailyWent = Setting::get('push.daily_sent_on') === $today;
        $played = \Illuminate\Support\Facades\DB::table('game_scores')->where('day', $today)->distinct()->pluck('user_id');
        $due = \Illuminate\Support\Facades\DB::table('game_scores')->where('day', now('Asia/Kolkata')->subDay()->toDateString())->whereNotIn('user_id', $played)->distinct()->limit(3000)->pluck('user_id');
        $sent = 0;
        foreach (PushSubscription::whereIn('user_id', $due)->whereJsonContains('topics', 'games')->get()->groupBy('user_id') as $userId => $subs) {
            $user = \App\Models\User::find($userId);
            $streak = $user ? GameScores::streak($user) : ['now' => 0, 'rest' => []];
            $days = $streak['now'];
            if ($days < 2) {
                continue;
            }
            // D330 (game designers): with the week's rest day still free, missing today breaks nothing: no nudge, no worry
            $restUsed = collect($streak['rest'])->contains(fn ($r) => \Illuminate\Support\Carbon::parse($r)->diffInDays(\Illuminate\Support\Carbon::parse($today)) < 7);
            if (! $restUsed) {
                continue;
            }
            $a = $userId % 2 === 0;
            $message = [
                'title' => $a ? 'টানা '.Bn::num((string) $days).' দিন খেলছেন' : 'আজকের ধাঁধাটা এখনও বাকি',
                'body' => $a ? 'আজ খেললে '.Bn::num((string) ($days + 1)).' দিন হবে। দু মিনিটের খেলা।' : 'টানা '.Bn::num((string) $days).' দিনের ধারাটা ধরে রাখুন। দু মিনিট লাগবে।',
                'url' => Url::to('/khela/aaj').'?utm_source=hatpakha-push&utm_medium=push&utm_campaign=streak-'.($a ? 'a' : 'b'),
                'tag' => 'streak', 'kind' => 'streak',
            ];
            foreach ($subs as $sub) {
                if ($dailyWent && in_array('daily', (array) $sub->topics, true)) {
                    continue;
                }
                $sent += WebPush::send($sub, $message) ? 1 : 0;
            }
        }

        return $sent;
    }
}
