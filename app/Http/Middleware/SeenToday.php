<?php

namespace App\Http\Middleware;

use App\Support\Visits;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Part D: notes when a signed-in reader was here (App\Support\Visits). Guests are untouched: nothing is read or
 * written for them, so their pages stay shareable (D65). Never the desk, never a request that is not a page.
 */
class SeenToday
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->is('desk', 'desk/*', 'livewire*')
            && $request->hasSession() && ($user = $request->user()) && ! $request->session()->has('view_as')) {
            rescue(fn () => Visits::touch($user), null, false);   // a failed note never breaks a page
        }

        return $response;
    }
}
