<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Read counter beacon (D54): outside the web group, so no session, cookie or CSRF token is involved.
        then: function () {
            \Illuminate\Support\Facades\Route::post('/v/{post}', \App\Http\Controllers\ViewController::class)
                ->whereNumber('post')->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':120,1');
            // D438: how far a reader got, the sign-in box, and why a guest did not sign in: totals only, same rules as the read counter.
            \Illuminate\Support\Facades\Route::post('/v/{post}/read', [\App\Http\Controllers\SignalController::class, 'read'])
                ->whereNumber('post')->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1');
            \Illuminate\Support\Facades\Route::post('/v/{post}/why', [\App\Http\Controllers\SignalController::class, 'why'])
                ->whereNumber('post')->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':6,1');
            // D439: the same totals for pages that are not pieces (জেনে রাখুন, tools, lists), and "did this page help?".
            \Illuminate\Support\Facades\Route::post('/pv', [\App\Http\Controllers\SignalController::class, 'page'])
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':120,1');
            \Illuminate\Support\Facades\Route::post('/pv/helpful', [\App\Http\Controllers\SignalController::class, 'helpful'])
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':6,1');
            // D450: a game opened, started, finished or shared: totals only, same rules as the read counter.
            \Illuminate\Support\Facades\Route::post('/khela/count', [\App\Http\Controllers\SignalController::class, 'game'])
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1');
            // D494: the same totals for the খেলাঘর games (started, finished, shared), for guests whose page comes from the cache.
            \Illuminate\Support\Facades\Route::post('/khela/arcade/count', [\App\Http\Controllers\SignalController::class, 'arcade'])
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1');
            // First Lines (/first-lines/): a finished game is added to its puzzle's totals. No session, no cookie, no person.
            \Illuminate\Support\Facades\Route::post('/first-lines/tally', [\App\Http\Controllers\FirstLinesController::class, 'tally'])
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':20,1');
            // D469: a sheet printed or downloaded, a pack asked for or opened: totals per page and day, nothing about the visitor.
            \Illuminate\Support\Facades\Route::post('/printables/count', [\App\Http\Controllers\PrintablesListController::class, 'count'])
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1');
            // D127: the service worker, outside the web group: no session or cookie; browsers never keep it, Cloudflare ten minutes (D263).
            \Illuminate\Support\Facades\Route::get('/sw.js', [\App\Http\Controllers\AppController::class, 'serviceWorker']);
            // D132: a tapped notification is counted (kind only; no session, no person).
            \Illuminate\Support\Facades\Route::post('/push/opened', [\App\Http\Controllers\AppController::class, 'opened'])
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':30,1');
            // D117: Amazon SES bounce/complaint reports via SNS (signed by Amazon; no session or CSRF involved).
            \Illuminate\Support\Facades\Route::post('/webhooks/ses', \App\Http\Controllers\SesWebhookController::class)
                ->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1');
            // D164: Brevo's reports of hard bounces and spam complaints (the secret token in the address is the proof).
            \Illuminate\Support\Facades\Route::post('/webhooks/brevo/{token}', \App\Http\Controllers\BrevoWebhookController::class)
                ->where('token', '[A-Za-z0-9_-]{20,128}')->middleware(\Illuminate\Routing\Middleware\ThrottleRequests::class.':120,1');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind Cloudflare/LiteSpeed: trust forwarded proto/host so HTTPS is detected.
        $middleware->trustProxies(at: '*');
        $middleware->alias(['throttle' => \App\Http\Middleware\PerRouteThrottle::class]);   // D166: one counter per route
        $middleware->redirectGuestsTo(fn () => \App\Support\Url::to('/login'));   // 2026-12-02: straight to /login/, not via a second redirect
        // RFC 8058 one-click unsubscribe: mail apps POST to the signed link without a form token (the signature is the proof).
        $middleware->validateCsrfTokens(except: ['newsletter/unsubscribe/*']);
        // docs/SEO.md §1 and docs/SECURITY.md §1
        $middleware->web(prepend: [\App\Http\Middleware\StaleCopy::class, \App\Http\Middleware\GuestPageCache::class, \App\Http\Middleware\CanonicalHost::class, \App\Http\Middleware\EnforceTrailingSlash::class]);   // D65: outermost; D125: one host
        $middleware->web(append: [\App\Http\Middleware\ViewAs::class, \App\Http\Middleware\SiteLocale::class, \App\Http\Middleware\SecurityHeaders::class, \App\Http\Middleware\AgentFormats::class, \App\Http\Middleware\SeenToday::class]);   // D85: view as a writer (look only); D126: Markdown for agents
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // D191: every reported error is also kept in a small table for /desk → সাইটের ত্রুটি and the morning note.
        $exceptions->report(function (\Throwable $e) {
            \App\Support\SiteErrors::record($e);
        });
        // 2026-12-18: when the database has no room even after the second and third try, the reader and the crawler get
        // "back in a moment" (503 with Retry-After) and not an error page: crawlers slow down on a 503, and Cloudflare may
        // keep showing the copy it has.
        $exceptions->render(function (\Throwable $e, Request $request) {
            for ($x = $e; $x; $x = $x->getPrevious()) {
                if (($x instanceof \PDOException || $x instanceof \Illuminate\Database\QueryException) && \App\Database\PatientMySqlConnector::busy($x)) {
                    return $request->expectsJson()
                        ? response()->json(['message' => 'busy'], 503, ['Retry-After' => '30'])
                        : response()->view('errors.503', [], 503, ['Retry-After' => '30', 'Cache-Control' => 'no-store', 'X-HP-Busy' => '1']);   // D464: StaleCopy shows the last copy of the page when it has one
                }
            }

            return null;
        });
        // D512: a desk page refused to this account (an editor on an admin-only page) gets a friendly page with a way
        // back, not a bare "403 Forbidden". Only whole pages under /desk; Livewire calls and every other address are as before.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, Request $request) {
            if ($e->getStatusCode() === 403 && $request->is('desk', 'desk/*') && $request->isMethod('GET') && ! $request->expectsJson() && ! $request->hasHeader('X-Livewire')) {
                return response()->view('errors.desk-403', [], 403, ['Cache-Control' => 'no-store']);
            }

            return null;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
