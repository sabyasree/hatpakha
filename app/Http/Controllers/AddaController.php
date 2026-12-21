<?php

namespace App\Http\Controllers;

use App\Models\AddaPost;
use App\Seo\Seo;
use App\Support\Calls;
use App\Support\OpenAdda;
use App\Support\Url;
use App\Support\WritersRoom;
use Illuminate\Http\Request;

/**
 * D420: লেখকের আড্ডা, the writers-only room (D453: at /adda/lekhok/, a door inside the open room; a talk of either room is at /adda/{id}/). Members (writers with a published piece, and the desk) read and write;
 * everyone else sees the door, which says how to get in. Never indexed, never cached by anyone but the reader.
 */
class AddaController extends Controller
{
    private function seo(string $title = 'লেখকের আড্ডা', string $path = '/adda/lekhok'): Seo
    {
        return new Seo(title: $title, description: 'হাতপাখার লেখকদের নিজেদের ঘর: আলাপ, লেখা নিয়ে প্রশ্ন, খবর আর অভিনন্দন। শুধু যাঁদের লেখা হাতপাখায় প্রকাশিত হয়েছে, তাঁদের জন্য।',
            canonical: Url::to($path), noindex: true);
    }

    private function closed($response)
    {
        return $response->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Someone who may not come in: what the room is and how to get in. */
    private function door(Request $request)
    {
        $user = $request->user();

        return $this->closed(response()->view('adda.door', ['seo' => $this->seo(), 'user' => $user, 'blocked' => (bool) $user?->adda_blocked_at]));
    }

    public function index(Request $request)
    {
        $me = $request->user();
        if (! WritersRoom::member($me)) {
            return $this->door($request);
        }
        $topic = isset(WritersRoom::TOPICS[$request->query('bishoy')]) ? (string) $request->query('bishoy') : null;
        $threads = AddaPost::where('room', 'lekhok')->whereNull('parent_id')->when($topic, fn ($q) => $q->where('topic', $topic))
            ->where(fn ($q) => $q->where('status', 'shown')->orWhere(fn ($w) => $w->where('user_id', $me->id)->whereIn('status', ['new', 'held'])))
            ->withCount(['replies' => fn ($q) => $q->where('status', 'shown')])
            ->orderByDesc('last_at')->orderByDesc('id')->paginate(WritersRoom::PER_PAGE)->withQueryString();
        $threads->withPath(Url::to('/adda/lekhok'));
        $seenAt = $me->adda_seen_at;
        if (! $request->query('page')) {
            $me->forceFill(['adda_seen_at' => now()])->saveQuietly();
        }

        return $this->closed(response()->view('adda.index', [
            'seo' => $this->seo(), 'me' => $me, 'threads' => $threads, 'topic' => $topic, 'seenAt' => $seenAt,
            'people' => WritersRoom::people($threads->pluck('user_id')),
            'left' => WritersRoom::left($me, false),
            'newWriters' => WritersRoom::newWriters(),
            'calls' => ['issues' => Calls::issues()->count(), 'kolom' => (bool) Calls::kolom(), 'contests' => Calls::contests()->count()],
            'first' => ! $seenAt,
        ]));
    }

    public function show(Request $request, int $post)
    {
        $me = $request->user();
        if ($open = AddaPost::whereKey($post)->whereNull('parent_id')->where('room', OpenAdda::ROOM)->first()) {
            return app(OpenAddaController::class)->show($request, $open);   // D453: a talk of the open room
        }
        if (! WritersRoom::member($me)) {
            return $this->door($request);
        }
        $visible = fn ($q) => $q->where('status', 'shown')->orWhere(fn ($w) => $w->where('user_id', $me->id)->whereIn('status', ['new', 'held']));
        $thread = AddaPost::whereKey($post)->whereNull('parent_id')->where($visible)->first();
        abort_unless($thread, 404);
        $replies = $thread->replies()->where($visible)->oldest('id')->limit(300)->get();
        $reported = \Illuminate\Support\Facades\DB::table('adda_reports')->where('user_id', $me->id)->whereIn('adda_post_id', $replies->pluck('id')->push($thread->id))->pluck('adda_post_id')->all();

        return $this->closed(response()->view('adda.show', [
            'seo' => $this->seo('লেখকের আড্ডা: '.WritersRoom::TOPICS[$thread->topic ?? 'alap'], '/adda/'.$thread->id), 'me' => $me, 'thread' => $thread, 'replies' => $replies,
            'people' => WritersRoom::people($replies->pluck('user_id')->push($thread->user_id)), 'left' => WritersRoom::left($me, true), 'reported' => $reported,
        ]));
    }

    public function store(Request $request)
    {
        $me = $request->user();
        abort_unless(WritersRoom::member($me), 403);
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:'.(WritersRoom::MAX + 200)],
            'topic' => ['required', 'string', 'in:'.implode(',', array_keys(WritersRoom::TOPICS))],
        ], ['body.required' => 'কিছু একটা লিখুন, তারপর বোতাম টিপুন।', 'body.min' => 'আর একটু লিখুন।', 'body.max' => 'কথাটা বড় হয়ে গেছে। একটু ছোট করুন।', 'topic.*' => 'উপরের চারটের একটা বিষয় বেছে নিন।']);
        if (WritersRoom::left($me, false) < 1) {
            return redirect(Url::to('/adda/lekhok'))->withInput()->with('adda', ['warn', 'আজ পাঁচটা কথা শুরু করেছেন। কাল আবার লিখুন; অন্যদের কথায় উত্তর আজও দিতে পারেন।']);
        }
        $post = WritersRoom::write($me, $data['body'], $data['topic']);

