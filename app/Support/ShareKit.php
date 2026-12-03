<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * D374: the writer's share kit. The go-live e-mail (D252) carries it; /chhobi/{post}/ is the same kit on the web.
 * Each shared link is a short counted address /l/{post}/{via}/ (w = WhatsApp, f = Facebook, i = Instagram, l = copied
 * text). It goes to the piece; we keep only a daily total per piece and place, so the writer can see how many came.
 * (Old WordPress "?p=" numbers are taken, so the short link has its own address; nothing old changes.)
 */
final class ShareKit
{
    public const VIA = ['w' => 'whatsapp', 'f' => 'facebook', 'i' => 'instagram', 'l' => 'copy'];

    /** Link previews (WhatsApp, Facebook…) and robots open the link too; they are not readers. */
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|slack|discord|skype|headless|lighthouse|curl|wget|python|java\//i';

    public static function link(Post $post, string $via): string
    {
        return Url::to('/l/'.$post->id.'/'.$via);
    }

    /** The words a writer sends with their piece, ending with the counted link. */
    public static function text(Post $post, string $via): string
    {
        $kind = $post->section?->name_bn ?: 'লেখা';

        return 'হাতপাখায় আমার নতুন '.$kind.' “'.$post->title.'” প্রকাশিত হয়েছে। পড়ে জানাবেন কেমন লাগল: '.self::link($post, $via);
    }

    public static function whatsapp(Post $post): string
    {
        return 'https://wa.me/?text='.rawurlencode(self::text($post, 'w'));
    }

    public static function facebook(Post $post): string
    {
        return 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode(self::link($post, 'f'));
    }

    /** The kit page, optionally opening on a picture size (post, square, tall, wide) or the Instagram step. */
    public static function page(Post $post, array $query = []): string
    {
        return Url::to('/chhobi/'.$post->id).($query ? '?'.http_build_query($query) : '');
    }

    /** Someone opened a counted link: count them once (no cookie; a one-way hash for half an hour) and say where to go. */
    public static function visit(Request $request, Post $post, string $via): string
    {
        $ua = (string) $request->userAgent();
        if ($ua !== '' && ! preg_match(self::BOTS, $ua)
            && RateLimiter::attempt('share:'.hash('sha256', $request->ip().'|'.$post->id), 1, fn () => true, 1800)) {
            DB::table('share_visits')->upsert(['post_id' => $post->id, 'via' => $via, 'day' => now('Asia/Kolkata')->toDateString(), 'visits' => 1],
                ['post_id', 'via', 'day'], ['visits' => DB::raw('visits + 1')]);
        }

        // Google Analytics sees these visits as the writer's shares too (D119's naming)
        return $post->url().'?'.http_build_query(['utm_source' => 'writer-share', 'utm_medium' => self::VIA[$via], 'utm_campaign' => 'post-'.$post->id]);
    }

    /** @param  array<int>  $postIds  @return array<int, int> people who came through the writer's links, per piece */
    public static function counts(array $postIds): array
    {
        if (! $postIds) {
            return [];
        }

        return DB::table('share_visits')->whereIn('post_id', $postIds)->groupBy('post_id')
            ->selectRaw('post_id, SUM(visits) as n')->pluck('n', 'post_id')->map(fn ($n) => (int) $n)->all();
    }

    /** What the kit in the e-mail shows. @return array<string, string> */
    public static function data(Post $post): array
    {
        $writer = $post->authors->reject(fn ($a) => $a->is_desk)->first();

        return [
            'title' => (string) $post->title, 'by' => $post->authors->reject(fn ($a) => $a->is_desk)->map(fn ($a) => $a->publicName())->implode(', '),
            'section' => (string) ($post->section?->name_bn ?? ''), 'text' => self::text($post, 'l'),
            'whatsapp' => self::whatsapp($post), 'facebook' => self::facebook($post), 'instagram' => self::page($post, ['m' => 'square', 'to' => 'ig']),
            'square' => self::page($post, ['m' => 'square']), 'tall' => self::page($post, ['m' => 'tall']), 'wide' => self::page($post, ['m' => 'wide']),
            'card' => self::page($post), 'mine' => Url::to('/account/writings'), 'writer' => $writer ? $writer->url() : '', 'writer_label' => $writer ? preg_replace('~^https?://~', '', $writer->url()) : '',
        ];
    }

    /** The kit block for an e-mail: tables and inline styles only, no pictures needed to read it. */
    public static function mail(array $d): string
    {
        return view('mail.share-kit', ['d' => $d])->render();
    }

    /** For the /desk preview of the e-mail. */
    public static function sample(): string
    {
        $u = fn (string $q = '') => Url::to('/chhobi/1').$q;

        return self::mail(['title' => 'বৃষ্টির দিন', 'by' => 'মেঘলা দাস', 'section' => 'কবিতা',
            'text' => 'হাতপাখায় আমার নতুন কবিতা “বৃষ্টির দিন” প্রকাশিত হয়েছে। পড়ে জানাবেন কেমন লাগল: '.Url::to('/l/1/l'),
            'whatsapp' => 'https://wa.me/', 'facebook' => 'https://www.facebook.com/sharer/sharer.php', 'instagram' => $u('?m=square&to=ig'),
            'square' => $u('?m=square'), 'tall' => $u('?m=tall'), 'wide' => $u('?m=wide'), 'card' => $u(), 'mine' => Url::to('/account/writings'),
            'writer' => Url::to('/author/sample'), 'writer_label' => 'hatpakha.com/author/sample/']);
    }
}
