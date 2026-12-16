<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Serial;
use App\Seo\JsonLd;
use App\Seo\Seo;
use App\Support\Url;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** D108: ধারাবাহিক. The list of serials, each serial's page with all its episodes, and "follow" for new episodes. */
class SerialController extends Controller
{
    public function index()
    {
        $serials = Serial::live()->get();
        $seo = new Seo(title: 'ধারাবাহিক গল্প (Dharabahik Golpo): রোজ নতুন পর্ব', description: 'হাতপাখার বাংলা ধারাবাহিক গল্প: প্রেম, সংসার, ভূত, রহস্য আর গোয়েন্দা গল্প; রোজ সকালে নতুন পর্ব, প্রথম তিন পর্ব সবার জন্য খোলা।',
            canonical: Url::to('/dharabahik'), noindex: $serials->isEmpty(),
            jsonLd: array_merge($serials->isEmpty() ? [] : [JsonLd::serialList($serials)],   // D436: the serials as a list
                [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['ধারাবাহিক', Url::to('/dharabahik')]])]));

        \App\Support\Ads::allow();   // D361 (B3)

        return view('serials', compact('serials', 'seo'));
    }

    public function show(Request $request, string $slug)
    {
        $serial = Serial::where('slug', $slug)->firstOrFail();
        $editor = $request->user()?->hasRole(Role::Editor) ?? false;
        abort_unless($serial->isPublic() || $editor, 404);
        $episodes = $serial->liveEpisodes()->with('authors')->get();
        $seo = new Seo(
            // D436: the page says what it is in search ("…: রহস্য ধারাবাহিক গল্প, সব পর্ব")
            title: \App\Support\SerialSeo::serialTitle($serial),
            // D419 (Bing: "meta descriptions too short"): a short logline also says what the page is and how much is there
            description: \App\Support\SerialSeo::serialDescription($serial, $episodes->count()),
            canonical: $serial->url(),
            noindex: $episodes->isEmpty(),
            image: ($pic = $serial->picture()) ? asset($pic['path']) : null,   // a writer's serial: its episode's picture
            jsonLd: array_merge($episodes->isEmpty() ? [] : [JsonLd::series($serial, $episodes)],   // D436: the series and its episodes
                [JsonLd::breadcrumbs([['হাতপাখা', Url::to('/')], ['ধারাবাহিক', Url::to('/dharabahik')], [$serial->title, $serial->url()]])]),
            shareTitle: $serial->title.' | হাতপাখার ধারাবাহিক',
        );
        $following = $serial->isFollowedBy($request->user());
        if ($serial->isPublic() && $episodes->isNotEmpty()) {
            \App\Support\Ads::allow();   // D111
        }

        return view('serial', compact('serial', 'episodes', 'seo', 'following'));
    }

    /** D213: a signed-in reader's guess at who did it, in a detective case. */
    public function guess(Request $request, Serial $serial)
    {
        abort_unless($serial->isPublic(), 404);
        $data = $request->validate(['suspect' => ['required', 'string', 'max:200'], 'why' => ['nullable', 'string', 'max:600'], 'show_name' => ['nullable', 'boolean']],
            ['suspect.required' => 'একজনকে বেছে নিন।']);
        $ok = \App\Support\CaseGuesses::store($serial, $request->user(), $data['suspect'], $data['why'] ?? null, (bool) ($data['show_name'] ?? false));

        return redirect(url()->previous().'#onuman')->with('guess_status', $ok ? 'আপনার অনুমান রাখা হল। শেষ পর্বের পরে মিলিয়ে দেখবেন।' : 'এই কেসের অনুমান নেওয়া এখন বন্ধ।');
    }

    /** Signed-in readers follow a serial: one e-mail when a new episode comes out (they asked). Toggle. */
    public function follow(Request $request, Serial $serial)
    {
        abort_unless($serial->isPublic(), 404);
        $key = ['serial_id' => $serial->id, 'user_id' => $request->user()->id];
        if (DB::table('serial_follows')->where($key)->exists()) {
            DB::table('serial_follows')->where($key)->delete();
            $msg = 'নতুন পর্বের খবর আর পাঠানো হবে না।';
        } else {
            DB::table('serial_follows')->insert($key + ['created_at' => now()]);
            $msg = 'নতুন পর্ব এলে ই-মেলে জানাব।';
        }

        return back()->with('serial_status', $msg);
    }
}
