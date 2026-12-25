<?php

namespace App\Http\Controllers;

use App\Models\Author;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\Serial;
use App\Models\User;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\MyYear;
use App\Support\SerialMail;
use App\Support\Thanks;
use App\Support\Turnstile;
use App\Support\Url;
use App\Support\WallOfHonour;
use App\Support\WriterJourney;
use App\Support\WriterPromise;
use Illuminate\Http\Request;

/**
 * Part D of the redesign: the pages and buttons that make a writer or a reader feel at home and come back:
 * the promise to writers, the wall of honour, "আমার বছর", "আমার সপ্তাহ", the one-tap thanks, the guest's follow of
 * a serial by e-mail (behind the owner's switch) and the one-click stop of the notes.
 */
class ComeBackController extends Controller
{
    /** A reader thanks the writer: one of four fixed thanks. A POST with the form token; signed in or not. */
    public function thanks(Request $request, Post $post)
    {
        $post->loadMissing('authors', 'section');
        abort_unless(Thanks::open($post), 404);
        $back = $post->url().'#thanks';
        $kind = $request->string('kind')->toString() ?: null;
        if ($user = $request->user()) {
            abort_if(Thanks::isWriter($user, $post), 403);   // nobody thanks themselves
            $d = Thanks::give($user, $post, $kind);

            return $request->expectsJson() ? response()->json($d) : redirect($back)->with('thanked', $d['on']);
        }
        $id = (string) $request->cookie('hp_dev');
        if (! preg_match('/^[a-f0-9]{32}$/', $id)) {
            $id = bin2hex(random_bytes(16));
        }
        $cookie = cookie('hp_dev', $id, 60 * 24 * 365 * 2, '/', null, null, true, false, 'Lax');
        $d = Thanks::guestGive($post, $id, (string) $request->ip(), $kind);
        if ($d === null) {
            return ($request->expectsJson() ? response()->json(['ok' => false, 'message' => 'আজ এই নেটওয়ার্ক থেকে অনেকে ধন্যবাদ জানিয়েছেন। কাল আবার চেষ্টা করুন।'], 429) : redirect($back))->withCookie($cookie);
        }

        return ($request->expectsJson() ? response()->json($d + ['guest' => true]) : redirect($back)->with('thanked', $d['on']))->withCookie($cookie);
    }

