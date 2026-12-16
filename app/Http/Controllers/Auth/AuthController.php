<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Seo\Seo;
use App\Support\Url;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Reader/writer accounts on the public site (Phase 3a). Bengali UI, docs/SECURITY.md §2:
 * throttled, no account enumeration, session regenerated, legacy WordPress passwords accepted once.
 */
class AuthController extends Controller
{
    public static function seo(string $title): Seo
    {
        return new Seo(title: __($title), noindex: true, lang: app()->getLocale());   // D169: বাংলা or English
    }

    public function showLogin(Request $request)
    {
        self::rememberNext($request);

        return view('auth.login', ['seo' => self::seo('সাইন ইন')]);
    }

    /**
     * "Log in to comment" (and D436: "sign in to read on") brings the reader back to the page they came from: ?next=
     * is kept in the session for after the sign-in. On-site paths only (no open redirect).
     */
    private static function rememberNext(Request $request): void
    {
        $next = (string) $request->query('next', '');
        if (str_starts_with($next, '/') && ! str_starts_with($next, '//') && ! preg_match('/[\s\\\\]/', $next)) {
            [$path, $hash] = array_pad(explode('#', $next, 2), 2, null);
            $request->session()->put('url.intended', Url::to(rtrim($path, '/')).($hash ? '#'.$hash : ''));
        }
    }

    /**
     * D436: a new reader who came from a page (an episode's sign-in box) and must first confirm their e-mail: the page
     * is kept for a day beside the account, so the link in the e-mail brings them back to it even on another device.
     */
    public static function nextAfterVerify(int $userId, ?string $set = null): ?string
    {
        $key = 'verify.next.'.$userId;
        if ($set !== null) {
            \Illuminate\Support\Facades\Cache::put($key, $set, now()->addDay());

            return $set;
        }
        $url = \Illuminate\Support\Facades\Cache::pull($key);

        // only an address on this site, and never the desk
        return is_string($url) && str_starts_with($url, Url::to('/')) && ! str_contains($url, '/desk') ? $url : null;
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190'], 'password' => ['required', 'string', 'max:200']]);
        self::checkHuman($request, 'email', 'login');

        $credentials = ['email' => strtolower($data['email']), 'password' => $data['password']];
        if (! Auth::validate($credentials)) {
            AuditLog::record('user.login_failed', null, ['email_hash' => hash('sha256', $credentials['email'])]);
            throw ValidationException::withMessages(['email' => __('ই-মেল বা পাসওয়ার্ড মিলছে না।')]);
        }
        $user = User::where('email', $credentials['email'])->firstOrFail();
        // D59: with 2FA on, the password alone is not enough; the code is asked on the next page.
        if (filled($user->app_authentication_secret)) {
            $request->session()->put('2fa', ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => now()->timestamp]);

            return redirect(Url::to('/login/2fa'));
        }

