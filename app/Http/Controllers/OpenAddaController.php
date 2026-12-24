<?php

namespace App\Http\Controllers;

use App\Models\AddaPost;
use App\Models\ReaderEntry;
use App\Models\ReaderPrompt;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Ads;
use App\Support\OpenAdda;
use App\Support\Url;
use App\Support\WritersRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * D453: হাতপাখা আড্ডা, the open room at /adda/. Everyone reads; signed-in readers write. The writers' room (D420) is one
 * door inside it (/adda/lekhok/, AddaController). Every shown post has been screened, so the room may carry adverts.
 */
class OpenAddaController extends Controller
{
    private const MESSAGES = ['body.required' => 'কিছু একটা লিখুন, তারপর বোতাম টিপুন।', 'body.min' => 'আর একটু লিখুন।', 'body.max' => 'কথাটা বড় হয়ে গেছে। একটু ছোট করুন।',
        'agree.accepted' => 'প্রথমবার লেখার আগে নিচের ঘরে টিক দিন: বয়স ১৮ বা তার বেশি, আর আড্ডার নিয়ম মানবেন।'];

    public function index(Request $request)
    {
        $me = $request->user();
        Ads::allow();
        $threads = AddaPost::where('room', OpenAdda::ROOM)->whereNull('parent_id')->where(OpenAdda::visible($me))
            ->withCount(['replies' => fn ($q) => $q->where('status', 'shown')])->with(['piece', 'prompt'])
            ->orderByRaw('case when pinned_until is not null and pinned_until > ? then 0 else 1 end', [now()])
            ->orderByDesc('last_at')->orderByDesc('id')->paginate(OpenAdda::PER_PAGE);
        $threads->withPath(Url::to('/adda'));
        // the two newest shown replies of each talk, tucked inside it
        $tails = AddaPost::whereIn('parent_id', $threads->pluck('id'))->where('status', 'shown')->latest('id')->limit(200)->get()
            ->groupBy('parent_id')->map(fn ($g) => $g->take(2)->reverse()->values());
        $facts = OpenAdda::facts();
        $best = $facts['best'] && ! $request->query('page') ? AddaPost::whereIn('id', $facts['best'])->where('status', 'shown')->orderByDesc('likes')->get() : collect();
        $current = ReaderPrompt::current();
        $latest = ReaderPrompt::where('status', 'published')->latest('published_at')->with('picked')->first();
        $fresh = $latest && $latest->published_at?->gt(now()->subDays(2)) ? $latest : null;   // Saturday and Sunday: the picks lead
        $any = AddaPost::where('room', OpenAdda::ROOM)->where('status', 'shown')->whereNotNull('user_id')->exists();
        $ids = $threads->pluck('id')->merge($tails->flatten()->pluck('id'))->merge($best->pluck('id'));
        $page = (int) $request->query('page', 1);

        return response()->view('adda.open', [
            'seo' => new Seo(
                title: 'হাতপাখা আড্ডা: বই, লেখা আর গল্পগুজবের খোলা বাংলা আড্ডা'.($page > 1 ? ' (পাতা '.\App\Support\Bn::num((string) $page).')' : ''),
                description: 'বই, লেখা আর রোজকার গল্পগুজবের খোলা বাংলা আড্ডা। প্রতি সপ্তাহে পাঠকের কলমের নতুন বিষয়, আর যা মনে আসে তা নিয়ে কথা। পড়তে পারেন সবাই; বলতে শুধু সাইন ইন।',
                canonical: Url::to('/adda').($page > 1 ? '?page='.$page : ''), noindex: $page > 1,
                jsonLd: $page > 1 ? [] : array_values(array_filter([JsonLd::breadcrumbs([['হাতপাখা', url('/').'/'], ['আড্ডা', Url::to('/adda')]]),
                    // D482: the talks on this page that Google may list (shown, with enough replies), in the order shown
                    JsonLd::itemList($threads->getCollection()->filter(fn (AddaPost $t) => $t->status === 'shown' && $t->replies_count >= OpenAdda::INDEX_REPLIES)
                        ->map(fn (AddaPost $t) => ['name' => \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', $t->body)), 58), 'url' => $t->url()])->values()->all(), 'হাতপাখা আড্ডা')])),
            ),
            'me' => $me, 'threads' => $threads, 'tails' => $tails, 'facts' => $facts, 'best' => $best, 'current' => $current, 'fresh' => $fresh, 'any' => $any,
            'people' => WritersRoom::people($threads->pluck('user_id')->merge($tails->flatten()->pluck('user_id'))->merge($best->pluck('user_id'))),
            'liked' => OpenAdda::liked($me, 'adda_post_id', $ids),
            'fromPages' => $any ? collect() : OpenAdda::fromThePages(),
            'writer' => WritersRoom::member($me), 'canWrite' => OpenAdda::canWrite($me),
            'left' => $me ? WritersRoom::left($me, false) : 0,
        ]);
    }

    public function rules()
    {
        return view('adda.niyom', ['seo' => new Seo(title: 'হাতপাখা আড্ডার নিয়ম ও আপত্তি জানানোর উপায়',
            description: 'হাতপাখা আড্ডায় কী লেখা যায়, কী যায় না, প্রতিটি কথা কীভাবে দেখে নেওয়া হয়, আর কোনো কথায় আপত্তি থাকলে কাকে কীভাবে জানাবেন।', canonical: Url::to('/adda/niyom'),
            jsonLd: [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['আড্ডা', Url::to('/adda')], ['নিয়ম', Url::to('/adda/niyom')]])])]);   // D482
    }

    public function show(Request $request, AddaPost $thread)
    {
        $me = $request->user();
        abort_unless($thread->status === 'shown' || ($me && (int) $thread->user_id === (int) $me->id && $thread->status !== 'removed'), 404);
        Ads::allow();
        $replies = $thread->replies()->where(OpenAdda::visible($me))->oldest('id')->limit(300)->get();
        $shown = $replies->where('status', 'shown');
        $people = WritersRoom::people($replies->pluck('user_id')->push($thread->user_id));
        $who = $thread->user_id ? ($people[$thread->user_id]['name'] ?? 'পাঠক') : OpenAdda::DESK;
        $ids = $replies->pluck('id')->push($thread->id);
        $thread->loadMissing(['piece', 'prompt']);

        return response()->view('adda.talk', [
            'seo' => new Seo(
                title: \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s+/u', ' ', $thread->body)), 58).' · হাতপাখা আড্ডা',
                description: $who.' আড্ডায় বললেন: '.trim((string) preg_replace('/\s+/u', ' ', $thread->body)),
                canonical: $thread->url(), noindex: $thread->status !== 'shown' || $shown->count() < OpenAdda::INDEX_REPLIES,
                jsonLd: $thread->status === 'shown' ? [JsonLd::discussion($thread, $shown, $people), JsonLd::breadcrumbs([['হাতপাখা', url('/').'/'], ['আড্ডা', Url::to('/adda')], [$who.'-এর কথা', $thread->url()]])] : [],
            ),
            'me' => $me, 'thread' => $thread, 'replies' => $replies, 'shownCount' => $shown->count(), 'people' => $people,
            'liked' => OpenAdda::liked($me, 'adda_post_id', $ids),
            'reported' => $me ? DB::table('adda_reports')->where('user_id', $me->id)->whereIn('adda_post_id', $ids)->pluck('adda_post_id')->all() : [],
            'canWrite' => OpenAdda::canWrite($me), 'left' => $me ? WritersRoom::left($me, true) : 0,
        ]);
    }

    private function check(Request $request): array
    {
        $me = $request->user();
        abort_unless(OpenAdda::canWrite($me), 403);

        return $request->validate(['body' => ['required', 'string', 'min:2', 'max:'.(WritersRoom::MAX + 200)]] + (OpenAdda::agreed($me) ? [] : ['agree' => ['accepted']]), self::MESSAGES);
    }

    public function store(Request $request)
    {
        $data = $this->check($request);
        if (WritersRoom::left($request->user(), false) < 1) {
            return redirect(Url::to('/adda').'#khola')->withInput()->with('adda', ['warn', 'আজ পাঁচটা কথা শুরু করেছেন। কাল আবার লিখুন; অন্যদের কথায় জবাব আজও দিতে পারেন।']);
        }
        $post = OpenAdda::write($request->user(), $data['body']);

        return redirect(Url::to('/adda').'#khola')->with('adda', self::said($post->status));
    }

    public function reply(Request $request, AddaPost $thread)
    {
        abort_unless($thread->status === 'shown' && ! $thread->parent_id, 404);
        $data = $this->check($request);
        if (WritersRoom::left($request->user(), true) < 1) {
            return redirect($thread->url())->withInput()->with('adda', ['warn', 'আজ অনেক জবাব দিয়েছেন। কাল আবার লিখুন।']);
        }
        $reply = OpenAdda::write($request->user(), $data['body'], $thread);

        return redirect($reply->status === 'shown' ? $reply->url() : $thread->url().'#uttor')->with('adda', self::said($reply->status));
    }

    public function report(Request $request, AddaPost $row)
    {
        abort_unless($row->status === 'shown' && OpenAdda::canWrite($request->user()), 404);
        WritersRoom::report($row, $request->user());

        return redirect(Url::to('/adda/'.($row->parent_id ?: $row->id)))->with('adda', ['ok', 'ধন্যবাদ, সম্পাদককে জানানো হল। তিনি কথাটা দেখবেন।']);
    }

    /** "ভালো লাগল" on a post of the open room. */
    public function like(Request $request, int $post)
    {
        $row = AddaPost::whereKey($post)->where('room', OpenAdda::ROOM)->where('status', 'shown')->firstOrFail();
        $n = OpenAdda::like($request->user(), $row);

        return $request->expectsJson() ? response()->json(['likes' => $n]) : redirect($row->parent_id ? $row->url() : Url::to('/adda/'.$row->id));
    }

    /** "ভালো লাগল" on a picked entry of পাঠকের কলম. */
    public function likeEntry(Request $request, int $entry)
    {
        $e = ReaderEntry::whereKey($entry)->where('status', 'picked')->whereHas('prompt', fn ($q) => $q->where('status', 'published'))->with('prompt')->firstOrFail();
        $n = OpenAdda::like($request->user(), $e);

        return $request->expectsJson() ? response()->json(['likes' => $n]) : redirect($e->url());
    }

    /** @return array{0: string, 1: string} */
    private static function said(string $status): array
    {
        return match ($status) {
            'shown' => ['ok', 'আপনার কথা আড্ডায় উঠেছে। জবাব এলে ই-মেলে জানাব।'],
            'held' => ['wait', 'আপনার কথা জমা হয়েছে। সম্পাদক একবার দেখে নেবেন, তারপর সবাই দেখবেন। আপনাকে আর কিছু করতে হবে না।'],
            default => ['wait', 'আপনার কথা জমা হয়েছে। দেখে নিয়ে একটু পরে সবাই দেখবেন। আপনাকে আর কিছু করতে হবে না।'],
        };
    }
}
