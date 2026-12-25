<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\ShareKit;
use Illuminate\Http\Request;

/** D374: a writer's counted share link, /l/{post}/{via}/ → the piece. */
class ShareLinkController extends Controller
{
    public function __invoke(Request $request, Post $post, string $via)
    {
        abort_unless($post->isLive(), 404);

        $to = redirect(ShareKit::visit($request, $post, $via), 302)->header('X-Robots-Tag', 'noindex');
        // Part D: a reader who opens a writer's own share link and later joins counts for that writer, exactly like a
        // friend who came by the writer's invite link (D184: the same 30-day cookie, never replacing one already there).
        $writers = $post->authors()->where('is_desk', false)->whereNotNull('user_id')->with('user')->get();
        if ($writers->count() === 1 && $writers[0]->user && ! $request->cookie(\App\Support\Invites::COOKIE) && ! $request->user()) {
            $to->withCookie(cookie(\App\Support\Invites::COOKIE, \App\Support\Invites::code($writers[0]->user), 60 * 24 * 30));
        }

        return $to;
    }
}