    /** "লেখকদের কাছে আমাদের কথা": public, indexable. */
    public function promise()
    {
        $points = WriterPromise::points();
        $seo = new Seo(
            title: 'লেখকদের কাছে হাতপাখার কথা: উত্তর, স্বত্ব, খরচ',
            description: 'হাতপাখায় লেখা পাঠালে কত দিনে উত্তর পাবেন, লেখার স্বত্ব কার থাকে, কোনো খরচ আছে কি না, লেখা না নিলে কী হয়: লেখকদের কাছে আমাদের সাতটি কথা।',
            canonical: WriterPromise::url(),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['লেখা পাঠান', Url::to('/submissions')], ['লেখকদের কাছে আমাদের কথা', WriterPromise::url()]]),
                JsonLd::faq(array_map(fn ($p) => [$p[0], $p[1]], $points))],
        );

        return view('promise', ['seo' => $seo, 'points' => $points, 'replyLine' => WriterJourney::replyLine()]);
    }

    /** The writers' wall of honour: public, indexable while it has names. */
    public function wall()
    {
        $groups = WallOfHonour::groups();
        $ids = collect($groups)->flatMap(fn ($g) => array_column($g['writers'], 'id'))->unique();
        $authors = Author::whereKey($ids)->get(['id', 'slug', 'display_name', 'display_name_bn', 'avatar_path'])->keyBy('id');
        $seo = new Seo(
            title: 'হাতপাখার লেখকদের সম্মান-ফলক',
            description: 'হাতপাখায় যাঁরা বছরের পর বছর লিখছেন, যাঁদের দশ, পঁচিশ, পঞ্চাশ বা শতাধিক লেখা প্রকাশিত, আর যাঁদের প্রথম লেখা সদ্য বেরিয়েছে: নাম ধরে, অ থেকে হ।',
            canonical: WallOfHonour::url(),
            noindex: $groups === [],
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['লেখকেরা', Url::to('/lekhok')], ['সম্মান-ফলক', WallOfHonour::url()]])],
        );

        return view('wall', ['seo' => $seo, 'groups' => $groups, 'authors' => $authors]);
    }

    /** "আমার বছর": only for the person, never indexed. */
    public function year(Request $request)
    {
        $user = $request->user();
        $years = MyYear::years($user);
        $year = in_array((int) $request->query('y'), $years, true) ? (int) $request->query('y') : $years[0];

        return view('account.year', AccountController::shell($request, 'reading', 'আমার বছর') + ['y' => MyYear::year($user, $year), 'years' => $years]);
    }

    /** "আমার সপ্তাহ" as a picture card (D184 said a card can follow). */
    public function week(Request $request)
    {
        return view('account.week', AccountController::shell($request, 'reading', 'আমার সপ্তাহ') + ['w' => MyYear::week($request->user())]);
    }

    /** One click from a note's footer: no more letters for this account (signed link; mail apps may POST it). */
    public function stop(User $user)
    {
        $user->forceFill(['mail_opt_out' => true])->save();
        AuditLog::record('comeback.letters_stopped', $user);

        return response()->view('newsletter-message', ['seo' => new Seo(title: 'চিঠি বন্ধ হয়েছে', noindex: true), 'title' => 'চিঠি বন্ধ হয়েছে',
            'text' => 'হাতপাখা থেকে এই ধরনের চিঠি আর পাঠানো হবে না। আপনার নিজের লেখার খবর (মনোনয়ন, বদলের অনুরোধ) আগের মতোই আসবে। আবার চালু করতে চাইলে অ্যাকাউন্টের সেটিংসে যান।']);
    }

    /** A guest asks for a serial's new episodes by e-mail. Only while the owner's switch is on. */
    public function serialAsk(Request $request, Serial $serial)
    {
        abort_unless(SerialMail::on() && $serial->isPublic(), 404);
        $back = back()->withFragment('serial-mail');
        $v = \Illuminate\Support\Facades\Validator::make($request->all(), ['email' => ['required', 'email:rfc', 'max:190']],
            ['email.required' => 'ই-মেল ঠিকানা দিন।', 'email.email' => 'ই-মেল ঠিকানাটি ঠিক নেই।']);
        if ($v->fails()) {
            return $back->withErrors($v, 'serialMail')->withInput();
        }
        $done = $back->with('serial_mail', 'প্রায় হয়ে গেছে। আপনার ই-মেলে একটি লিংক গেছে; সেটিতে টিপলেই নতুন পর্বের খবর আসা শুরু হবে।');
        if (filled($request->input('website'))) {
            return $done;   // the spam trap: same answer, nothing done
        }
        if (! Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), 'newsletter')) {
            return $back->withErrors(['email' => 'যাচাই হয়নি, আবার চেষ্টা করুন।'], 'serialMail')->withInput();
        }
        SerialMail::ask($serial, (string) $v->validated()['email']);

        return $done;
    }

    public function serialConfirm(int $follow)
    {
        $serial = SerialMail::confirm($follow);
        abort_unless($serial, 404);

        return response()->view('newsletter-message', ['seo' => new Seo(title: 'ঠিকানা নিশ্চিত হয়েছে', noindex: true), 'title' => 'ঠিকানা নিশ্চিত হয়েছে',
            'text' => '“'.$serial->title.'”-এর নতুন পর্ব বেরোলে এই ঠিকানায় খবর যাবে। প্রতিটি চিঠিতে বন্ধ করার লিংক থাকবে।']);
    }

    public function serialStop(int $follow)
    {
        SerialMail::stop($follow);

        return response()->view('newsletter-message', ['seo' => new Seo(title: 'খবর বন্ধ হয়েছে', noindex: true), 'title' => 'খবর বন্ধ হয়েছে',
            'text' => 'এই ধারাবাহিকের নতুন পর্বের খবর আর এই ঠিকানায় যাবে না।']);
    }
}