        return $this->finishLogin($request, $user, $request->boolean('remember'));
    }

    public function showTwoFactor(Request $request)
    {
        if (! $request->session()->has('2fa')) {
            return redirect(Url::to('/login'));
        }

        return view('auth.two-factor', ['seo' => self::seo('টু-স্টেপ ভেরিফিকেশন')]);
    }

    public function twoFactor(Request $request)
    {
        $pending = (array) $request->session()->get('2fa');
        $user = User::find($pending['id'] ?? 0);
        if (! $user || now()->timestamp - (int) ($pending['at'] ?? 0) > 600) {
            $request->session()->forget('2fa');

            return redirect(Url::to('/login'))->withErrors(['email' => __('সময় পেরিয়ে গেছে। আবার সাইন ইন করুন।')]);
        }
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $code = preg_replace('/\s+/', '', $data['code']);
        $mfa = \Filament\Auth\MultiFactor\App\AppAuthentication::make();
        $ok = preg_match('/^\d{6}$/', $code)
            ? $mfa->verifyCode($code, $user->app_authentication_secret, shouldPreventCodeReuse: true)
            : $this->useRecoveryCode($user, $code);
        if (! $ok) {
            AuditLog::record('user.2fa_failed', $user);
            throw ValidationException::withMessages(['code' => __('কোড মিলছে না। অ্যাপে এখন যে কোড দেখাচ্ছে, সেটা দিন।')]);
        }
        $request->session()->forget('2fa');

        return $this->finishLogin($request, $user, (bool) ($pending['remember'] ?? false), (string) ($pending['via'] ?? 'password'));
    }

    private function useRecoveryCode(User $user, string $code): bool
    {
        $codes = (array) $user->app_authentication_recovery_codes;
        foreach ($codes as $i => $hash) {
            if (is_string($hash) && password_verify($code, $hash)) {
                unset($codes[$i]);
                $user->forceFill(['app_authentication_recovery_codes' => array_values($codes)])->save();
                AuditLog::record('user.2fa_recovery_used', $user);

                return true;
            }
        }

        return false;
    }

    /** D235: off to Google, with a one-time state and nonce kept in this visitor's session. */
    public function google(Request $request)
    {
        abort_unless(\App\Auth\GoogleSignIn::ready(), 404);
        self::rememberNext($request);   // D436: from an episode's sign-in box, back to the episode
        $request->session()->put('google', ['state' => $state = Str::random(40), 'nonce' => $nonce = Str::random(40), 'at' => now()->timestamp]);

        return redirect()->away(\App\Auth\GoogleSignIn::url($state, $nonce));
    }

    /**
     * D235: back from Google. A known Google account, or the account with that e-mail, is signed in; otherwise an
     * account is made, already verified (Google vouches for the address). Never for the desk: an editor's account
     * needs its password and second step, and an account with 2FA is still asked for its code.
     */
    public function googleCallback(Request $request)
    {
        abort_unless(\App\Auth\GoogleSignIn::ready(), 404);
        $sent = (array) $request->session()->pull('google');
        $fail = fn (string $why) => redirect(Url::to('/login'))->withErrors(['email' => __($why)]);
        if (blank($sent['state'] ?? null) || ! hash_equals((string) $sent['state'], (string) $request->query('state')) || now()->timestamp - (int) ($sent['at'] ?? 0) > 900 || blank($request->query('code'))) {
            return $fail('Google দিয়ে ঢোকা গেল না। আবার চেষ্টা করুন।');
        }
        $who = \App\Auth\GoogleSignIn::person((string) $request->query('code'), (string) $sent['nonce']);
        if (! $who) {
            AuditLog::record('user.google_failed');

            return $fail('Google দিয়ে ঢোকা গেল না। আবার চেষ্টা করুন, বা ই-মেল আর পাসওয়ার্ড দিয়ে সাইন ইন করুন।');
        }
        $user = User::where('google_id', $who['sub'])->first() ?? User::where('email', $who['email'])->first();
        if ($user && $user->hasRole(Role::Editor)) {
            AuditLog::record('user.google_refused_desk', $user);

            return $fail('এই অ্যাকাউন্টে ই-মেল আর পাসওয়ার্ড দিয়ে সাইন ইন করুন।');
        }
        if (! $user) {
            // D399: a new person ticks the same box as the sign-up form before the account is made.
            $request->session()->put('google_new', ['name' => $who['name'], 'email' => $who['email'], 'sub' => $who['sub'], 'at' => now()->timestamp]);

            return redirect(Url::to('/login/google/agree'));
        } elseif ($user->google_id !== $who['sub']) {
            // An account nobody had proved the address of may have been opened by a stranger who knows its password:
            // that password stops working the moment the real owner of the address arrives.
            $proved = $user->hasVerifiedEmail();
            $user->forceFill(['google_id' => $who['sub']] + ($proved ? [] : ['password' => Str::random(48), 'email_verified_at' => now()]))->save();
            AuditLog::record('user.google_linked', $user, ['password_reset' => ! $proved]);
            if (! $proved) {
                event(new \Illuminate\Auth\Events\Verified($user));
            }
        }
        if (filled($user->app_authentication_secret)) {
            $request->session()->put('2fa', ['id' => $user->id, 'remember' => true, 'at' => now()->timestamp, 'via' => 'google']);

            return redirect(Url::to('/login/2fa'));
        }

        return $this->finishLogin($request, $user, true, 'google');
    }

    /** D399: "one last step" for a new Google account: the tick box, then the account. */
    public function showGoogleAgree(Request $request)
    {
        $new = $request->session()->get('google_new');
        if (! self::freshGoogle($new)) {
            return redirect(Url::to('/login'))->withErrors(['email' => __('সময় পেরিয়ে গেছে। আবার Google দিয়ে চেষ্টা করুন।')]);
        }

        return view('auth.google-agree', ['seo' => self::seo(__('একটি শেষ ধাপ')), 'who' => $new]);
    }

    public function googleAgree(Request $request)
    {
        $new = $request->session()->get('google_new');
        if (! self::freshGoogle($new)) {
            return redirect(Url::to('/login'))->withErrors(['email' => __('সময় পেরিয়ে গেছে। আবার Google দিয়ে চেষ্টা করুন।')]);
        }
        $request->validate(['terms' => ['accepted']], ['terms.accepted' => __('শর্তাবলি মেনে নিতে হবে।')]);
        $request->session()->forget('google_new');
        if (User::where('google_id', $new['sub'])->orWhere('email', $new['email'])->exists()) {
            return redirect(Url::to('/login/google'));   // opened in another tab meanwhile: the usual way in, with its safety checks
        }
        $user = new User();
        $user->forceFill(['name' => $new['name'], 'email' => $new['email'], 'password' => Str::random(48), 'role' => Role::Reader, 'google_id' => $new['sub'],
            'email_verified_at' => now(), 'terms_accepted_at' => now()])->save();
        AuditLog::record('user.registered', $user, ['via' => 'google']);
        \App\Support\Invites::claim($user, $request);
        \App\Support\BotCheck::check($user);
        event(new \Illuminate\Auth\Events\Verified($user));

        return $this->finishLogin($request, $user, true, 'google');
    }

    /** Google's answer is kept 30 minutes for the tick box, no longer. */
    private static function freshGoogle(mixed $new): bool
    {
        return is_array($new) && filled($new['sub'] ?? null) && filled($new['email'] ?? null) && now()->timestamp - (int) ($new['at'] ?? 0) <= 1800;
    }

    private function finishLogin(Request $request, User $user, bool $remember, string $via = 'password')
    {
        // D121: an account the owner confirmed as a bot can't sign in.
        if ($user->bot_review === 'bot') {
            AuditLog::record('user.login_refused_bot', null, ['user' => $user->id]);
            throw ValidationException::withMessages(['email' => __('এই অ্যাকাউন্টে এখন সাইন ইন করা যাচ্ছে না। ভুল মনে হলে যোগাযোগ পাতায় জানান।')]);
        }
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('signed_in_via', $via);   // D272: Google proved who this is; no old password asked
        $user->forceFill(['last_login_at' => now(), 'last_login_via' => $via])->saveQuietly();   // D244: which way, for the desk's count

        return redirect()->intended(Url::to('/account'));
    }

    /** Turnstile on the public auth forms (D59), when it is switched on. */
    public static function checkHuman(Request $request, string $field, string $action): void
    {
        if (! \App\Support\Turnstile::passes($request->input('cf-turnstile-response'), $request->ip(), $action)) {
            throw ValidationException::withMessages([$field => __('আপনি মানুষ কি না, তা বোঝা যায়নি। আবার চেষ্টা করুন।')]);
        }
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(url('/').'/');
    }

    public function showRegister(Request $request)
    {
        self::rememberNext($request);   // D436: a new reader goes back to the episode they were reading
        // Encrypted timestamp: a form posted back in under 3 seconds is a bot.
        return view('auth.register', ['seo' => self::seo('সাইন আপ'), 'started' => Crypt::encryptString((string) now()->timestamp)]);
    }

    public function register(Request $request)
    {
        // Honeypot: real people never see or fill the "website" field.
        if (filled($request->input('website')) || ! $this->humanSpeed((string) $request->input('started'))) {
            throw ValidationException::withMessages(['email' => __('কিছু একটা ঠিক হয়নি। পাতাটি আবার খুলে চেষ্টা করুন।')]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'password' => ['required', \App\Support\PasswordPolicy::rule()],   // C9: one box (with "দেখান"), no second box
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => __('শর্তাবলি মেনে নিতে হবে।'),
            'password.min' => __('পাসওয়ার্ড অন্তত ৮ অক্ষরের হতে হবে।'),
            'password.uncompromised' => __('এই পাসওয়ার্ড আগে কোনো সাইট থেকে ফাঁস হয়েছে। অন্য একটি পাসওয়ার্ড দিন।'),
        ]);
        self::checkHuman($request, 'email', 'register');
        $email = strtolower($data['email']);
        $realMail = \App\Http\Controllers\AccountController::verificationRequired();
        $check = redirect(Url::to('/register/check-email'))->with('register_email', $email)->with('ga_event', 'sign_up');

        // D59: never say whether an address already has an account. Its owner gets a note instead.
        if ($existing = User::where('email', $email)->first()) {
            if ($realMail) {
                $existing->notify(new \App\Notifications\AccountExistsNotice());

                return $check;
            }
            throw ValidationException::withMessages(['email' => __('এই ই-মেলে আগেই অ্যাকাউন্ট আছে। সাইন ইন করুন।')]);   // test servers only (no real mail)
        }

        $user = new User();
        $user->forceFill([
            'name' => strip_tags($data['name']),
            'email' => $email,
            'password' => $data['password'],
            'role' => Role::Reader,
            'mail_opt_out' => ! $request->boolean('newsletter', true),
            'terms_accepted_at' => now(),   // D399
        ])->save();
        AuditLog::record('user.registered', $user);
        \App\Support\Invites::claim($user, $request);   // D184: who invited them, if they came by a friend's link
        \App\Support\BotCheck::check($user);   // D121: a likely bot is flagged for the owner to review (never blocked here)
        event(new Registered($user)); // sends the verification email when real mail is configured
        \App\Http\Controllers\Auth\VerifyEmailController::claimSend($user->id);   // so the "check your e-mail" page doesn't send a second one

        if ($realMail) {
            if (is_string($intended = $request->session()->get('url.intended'))) {
                self::nextAfterVerify($user->id, $intended);   // D436: the link in the e-mail leads back to the page they came from
            }

            return $check;   // signed in only by the link in the e-mail
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(Url::to('/account'))->with('ga_event', 'sign_up');   // Analytics: a new account; D436: back to the page they came from
    }

    public function checkEmail(Request $request)
    {
        return view('auth.check-email', ['seo' => self::seo('ইনবক্স দেখুন'), 'email' => (string) $request->session()->get('register_email', '')]);
    }

    public function showForgot()
    {
        return view('auth.forgot', ['seo' => self::seo('পাসওয়ার্ড ভুলে গেছেন?')]);
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:190']]);
        self::checkHuman($request, 'email', 'forgot');
        Password::sendResetLink(['email' => strtolower((string) $request->input('email'))]);

        // Same answer whether or not the account exists (no account enumeration).
        return back()->with('status', __('এই ই-মেলে অ্যাকাউন্ট থাকলে নতুন পাসওয়ার্ড দেওয়ার লিংক পাঠানো হয়েছে। ইনবক্স আর স্প্যাম ফোল্ডার দেখুন।'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['seo' => self::seo('নতুন পাসওয়ার্ড'), 'token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', \App\Support\PasswordPolicy::rule()],
        ], ['password.confirmed' => __('দুটো পাসওয়ার্ড মেলেনি।'), 'password.uncompromised' => __('এই পাসওয়ার্ড আগে কোনো সাইট থেকে ফাঁস হয়েছে। অন্য একটি পাসওয়ার্ড দিন।')]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'legacy_password' => null, 'remember_token' => Str::random(60)])->save();
            AuditLog::record('user.password_reset', $user);
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('লিংকটি পুরনো বা ভুল। "পাসওয়ার্ড ভুলে গেছেন?" থেকে নতুন লিংক নিন।')]);
        }

        return redirect(Url::to('/login'))->with('status', __('পাসওয়ার্ড বদলে গেছে। এবার সাইন ইন করুন।'));
    }

    private function humanSpeed(string $started): bool
    {
        try {
            $t = (int) Crypt::decryptString($started);
        } catch (\Throwable) {
            return false;
        }

        return now()->timestamp - $t >= 3 && now()->timestamp - $t < 86400;
    }
}
