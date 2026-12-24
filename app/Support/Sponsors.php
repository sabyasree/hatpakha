<?php

namespace App\Support;

use App\Ai\SponsorScreen;
use App\Models\AuditLog;
use App\Models\Newsletter;
use App\Models\Payment;
use App\Models\SponsorBooking;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * D474: self-serve sponsor bookings (reverses D454's "no prices, built when a first sponsor agrees").
 *
 * Three places, one sponsor in each at a time, always labelled "সৌজন্যে": a line under pieces, a card on the home
 * page, a line in one weekly letter. Never on children's pages, printable or pack pages, the editorial, or inside a
 * piece's text. Links carry rel="sponsored nofollow noopener".
 *
 * Automatic within the house rule: after payment the words are read against a fixed list and by the AI; a booking
 * that is clearly fine is scheduled by itself (Handover job "sponsors"), goes live on its first day and ends after its
 * last. Anything doubtful, every picture, and everything while the AI is off waits in /desk for the owner's click.
 * Declining is always the owner's click and refunds the whole payment.
 */
final class Sponsors
{
    /** Places and prices in rupees: days => price (0 days = one letter). The owner raises a price here. */
    public const PLACES = [
        'line' => ['name' => 'লেখার নিচে এক লাইন', 'what' => 'প্রতিটি লেখার শেষে, "সৌজন্যে" লেখা দিয়ে: আপনার নাম, এক বাক্য আর লিংক।', 'prices' => [7 => 199, 30 => 599], 'max' => 90, 'image' => false],
        'home' => ['name' => 'প্রথম পাতার কার্ড', 'what' => 'প্রথম পাতায় একটি কার্ড, "সৌজন্যে" লেখা দিয়ে: ছবি, শিরোনাম আর লিংক।', 'prices' => [7 => 299, 30 => 899], 'max' => 60, 'image' => true],
        'letter' => ['name' => 'সাপ্তাহিক চিঠিতে এক লাইন', 'what' => 'পাঠকদের সাপ্তাহিক ই-মেল চিঠির একটিতে, "সৌজন্যে" লেখা দিয়ে: আপনার নাম, এক বাক্য আর লিংক।', 'prices' => [0 => 249], 'max' => 90, 'image' => false],
    ];

    /** The rules a sponsor ticks, and the AI reads against. */
    public const RULES = [
        'বাজি, জুয়া, লটারি বা ফ্যান্টাসি গেম নয়।', 'ঋণ, ক্রেডিট কার্ড বা টাকা ধার দেওয়ার বিজ্ঞাপন নয়।', 'মদ, তামাক বা অন্য নেশার জিনিস নয়।', 'প্রাপ্তবয়স্কদের বিষয় নয়।',
        'রাজনৈতিক বা ধর্মীয় প্রচার নয়।', 'রোগ সারানো বা স্বাস্থ্যের দাবি নয়।', 'ক্রিপ্টো বা তাড়াতাড়ি বড়লোক হওয়ার প্রস্তাব নয়।', 'বিভ্রান্তিকর বা যাচাই করা যায় না এমন দাবি নয়।', 'লেখা বাংলা বা ইংরেজিতে।',
    ];

    public const SPONSOR_MAX = 40;

    /** An unpaid booking keeps its dates this long (minutes), so two people cannot pay for the same days. One hold at a time per e-mail address and per sender. */
    public const HOLD_MINUTES = 15;

    /** An unpaid booking whose time ran out is kept this many days (status "expired"), so a payment that still comes finds it. */
    public const KEEP_EXPIRED_DAYS = 30;

    /** How far ahead a start day may be. */
    public const AHEAD_DAYS = 90;

    /** At most this many letter bookings wait for their letter. */
    public const LETTER_QUEUE = 4;

    /** The picture of a home card: cut to this size, at most this many bytes after re-encoding. */
    public const IMAGE = [1200, 675, 300 * 1024];

    private const HOLDING = ['paid_waiting', 'scheduled', 'live'];

    public static function enabled(): bool
    {
        return Razorpay::enabled();
    }

    public static function today(?CarbonInterface $now = null): Carbon
    {
        return Carbon::parse(($now ?? now())->copy()->timezone('Asia/Kolkata')->toDateString());
    }

    /** Price in paise for a place and a length, or null. */
    public static function price(string $place, int $days): ?int
    {
        $rupees = self::PLACES[$place]['prices'][$days] ?? null;

        return $rupees === null ? null : $rupees * 100;
    }

    /** Bookings that hold a place: paid ones, and unpaid ones still inside their half hour. */
    private static function holders(string $place)
    {
        return SponsorBooking::where('placement', $place)->where(fn ($q) => $q->whereIn('status', self::HOLDING)
            ->orWhere(fn ($q) => $q->where('status', 'unpaid')->where('hold_until', '>', now())));
    }

    /** Is the place free on these days (both included)? */
    public static function free(string $place, CarbonInterface $from, CarbonInterface $to, ?int $except = null): bool
    {
        if ($place === 'letter') {
            return self::holders('letter')->whereNull('newsletter_id')->when($except, fn ($q) => $q->where('id', '!=', $except))->count() < self::LETTER_QUEUE;
        }

        return ! self::holders($place)->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->whereDate('starts_on', '<=', $to->toDateString())->whereDate('ends_on', '>=', $from->toDateString())->exists();
    }

    /** The first day from tomorrow on which the place is free for this many days, or null inside the booking window. */
    public static function firstFree(string $place, int $days, ?int $except = null, ?CarbonInterface $from = null): ?Carbon
    {
        $day = Carbon::parse(($from ?? self::today()->addDay())->toDateString());
        $last = self::today()->addDays(self::AHEAD_DAYS);
        $taken = self::taken($place, $except);
        while ($day->lte($last)) {
            $end = $day->copy()->addDays($days - 1);
            $inTheWay = null;
            foreach ($taken as [$a, $b]) {
                if ($a->lte($end) && $b->gte($day)) {
                    $inTheWay = $b;
                    break;
                }
            }
            if (! $inTheWay) {
                return $day;
            }
            $day = $inTheWay->copy()->addDay();
        }

        return null;
    }

    /** Days already taken in a place, from today on: [[first, last], …] */
    public static function taken(string $place, ?int $except = null): array
    {
        return self::holders($place)->when($except, fn ($q) => $q->where('id', '!=', $except))->whereDate('ends_on', '>=', self::today()->toDateString())->orderBy('starts_on')->get(['starts_on', 'ends_on'])
            ->map(fn ($b) => [Carbon::parse($b->starts_on->toDateString()), Carbon::parse($b->ends_on->toDateString())])->all();
    }

    /** How many letter bookings are ahead in the queue. */
    public static function lettersAhead(): int
    {
        return self::holders('letter')->whereNull('newsletter_id')->count();
    }

    /** A word or topic the rules forbid, found in the text: its rule, or null. A fixed list; the AI reads the rest. */
    public static function banned(string $text): ?string
    {
        $t = mb_strtolower($text);
        $lists = [
            'বাজি বা জুয়া' => ['bet', 'bets', 'betting', 'casino', 'gambling', 'gamble', 'satta', 'matka', 'rummy', 'poker', 'lottery', 'jackpot', 'fantasy', 'জুয়া', 'বাজি', 'লটারি', 'সাট্টা', 'ক্যাসিনো'],
            'ঋণ বা ক্রেডিট' => ['loan', 'loans', 'credit card', 'emi', 'ঋণ', 'লোন', 'ক্রেডিট কার্ড'],
            'মদ, তামাক বা নেশা' => ['alcohol', 'liquor', 'whisky', 'whiskey', 'vodka', 'rum', 'beer', 'wine', 'tobacco', 'cigarette', 'cigarettes', 'vape', 'gutkha', 'bidi', 'ganja', 'মদ', 'তামাক', 'সিগারেট', 'বিড়ি', 'গুটখা', 'গাঁজা'],
            'প্রাপ্তবয়স্কদের বিষয়' => ['adult', 'porn', 'sex', 'sexy', 'escort', 'xxx', 'nude', 'পর্ন', 'যৌন'],
            'রাজনৈতিক বা ধর্মীয় প্রচার' => ['vote', 'election', 'candidate', 'ভোট', 'নির্বাচন', 'প্রার্থী'],
            'স্বাস্থ্যের দাবি' => ['cure', 'cures', 'weight loss', 'miracle', 'রোগমুক্তি', 'ওজন কমান', 'অব্যর্থ'],
            'ক্রিপ্টো বা তাড়াতাড়ি বড়লোক' => ['crypto', 'bitcoin', 'forex', 'trading tips', 'get rich', 'earn money', 'double your money', 'ক্রিপ্টো', 'বিটকয়েন', 'টাকা দ্বিগুণ', 'ঘরে বসে আয়'],
            'যাচাই করা যায় না এমন দাবি' => ['guaranteed', 'guarantee', '100%', 'no. 1', 'no.1', 'number one', 'গ্যারান্টি', '১০০%', 'এক নম্বর'],
        ];
        foreach ($lists as $rule => $words) {
            foreach ($words as $w) {
                if (preg_match('/(?<![\p{L}\p{M}\p{N}])'.preg_quote($w, '/').'(?![\p{L}\p{M}\p{N}])/u', $t)) {
                    return $rule;
                }
            }
        }

        return null;
    }

    /** An https address on a named host (no IP address, no port, no sign-in part). */
    public static function cleanUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        $p = parse_url($url);
        $host = strtolower((string) ($p['host'] ?? ''));
        if (strlen($url) > 300 || ($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['port'])
            || ! preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $host) || preg_match('/[\s<>"\'`]/', $url)) {
            return null;
        }

        return $url;
    }

    /**
     * The booking form was sent and is valid: the days are taken (for half an hour) and an order is made, both or
     * neither. One booking at a time gets through the check, so two people can never hold the same days.
     *
     * @param  array{placement: string, days: int, starts_on: ?string, sponsor: string, text: string, url: string, contact_name: string, email: string, phone: ?string}  $d
     * @return array{0: ?SponsorBooking, 1: ?Payment, 2: ?string} the booking and its payment, or why not: 'taken' | 'held' | 'off' | 'refused'
     */
    public static function book(array $d, ?string $imagePath = null, ?string $ip = null): array
    {
        $ipHash = self::ipHash($ip);
        $place = $d['placement'];
        $days = $place === 'letter' ? 0 : (int) $d['days'];
        $paise = self::price($place, $days);
        if (! self::enabled() || $paise === null) {
            return [null, null, 'off'];
        }
        $from = $place === 'letter' ? null : Carbon::parse($d['starts_on']);
        $to = $from?->copy()->addDays($days - 1);
        $lock = Cache::lock('sponsor.book', 20);
        try {
            $lock->block(8);
            self::releaseHolds($d['email'], $ip);   // one unpaid hold at a time per sender: the earlier one lets go
            if (self::held($d['email'])) {
                return [null, null, 'held'];        // and one per address
            }
            if (! self::free($place, $from ?? self::today(), $to ?? self::today())) {
                return [null, null, 'taken'];
            }
            $b = SponsorBooking::create([
                'placement' => $place, 'days' => $days ?: null, 'starts_on' => $from?->toDateString(), 'ends_on' => $to?->toDateString(),
                'sponsor' => $d['sponsor'], 'text' => $d['text'], 'url' => $d['url'], 'image_path' => $imagePath,
                'contact_name' => $d['contact_name'], 'email' => mb_strtolower(trim($d['email'])), 'phone' => $d['phone'] ?: null,
                'status' => 'unpaid', 'hold_until' => now()->addMinutes(self::HOLD_MINUTES), 'ip_hash' => $ipHash,
            ]);
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return [null, null, 'refused'];
        } finally {
            rescue(fn () => $lock->release(), null, false);
        }
        [$p, $error] = Payments::create('sponsor', $place, $b->email, $paise, $b->id, $b->contact_name);
        if (! $p) {
            $b->delete();   // no order was made, so no payment can ever come for it

            return [null, null, 'refused'];
        }
        $b->forceFill(['payment_id' => $p->id])->save();

        return [$b, $p, null];
    }

    /** The sender of a booking form as a keyed hash (never the address itself), kept only while the booking is unpaid. */
    public static function ipHash(?string $ip): ?string
    {
        return filled($ip) ? substr(hash_hmac('sha256', 'sponsor-hold|'.$ip, (string) config('app.key')), 0, 32) : null;
    }

    /**
     * The form was sent again: this sender's own earlier unpaid holds let go (their rows stay, as "expired", for a
     * payment that still comes). Only the sender's own: typing someone's address never releases that person's hold.
     * Without a sender (a call from inside the site), the address's holds. Returns how many.
     */
    public static function releaseHolds(string $email, ?string $ip): int
    {
        $ipHash = self::ipHash($ip);

        return SponsorBooking::where('status', 'unpaid')->when($ipHash, fn ($q) => $q->where('ip_hash', $ipHash), fn ($q) => $q->where('email', mb_strtolower(trim($email))))
            ->update(['status' => 'expired', 'ip_hash' => null, 'updated_at' => now()]);
    }

    /** Is a hold of this address (made by another sender) still waiting for its payment? One at a time per address. */
    public static function held(string $email): bool
    {
        return SponsorBooking::where('status', 'unpaid')->where('hold_until', '>', now())->where('email', mb_strtolower(trim($email)))->exists();
    }

    /** A sponsor's picture: decoded, cut to 16:9, re-encoded (nothing of the upload is kept), at most 300 KB. Returns its path under media/. */
    public static function storeImage(UploadedFile $file): ?string
    {
        $info = $file->isValid() && $file->getSize() <= 6 * 1024 * 1024 ? @getimagesize($file->getRealPath()) : false;
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] < 600 || $info[0] * $info[1] > 40_000_000) {
            return null;
        }
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            default => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file->getRealPath()) : false,
        };
        if (! $src) {
            return null;
        }
        [$w, $h, $max] = self::IMAGE;
        $sw = imagesx($src);
        $sh = imagesy($src);
        $cw = (int) min($sw, round($sh * $w / $h));   // the largest 16:9 piece of the middle
        $ch = (int) min($sh, round($sw * $h / $w));
        $out = imagecreatetruecolor($w, $h);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $src, 0, 0, intdiv($sw - $cw, 2), intdiv($sh - $ch, 2), $w, $h, $cw, $ch);
        $dir = public_path('media/sponsors');
        is_dir($dir) || mkdir($dir, 0755, true);
        CoverImage::guardFolder();
        $name = Str::lower(Str::random(24)).'.jpg';
        foreach ([82, 72, 62, 50, 38] as $quality) {
            imagejpeg($out, $dir.'/'.$name, $quality);
            clearstatcache(true, $dir.'/'.$name);
            if (filesize($dir.'/'.$name) <= $max) {
                return 'sponsors/'.$name;
            }
        }
        @unlink($dir.'/'.$name);

        return null;
    }

    private static function deleteImage(SponsorBooking $b): void
    {
        if ($b->image_path && preg_match('#^sponsors/[a-z0-9]{24}\.jpg$#', $b->image_path)) {
            @unlink(public_path('media/'.$b->image_path));
        }
    }

    /** Called once by Payments::paid(): the booking waits for its reading; the sponsor gets the receipt. */
    public static function paid(Payment $p): void
    {
        $b = SponsorBooking::find($p->ref_id);
        if (! $b || ! in_array($b->status, ['unpaid', 'expired'], true)) {
            return;
        }
        // The money came after the hold was let go (the row is "expired"), or after its time while someone else took the
        // days: "paid_late". It never runs by itself: the owner gives it the next free days, or declines and refunds.
        $taken = $b->placement !== 'letter' && ! self::free($b->placement, $b->starts_on, $b->ends_on, $b->id);
        $late = $b->status === 'expired' || $taken;
        $b->forceFill(['status' => $late ? 'paid_late' : 'paid_waiting', 'payment_id' => $p->id, 'hold_until' => null, 'ip_hash' => null]);
        if ($late) {
            $b->forceFill(['screen' => 'check', 'screen_reason' => $taken ? 'টাকা দেরিতে এসেছে, আর এই দিনগুলো ততক্ষণে অন্য কেউ নিয়েছেন।' : 'টাকা এসেছে জায়গা ধরে রাখার সময় পেরিয়ে যাওয়ার পরে।']);
        } elseif ($rule = self::banned($b->sponsor.' '.$b->text.' '.$b->host())) {
            $b->forceFill(['screen' => 'check', 'screen_reason' => 'নিয়মের তালিকায় পড়তে পারে: '.$rule]);
        }
        $b->save();
        $place = self::PLACES[$b->placement];
        if ($late) {
            Payments::mail($b->email, [
                'bn' => true, 'subject' => 'হাতপাখা: টাকা পেয়েছি, দিন ঠিক করে জানাব', 'title' => 'টাকা পেয়েছি, ধন্যবাদ',
                'lines' => [
                    'জায়গা: '.$place['name'].'। টাকা এসেছে জায়গা ধরে রাখার সময় পেরিয়ে যাওয়ার পরে, তাই আপনার বেছে নেওয়া দিনগুলো আর ধরে রাখা ছিল না।',
                    ...self::booked($b),
                    'আমরা নিজে দেখে পরের ফাঁকা দিনগুলো দেব আর ই-মেলে জানাব। তা না হলে পুরো টাকা ফেরত যাবে।',
                ],
                'receipt' => Payments::receiptRows($p),
            ]);

            return;
        }
        Payments::mail($b->email, [
            'bn' => true, 'subject' => 'হাতপাখা: টাকা পেয়েছি, আপনার জায়গা রাখা হয়েছে', 'title' => 'টাকা পেয়েছি, ধন্যবাদ',
            'lines' => [
                'জায়গা: '.$place['name'].'। '.($b->placement === 'letter' ? 'পরের যে সাপ্তাহিক চিঠিতে এখনও কারও নাম নেই, তাতে আপনার লাইন যাবে।' : 'দিন: '.self::dates($b).'।'),
                ...self::booked($b),
                'আপনার লেখা আমাদের নিয়মের সঙ্গে মিলিয়ে দেখা হচ্ছে। ঠিক থাকলে ঠিক করা দিনে নিজে থেকেই বসবে, আর চালু হলে আপনাকে ই-মেলে জানাব। নিয়মের সঙ্গে না মিললে জায়গাটি দেওয়া হবে না, আর পুরো টাকা ফেরত যাবে।',
            ],
            'receipt' => Payments::receiptRows($p),
        ]);
    }

    /** What the sponsor booked, said back to them: the name and words readers will see, and where the link goes. */
    private static function booked(SponsorBooking $b): array
    {
        return ['পাঠক যা দেখবেন: "'.$b->sponsor.': '.$b->text.'"', 'লিংক: '.$b->url];
    }

    /** Where a running booking can be seen: the newest piece that carries the line, or the home page for the card. Null for a letter line. */
    public static function seenAt(SponsorBooking $b): ?string
    {
        if ($b->placement === 'home') {
            return Url::to('/');
        }
        if ($b->placement !== 'line') {
            return null;
        }
        $post = rescue(fn () => \App\Models\Post::published()->whereDoesntHave('section', fn ($q) => $q->whereIn('slug', [\App\Models\Section::KIDS, 'editorial']))->latest('published_at')->first(), null, false);

        return $post ? $post->url().'#sponsor' : Url::to('/');
    }

    /** Is the sponsor's line shown under this piece now? Never on a children's piece or the editorial, never to a reader who pays for no ads. */
    public static function lineUnder(\App\Models\Post $post): bool
    {
        return $post->isLive() && ! $post->isKids() && $post->section?->slug !== 'editorial' && ! Ads::free() && self::active('line') !== null;
    }

    /** "৩ জানুয়ারি ২০২৭ থেকে ৯ জানুয়ারি ২০২৭" */
    public static function dates(SponsorBooking $b): string
    {
        return $b->starts_on ? Bn::date($b->starts_on).' থেকে '.Bn::date($b->ends_on) : '';
    }

    /**
     * The handed-over job (D474, switch in /desk → নিজে থেকে চলা কাজ): paid bookings not yet read are read. Clearly
     * fine words with no picture are scheduled by themselves; the rest wait for the owner. Returns how many were scheduled.
     */
    public static function screenWaiting(int $max = 10): int
    {
        $done = 0;
        foreach (SponsorBooking::where('status', 'paid_waiting')->whereNull('screen')->oldest('id')->limit($max)->get() as $b) {
            if (self::PLACES[$b->placement]['image'] || $b->image_path) {
                $b->forceFill(['screen' => 'check', 'screen_reason' => 'ছবি আছে: ছবিটি নিজে দেখে নিন।'])->save();

                continue;
            }
            [$verdict, $reason] = SponsorScreen::run($b);
            if ($verdict === null) {
                $b->forceFill(['screen' => 'check', 'screen_reason' => 'এআই পড়তে পারেনি, নিজে দেখে নিন। ('.mb_substr($reason, 0, 120).')'])->save();

                continue;
            }
            $b->forceFill(['screen' => $verdict, 'screen_reason' => $reason])->save();
            if ($verdict === 'ok' && self::approve($b, null)) {
                $done++;
            }
        }

        return $done;
    }

    /**
     * What approving a waiting booking now would do. A sponsor always gets every day that was paid for: the run starts
     * on the later of the booked first day and today, and its last day moves with it ('moved'). 'clash': those days
     * meet another booking of the same place, so it cannot be approved as it is; 'next' is then the first free start
     * (null: none in the booking window). A letter line has no days.
     *
     * @return array{from: ?Carbon, to: ?Carbon, moved: bool, clash: bool, next: ?Carbon}
     */
    public static function plan(SponsorBooking $b): array
    {
        if ($b->placement === 'letter' || ! $b->starts_on) {
            $full = $b->status === 'paid_late' && ! self::free('letter', self::today(), self::today());

            return ['from' => null, 'to' => null, 'moved' => false, 'clash' => $full, 'next' => null];
        }
        $days = max(1, (int) $b->days);
        $booked = Carbon::parse($b->starts_on->toDateString());
        $from = $booked->lt(self::today()) ? self::today() : $booked;
        $to = $from->copy()->addDays($days - 1);
        $clash = ! self::free($b->placement, $from, $to, $b->id);

        return ['from' => $from, 'to' => $to, 'moved' => ! $from->equalTo($booked), 'clash' => $clash, 'next' => $clash ? self::firstFree($b->placement, $days, $b->id, $from) : null];
    }

    /**
     * Why a booking waits for the owner, as a code the desk puts into words, and the detail that goes with it:
     * late (paid after its hold) | picture (a person must look at it) |
     * flagged (the word list or the AI reading: detail says what) | ai_off (nobody read it: the AI or its job is off) |
     * unread (the AI reads it within ten minutes) | clash (read and fine, but its days meet another booking) | null (it does not wait).
     *
     * @return array{0: ?string, 1: string}
     */
    public static function waits(SponsorBooking $b): array
    {
        if ($b->status === 'paid_late') {
            return ['late', (string) $b->screen_reason];
        }
        if ($b->status !== 'paid_waiting') {
            return [null, ''];
        }
        if (self::PLACES[$b->placement]['image'] || $b->image_path) {
            return ['picture', ''];
        }
        if ($b->screen === 'check') {
            return str_starts_with((string) $b->screen_reason, 'এআই পড়তে পারেনি') ? ['ai_off', (string) $b->screen_reason] : ['flagged', (string) $b->screen_reason];
        }
        if ($b->screen === null) {
            return ! Handover::on('sponsors') || rescue(fn () => \App\Ai\Claude::blocked(), null, false) ? ['ai_off', ''] : ['unread', ''];
        }

        // read and found fine, yet still here: only its days stand in the way (the desk shows the clash and the next free days beside any reason above)
        return self::plan($b)['clash'] ? ['clash', ''] : [null, ''];
    }

    /** The booking may run: by the job for a clearly fine one, or by the owner's click. False when its days are no longer free. */
    public static function approve(SponsorBooking $b, ?\App\Models\User $by): bool
    {
        if ($b->status !== 'paid_waiting') {
            return false;
        }
        $plan = self::plan($b);
        if ($plan['clash']) {
            return false;
        }
        // approved after its first day: the run starts today and still lasts every day that was paid for
        $plan['moved'] && $b->forceFill(['starts_on' => $plan['from']->toDateString(), 'ends_on' => $plan['to']->toDateString()]);
        $b->forceFill(['status' => 'scheduled'])->save();
        AuditLog::record('sponsor.approved', null, ['booking' => $b->id, 'by' => $by?->id ?? 'auto'] + ($plan['moved'] ? ['starts_on' => $plan['from']->toDateString()] : []));
        self::forget();
        self::tick();

        return true;
    }

    /**
     * The owner's click for a booking paid late: it gets the next free days of its place (a letter line: the next free
     * letter), is approved with that same click, and its sponsor is told the days. False when nothing is free.
     */
    public static function moveToNextFree(SponsorBooking $b, \App\Models\User $by): bool
    {
        if (! in_array($b->status, ['paid_late', 'paid_waiting'], true)) {
            return false;
        }
        $lock = Cache::lock('sponsor.book', 20);
        try {
            $lock->block(8);
            if ($b->placement === 'letter') {
                if ($b->status === 'paid_late' && ! self::free('letter', self::today(), self::today())) {
                    return false;
                }
            } else {
                $booked = Carbon::parse($b->starts_on->toDateString());
                $from = self::firstFree($b->placement, (int) $b->days, $b->id, $booked->lt(self::today()) ? self::today() : $booked);
                if (! $from) {
                    return false;
                }
                $b->forceFill(['starts_on' => $from->toDateString(), 'ends_on' => $from->copy()->addDays((int) $b->days - 1)->toDateString()]);
            }
            $b->forceFill(['status' => 'scheduled'])->save();
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return false;
        } finally {
            rescue(fn () => $lock->release(), null, false);
        }
        AuditLog::record('sponsor.moved', null, ['booking' => $b->id, 'by' => $by->id, 'starts_on' => $b->starts_on?->toDateString()]);
        Payments::mail($b->email, [
            'bn' => true, 'subject' => 'হাতপাখা: আপনার "সৌজন্যে"-র দিন ঠিক হয়েছে', 'title' => 'আপনার দিন ঠিক হয়েছে',
            'lines' => [self::PLACES[$b->placement]['name'].($b->placement === 'letter' ? ': পরের যে সাপ্তাহিক চিঠিতে এখনও কারও নাম নেই, তাতে আপনার লাইন যাবে।' : ': '.self::dates($b).'।'),
                'চালু হলে আবার ই-মেলে জানাব। এই দিনগুলো না চললে এই ই-মেলের উত্তরে জানান; পুরো টাকা ফেরত দেওয়া হবে।'],
        ]);
        self::forget();
        self::tick();

        return true;
    }

    /**
     * The owner's click, never anything else: the booking is not taken and the whole payment goes back.
     * @return array{0: bool, 1: ?string}
     */
    public static function decline(SponsorBooking $b, \App\Models\User $by): array
    {
        if (! in_array($b->status, ['paid_waiting', 'paid_late', 'scheduled', 'live'], true)) {
            return [false, 'status'];
        }
        $p = $b->payment;
        if (! $p) {
            return [false, 'no payment'];
        }
        [$ok, $error] = Payments::refund($p);   // refunded() closes the booking and mails the sponsor
        if (! $ok) {
            return [false, $error];
        }
        AuditLog::record('sponsor.declined', null, ['booking' => $b->id, 'by' => $by->id]);

        return [true, null];
    }

    /** The payment went back (decline, or a refund in /desk → পেমেন্ট): the booking stops showing at once. */
    public static function refunded(Payment $p): void
    {
        $b = SponsorBooking::find($p->ref_id);
        if ($b && $b->status !== 'ended') {
            $b->forceFill(['status' => 'declined', 'ended_at' => now()])->save();
            self::forget();
        }
    }

    /**
     * Every ten minutes, whatever the switch says (dates are the owner's or the sponsor's promise, not a judgement):
     * a scheduled booking whose first day has come is live and its sponsor is told; one whose last day has passed is
     * ended and its sponsor gets the numbers; unpaid bookings past their hold become "expired" and are removed a month later.
     */
    public static function tick(): int
    {
        $today = self::today()->toDateString();
        $n = 0;
        foreach (SponsorBooking::where('status', 'scheduled')->where('placement', '!=', 'letter')->whereDate('starts_on', '<=', $today)->get() as $b) {
            $b->forceFill(['status' => 'live', 'live_at' => now()])->save();
            self::liveMail($b);
            $n++;
        }
        foreach (SponsorBooking::where('status', 'live')->where('placement', '!=', 'letter')->whereDate('ends_on', '<', $today)->get() as $b) {
            self::end($b);
            $n++;
        }
        // a letter booking ends when its letter has gone to everyone
        foreach (SponsorBooking::where('status', 'live')->where('placement', 'letter')->whereNotNull('newsletter_id')->get() as $b) {
            $letter = Newsletter::find($b->newsletter_id);
            if (! $letter || in_array($letter->status, ['sent', 'cancelled'], true)) {
                $b->forceFill(['views' => (int) ($letter->sent ?? 0)])->save();
                self::end($b);
                $n++;
            }
        }
        // an unpaid hold whose time ran out lets go but stays (a payment may still come for it); after a month it is removed
        SponsorBooking::where('status', 'unpaid')->where('hold_until', '<', now())->update(['status' => 'expired', 'ip_hash' => null, 'updated_at' => now()]);
        foreach (SponsorBooking::where('status', 'expired')->where('updated_at', '<', now()->subDays(self::KEEP_EXPIRED_DAYS))->get() as $b) {
            self::deleteImage($b);
            $b->delete();
        }
        $n && self::forget();

        return $n;
    }

    private static function liveMail(SponsorBooking $b): void
    {
        Payments::mail($b->email, [
            'bn' => true, 'subject' => 'হাতপাখা: আপনার "সৌজন্যে" চালু হয়েছে', 'title' => 'আপনার "সৌজন্যে" এখন পাঠকের সামনে',
            'lines' => [
                self::PLACES[$b->placement]['name'].($b->placement === 'letter'
                    ? ': আপনার লাইন যাচ্ছে পাঠকদের এই সাপ্তাহিক চিঠিতে: "'.(string) (Newsletter::find($b->newsletter_id)?->subject ?? 'এ সপ্তাহের চিঠি').'"।'
                    : ': '.self::dates($b).' পর্যন্ত চলবে।'),
                ...($b->placement === 'line' ? ['লাইনটি প্রতিটি লেখার শেষে দেখা যায়; নিচের বোতামে সবচেয়ে নতুন লেখাটি খুলবে।'] : []),
                'শেষ হলে কতবার দেখা আর কতবার চাপা হয়েছে, ই-মেলে জানাব।'],
            'button' => $b->placement === 'letter' ? null : 'হাতপাখায় দেখুন', 'url' => self::seenAt($b),
        ]);
    }

    private static function end(SponsorBooking $b): void
    {
        $b->forceFill(['status' => 'ended', 'ended_at' => now()])->save();
        Payments::mail($b->email, [
            'bn' => true, 'subject' => 'হাতপাখা: আপনার "সৌজন্যে" শেষ হয়েছে', 'title' => 'আপনার "সৌজন্যে" শেষ হল, ধন্যবাদ',
            'lines' => [
                self::PLACES[$b->placement]['name'].($b->starts_on ? ' ('.self::dates($b).')' : '').'।',
                $b->placement === 'letter' ? 'চিঠিটি গেছে '.Bn::num($b->views).'টি ঠিকানায়; লিংকে চাপা হয়েছে '.Bn::num($b->clicks).' বার।' : 'পাঠকের পর্দায় দেখা গেছে '.Bn::num($b->views).' বার; লিংকে চাপা হয়েছে '.Bn::num($b->clicks).' বার।',
                'এগুলো আমাদের নিজেদের গোনা মোট সংখ্যা; কোন পাঠক দেখেছেন, তা রাখা হয় না।',
            ],
            'button' => 'আবার জায়গা নিন', 'url' => Url::to('/advertise').'#book',
        ]);
    }

    /**
     * A weekly readers' letter is queued: the oldest approved letter booking rides in it (one sponsor a letter).
     */
    public static function letterQueued(Newsletter $n): void
    {
        if ($n->source !== 'ai_weekly' || SponsorBooking::where('newsletter_id', $n->id)->exists()) {
            return;
        }
        $b = SponsorBooking::where('placement', 'letter')->where('status', 'scheduled')->whereNull('newsletter_id')->oldest('id')->first();
        if ($b) {
            $b->forceFill(['newsletter_id' => $n->id, 'status' => 'live', 'live_at' => now()])->save();
            self::liveMail($b);
        }
    }

    /** The sponsor line of a letter, if it carries one. */
    public static function forLetter(?int $newsletterId): ?SponsorBooking
    {
        return $newsletterId ? rescue(fn () => SponsorBooking::where('newsletter_id', $newsletterId)->whereIn('status', ['live', 'ended'])->first(), null, false) : null;
    }

    /**
     * The booking showing in a place today (India's day), or null. The id is kept five minutes (never the model, D18);
     * approve, decline and the ten-minute tick forget it. The page that carries it also says until when (data-until),
     * and hides it past that moment, because a guest's page can be a shared copy made earlier (GuestPageCache).
     */
    public static function active(string $place): ?SponsorBooking
    {
        if ($place === 'letter') {
            return null;
        }
        $today = self::today()->toDateString();
        $id = rescue(fn () => Cache::remember('sponsor.active.'.$place.'.'.$today, 300, fn () => (int) SponsorBooking::where('placement', $place)->whereIn('status', ['scheduled', 'live'])
            ->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)->oldest('id')->value('id')), 0, false);
        $b = $id ? rescue(fn () => SponsorBooking::find($id), null, false) : null;

        return $b && in_array($b->status, ['scheduled', 'live'], true) && $b->starts_on->toDateString() <= $today && $b->ends_on->toDateString() >= $today ? $b : null;
    }

    /** The moment (ISO, India's midnight after the last day) past which a page must hide the booking. */
    public static function until(SponsorBooking $b): string
    {
        return Carbon::parse($b->ends_on->toDateString(), 'Asia/Kolkata')->addDay()->toIso8601String();
    }

    public static function forget(): void
    {
        $today = self::today()->toDateString();
        foreach (['line', 'home'] as $place) {
            Cache::forget('sponsor.active.'.$place.'.'.$today);
        }
    }

    /**
     * One more view or click of a running booking: once a day per visitor for each. Totals only: the visitor is a keyed
     * hash that lives a day as a cache key and is never written beside the booking or anywhere else.
     */
    public static function count(int $id, string $what, ?string $visitor = null): void
    {
        if (! in_array($what, ['views', 'clicks'], true)) {
            return;
        }
        if ($visitor !== null && ! rescue(fn () => Cache::add('sponsor.seen.'.$what.'.'.$id.'.'.self::today()->toDateString().'.'.$visitor, 1, now()->addDay()), false, false)) {
            return;
        }
        SponsorBooking::where('id', $id)->whereIn('status', ['scheduled', 'live'])->increment($what);
    }

    /** A visitor of today as a keyed hash (address and browser), for counting once a day. Not stored with anything. */
    public static function visitor(\Illuminate\Http\Request $request): string
    {
        return substr(hash_hmac('sha256', 'sponsor-visitor|'.self::today()->toDateString().'|'.$request->ip().'|'.mb_substr((string) $request->userAgent(), 0, 200), (string) config('app.key')), 0, 24);
    }
}