        return redirect(Url::to('/adda/lekhok'))->with('adda', self::said($post->status));
    }

    public function reply(Request $request, int $post)
    {
        $me = $request->user();
        if ($open = AddaPost::whereKey($post)->where('room', OpenAdda::ROOM)->first()) {
            return app(OpenAddaController::class)->reply($request, $open);
        }
        abort_unless(WritersRoom::member($me), 403);
        $thread = AddaPost::whereKey($post)->whereNull('parent_id')->where('status', 'shown')->first();
        abort_unless($thread, 404);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:'.(WritersRoom::MAX + 200)]],
            ['body.required' => 'কিছু একটা লিখুন, তারপর বোতাম টিপুন।', 'body.min' => 'আর একটু লিখুন।', 'body.max' => 'কথাটা বড় হয়ে গেছে। একটু ছোট করুন।']);
        if (WritersRoom::left($me, true) < 1) {
            return redirect($thread->url())->withInput()->with('adda', ['warn', 'আজ অনেক উত্তর দিয়েছেন। কাল আবার লিখুন।']);
        }
        $reply = WritersRoom::write($me, $data['body'], null, $thread);

        return redirect($reply->status === 'shown' ? $reply->url() : $thread->url().'#uttor')->with('adda', self::said($reply->status));
    }

    /** A writer takes back their own words. */
    public function destroy(Request $request, int $post)
    {
        $me = $request->user();
        $row = AddaPost::whereKey($post)->where('user_id', $me->id)->where('status', '!=', 'removed')->first();
        abort_unless($row, 404);
        WritersRoom::remove($row, $me);

        return redirect($row->parent_id ? Url::to('/adda/'.$row->parent_id) : Url::to($row->room === OpenAdda::ROOM ? '/adda' : '/adda/lekhok'))->with('adda', ['ok', 'কথাটা মুছে দেওয়া হয়েছে।']);
    }

    public function report(Request $request, int $post)
    {
        $me = $request->user();
        if ($open = AddaPost::whereKey($post)->where('room', OpenAdda::ROOM)->first()) {
            return app(OpenAddaController::class)->report($request, $open);
        }
        abort_unless(WritersRoom::member($me), 403);
        $row = AddaPost::whereKey($post)->where('status', 'shown')->first();
        abort_unless($row, 404);
        WritersRoom::report($row, $me);

        return redirect(Url::to('/adda/'.($row->parent_id ?: $row->id)))->with('adda', ['ok', 'ধন্যবাদ, সম্পাদককে জানানো হল। তিনি কথাটা দেখবেন।']);
    }

    /** @return array{0: string, 1: string} */
    private static function said(string $status): array
    {
        return match ($status) {
            'shown' => ['ok', 'আপনার কথা আড্ডায় উঠেছে।'],
            'held' => ['wait', 'আপনার কথা জমা হয়েছে। সম্পাদক একবার দেখে নেবেন, তারপর সবাই দেখবেন। আপনাকে আর কিছু করতে হবে না।'],
            default => ['wait', 'আপনার কথা জমা হয়েছে। একটু পরে সবাই দেখবেন। আপনাকে আর কিছু করতে হবে না।'],
        };
    }
}
