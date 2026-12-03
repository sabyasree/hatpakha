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

        return redirect(ShareKit::visit($request, $post, $via), 302)->header('X-Robots-Tag', 'noindex');
    }
}
