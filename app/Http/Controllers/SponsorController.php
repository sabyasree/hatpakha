<?php

namespace App\Http\Controllers;

use App\Models\SponsorBooking;
use App\Support\Payments;
use App\Support\Sponsors;
use App\Support\Turnstile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * D474: the self-serve sponsor booking on /advertise/. The form is checked here, the days are held and an order is
 * made with the server's price; the counter takes totals only.
 */
class SponsorController extends Controller
{
    /** POST /sponsor/book/: the booking form (with the picture for a home card). Answers with what Checkout needs. */
    public function book(Request $request)
    {
        abort_unless(Sponsors::enabled(), 404);
        $json = fn (array $d, int $status = 200) => response()->json($d, $status)->withHeaders(['Cache-Control' => 'private, no-store']);
        if (filled($request->input('website'))) {
            return $json(['ok' => false, 'message' => 'আবার চেষ্টা করুন।'], 422);
        }
        $place = is_string($request->input('placement')) && isset(Sponsors::PLACES[$request->input('placement')]) ? $request->input('placement') : null;
        if (! $place) {
            return $json(['ok' => false, 'message' => 'কোন জায়গা চান, বেছে নিন।', 'field' => 'placement'], 422);
        }
        $spec = Sponsors::PLACES[$place];
        $first = Sponsors::today()->addDay();
        $rules = [
            'sponsor' => ['required', 'string', 'max:'.Sponsors::SPONSOR_MAX], 'text' => ['required', 'string', 'max:'.$spec['max']], 'url' => ['required', 'string', 'max:300'],
            'contact_name' => ['required', 'string', 'max:80'], 'email' => ['required', 'string', 'email:rfc', 'max:190'], 'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 -]{7,17}$/'],
            'rules' => ['accepted'],
        ];
        if ($place !== 'letter') {
            $rules['days'] = ['required', 'integer', 'in:'.implode(',', array_keys($spec['prices']))];
            $rules['starts_on'] = ['required', 'date_format:Y-m-d', 'after_or_equal:'.$first->toDateString(), 'before_or_equal:'.Sponsors::today()->addDays(Sponsors::AHEAD_DAYS)->toDateString()];
        }
        if ($spec['image']) {
            $rules['image'] = ['required', 'file', 'max:6144'];
        }
        $v = Validator::make($request->all(), $rules, [
            'sponsor.*' => 'আপনার বা প্রতিষ্ঠানের নাম লিখুন ('.\App\Support\Bn::num(Sponsors::SPONSOR_MAX).' অক্ষরের মধ্যে)।', 'text.*' => 'লেখাটি '.\App\Support\Bn::num($spec['max']).' অক্ষরের মধ্যে লিখুন।',
            'url.*' => 'লিংকটি লিখুন।', 'contact_name.*' => 'আপনার নাম লিখুন।', 'email.*' => 'ই-মেল ঠিকানাটি ঠিক করে লিখুন।', 'phone.*' => 'ফোন নম্বরটি ঠিক করে লিখুন।',
            'rules.*' => 'নিয়মগুলো মেনে চলবেন, সেই ঘরে টিক দিন।', 'days.*' => 'কত দিন চান, বেছে নিন।', 'starts_on.*' => 'শুরুর দিনটি আগামীকাল থেকে তিন মাসের মধ্যে দিন।', 'image.*' => 'একটি ছবি দিন (JPG, PNG বা WebP, ৬ MB-এর মধ্যে)।',
        ]);
        if ($v->fails()) {
            return $json(['ok' => false, 'message' => $v->errors()->first(), 'field' => $v->errors()->keys()[0]], 422);
        }
        $d = $v->validated();
        $text = fn (string $s) => trim((string) preg_replace('/\s+/u', ' ', strip_tags($s)));
        $d['sponsor'] = $text($d['sponsor']);
        $d['text'] = $text($d['text']);
        $d['contact_name'] = $text($d['contact_name']);
        $d['url'] = Sponsors::cleanUrl($d['url']);
        if ($d['sponsor'] === '' || $d['text'] === '' || $d['url'] === null) {
            return $json(['ok' => false, 'message' => $d['url'] === null ? 'লিংকটি https:// দিয়ে শুরু হওয়া পুরো ঠিকানা হতে হবে।' : 'নাম আর লেখাটি দিন।', 'field' => $d['url'] === null ? 'url' : 'text'], 422);
        }
        if (! Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), 'newsletter')) {
            return $json(['ok' => false, 'message' => 'যাচাই হয়নি, আবার চেষ্টা করুন।'], 422);
        }
        $days = $place === 'letter' ? 0 : (int) $d['days'];
        $from = $place === 'letter' ? null : Carbon::parse($d['starts_on']);
        Sponsors::releaseHolds($d['email'], $request->ip());   // the form sent again: this sender's earlier unpaid hold lets go first
        if (! Sponsors::free($place, $from ?? Sponsors::today(), $from?->copy()->addDays($days - 1) ?? Sponsors::today())) {
            return $json(['ok' => false, 'field' => 'starts_on', 'message' => $place === 'letter' ? 'সামনের চিঠিগুলোর জায়গা এখন ভরা। কয়েক দিন পরে আবার দেখুন।' : 'এই দিনগুলোর মধ্যে জায়গাটি আগেই নেওয়া। অন্য দিন বেছে নিন।'], 409);
        }
        $image = null;
        if ($spec['image']) {
            $image = Sponsors::storeImage($request->file('image'));
            if (! $image) {
                return $json(['ok' => false, 'field' => 'image', 'message' => 'ছবিটি নেওয়া গেল না। অন্তত ৬০০ পিক্সেল চওড়া একটি JPG, PNG বা WebP ছবি দিন।'], 422);
            }
        }
        [$b, $p, $error] = Sponsors::book(['placement' => $place, 'days' => $days, 'starts_on' => $from?->toDateString()] + $d, $image, $request->ip());
        if (! $b) {
            $image && @unlink(public_path('media/'.$image));

            if ($error === 'held') {
                return $json(['ok' => false, 'field' => 'email', 'message' => 'এই ই-মেল ঠিকানায় একটি বুকিং টাকার অপেক্ষায় আছে। সেটি শেষ করুন, বা পনেরো মিনিট পরে আবার চেষ্টা করুন।'], 409);
            }

            return $error === 'taken'
                ? $json(['ok' => false, 'field' => 'starts_on', 'message' => 'এই দিনগুলোর মধ্যে জায়গাটি এইমাত্র অন্য কেউ নিয়েছেন। অন্য দিন বেছে নিন।'], 409)
                : $json(['ok' => false, 'message' => 'এই মুহূর্তে টাকা নেওয়ার ব্যবস্থাটা চালু করা গেল না। একটু পরে আবার চেষ্টা করুন।'], 503);
        }

        // Checkout closes by itself a minute before the hold on the days ends
        return $json(['ok' => true, 'checkout' => Payments::checkout($p, 'সৌজন্যে: '.$spec['name']) + ['timeout' => Sponsors::HOLD_MINUTES * 60 - 60]]);
    }

    /**
     * POST /sponsor/count (no session): a running booking was seen. Totals only, once a day per visitor. A click is
     * never counted here: only the signed link (go) counts one.
     */
    public function count(Request $request)
    {
        $origin = $request->headers->get('Origin');
        if (($origin === null || parse_url($origin, PHP_URL_HOST) === $request->getHost()) && ctype_digit((string) $request->input('b')) && $request->input('a', 'view') === 'view') {
            Sponsors::count((int) $request->input('b'), 'views', Sponsors::visitor($request));
        }

        return response()->noContent();
    }

    /** The sponsor's link, on the site and in a weekly letter: counted, then on to the sponsor's own address (from the booking, never from the URL). */
    public function go(Request $request, SponsorBooking $booking, string $sig)
    {
        $running = $booking->status === 'live' || ($booking->status === 'scheduled' && $booking->starts_on && $booking->starts_on->toDateString() <= Sponsors::today()->toDateString());
        abort_unless(hash_equals(self::sig($booking), $sig) && ($running || $booking->status === 'ended'), 404);
        $running && Sponsors::count($booking->id, 'clicks', Sponsors::visitor($request));   // once a day per visitor

        return redirect()->away($booking->url, 302, ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex, nofollow']);
    }

    public static function sig(SponsorBooking $b): string
    {
        return substr(hash_hmac('sha256', 'sponsor-go|'.$b->id, (string) config('app.key')), 0, 16);
    }

    public static function goUrl(SponsorBooking $b): string
    {
        return \App\Support\Url::to('/sponsor/go/'.$b->id.'/'.self::sig($b));
    }
}
