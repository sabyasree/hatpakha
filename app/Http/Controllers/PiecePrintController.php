<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\IssueBook;
use App\Support\Slug;

/**
 * D362 (owner: "a print PDF option for the pieces… anyone can generate… the design needs to be very good… logo, ISSN, piece,
 * author & author card, QR for the author page, piece link"): an A4 print sheet of a published piece. The reader saves it as
 * PDF from the browser (browsers shape Bengali joined letters perfectly; a server PDF library does not). Not indexed.
 */
class PiecePrintController extends Controller
{
    public function show(string $slug)
    {
        $post = Post::published()->with(['authors', 'section', 'issue'])->where('slug', Slug::normalize($slug))->first();
        abort_unless($post && $post->isLive(), 404);
        // D436: the print sheet is another door to the same text: a guest is sent to the episode and its sign-in box
        // (search crawlers too: the sheet is not indexed, and a guest's copy of it may be kept by a shared cache)
        if (\App\Support\SerialGate::locked($post, request()->user(), request(), crawlers: false)) {
            return redirect($post->url().'#porte-thakun');
        }
        if (\App\Support\SerialGate::inRange($post)) {
            request()->attributes->set('hp.gated', true);   // a signed-in reader's whole sheet is never shared
        }
        $author = $post->authors->first();
        $bio = $author && filled($author->bio)
            ? \Illuminate\Support\Str::limit(trim((preg_split('/(?<=[।?!.])\s+/u', trim(strip_tags((string) $author->bio))) ?: [''])[0]), 220) : '';
        // UX review: a bio line of a few words, or one with no Bengali in it, reads as a fragment on paper: leave it out
        if (mb_strlen($bio) < 8 || ! preg_match('/\p{Bengali}/u', $bio)) {
            $bio = '';
        }

        return response()->view('piece-print', [
            'post' => $post,
            'author' => $author,
            'bio' => $bio,
            'body' => IssueBook::xhtml((string) $post->body_html),
            'pieceQr' => IssueBook::qrSvg($post->url()),
            'authorQr' => $author ? IssueBook::qrSvg($author->shortUrl()) : null,
        ])->header('X-Robots-Tag', 'noindex');
    }
}
