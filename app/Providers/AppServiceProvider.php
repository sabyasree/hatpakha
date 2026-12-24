<?php

namespace App\Providers;

use App\Auth\LegacyAwareUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // A refused database connection is tried again after a moment (App\Database\PatientMySqlConnector).
        $this->app->bind('db.connector.mysql', \App\Database\PatientMySqlConnector::class);
    }

    public function boot(): void
    {
        // D269: the desk's date-and-time boxes speak India time. They showed UTC (the server's clock), so "10:00 AM" meant
        // 3:30pm in India. Times are still stored in UTC; only what the editor sees and types is India time.
        \Filament\Support\Facades\FilamentTimezone::set('Asia/Kolkata');
        // D250 (owner: "in desk the header is not sticky; difficult for a long writing"): every desk editor keeps its toolbar in view.
        \Filament\Forms\Components\RichEditor::configureUsing(fn (\Filament\Forms\Components\RichEditor $editor) => $editor->stickyToolbar());
        // D264: a call to an outside service does not hold a database connection while it waits.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Http\Client\Events\RequestSending::class, fn () => \App\Support\DbRelease::now());
        // Staging never e-mails readers or writers, whatever its ENV_FILE says (App\Support\MailGuard).
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSending::class, [\App\Support\MailGuard::class, 'check']);
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Mail\Events\MessageSent::class, [\App\Support\WriterLetters::class, 'record']);   // D161
        // D477: a monthly support of ₹29 or more paid while signed out counts for the account that signs in with the same VERIFIED address
        \Illuminate\Support\Facades\Event::listen([\Illuminate\Auth\Events\Login::class, \Illuminate\Auth\Events\Verified::class],
            fn ($event) => $event->user instanceof \App\Models\User ? rescue(fn () => \App\Support\AdFree::claim($event->user), null, false) : null);

        // Accepts migrated WordPress password hashes once, then re-hashes (docs/SECURITY.md §2).
        Auth::provider('legacy-eloquent', fn ($app, array $config) => new LegacyAwareUserProvider($app['hash'], $config['model']));

        // Rate limits (docs/SECURITY.md §2). Applied with ->middleware('throttle:<name>').
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('password-reset', fn (Request $r) => Limit::perHour(3)->by($r->ip()));
        RateLimiter::for('register', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('submit', fn (Request $r) => Limit::perDay(3)->by((string) ($r->user()?->id ?? $r->ip())));
        // D166: reading-progress pings get their own counter (plain throttle:N,1 limits share one per user, so 120 pings a
        // minute would use up the 10 a minute for saving the profile).
        RateLimiter::for('reading', fn (Request $r) => Limit::perMinute(120)->by('reading|'.($r->user()?->id ?? $r->ip())));
        RateLimiter::for('comment', fn (Request $r) => $r->user()
            ? [Limit::perMinute(3)->by('u'.$r->user()->id), Limit::perHour(20)->by('u'.$r->user()->id)]
            : [Limit::perMinute(2)->by($r->ip()), Limit::perHour(6)->by($r->ip())]);
    }
}
