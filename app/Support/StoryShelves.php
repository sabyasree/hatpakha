<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * D526 (owner, 2026-12-27: "I want to increase average position for whole site"): what a reader who searched for
 * "গল্প" or "হাসির গল্প" finds under the list of a story page: the stories readers liked most, short ones, a few of each
 * kind, and answers to the questions people ask. On /category/short-stories/ and the story topics (/bishoy/…-golpo/),
 * first page only. Every title and number comes from the database; no piece is changed.
 */
final class StoryShelves
{
    public const SECTION = 'short-stories';

    /** A story this short is read over a cup of tea. */
    public const SHORT_MINUTES = 5;

    /** How many a shelf holds; a shelf with fewer than MIN is not shown. */
    public const SIZE = 6;

    public const MIN = 3;

    /** The shelves of a page: [id, heading, pieces, "see all" address or null]. $topic is null on the section page. */
    public static function for(?string $topic): Collection
    {
        $name = $topic ? Topics::name($topic) : null;
        $ids = Cache::remember('stories:shelves:v1:'.($topic ?? 'all'), 1800, fn () => self::ids($topic));   // ids only (D18)
        $posts = Post::published()->with(['authors', 'section'])->whereIn('id', collect($ids)->flatten()->unique())->get()->keyBy('id');

        return collect($ids)->map(fn ($list, $key) => match ($key) {
            'liked' => ['liked', 'পাঠকের সবচেয়ে ভালো লাগা গল্প', null],
            'short' => ['short', $name ? 'ছোট '.$name.': '.Bn::num((string) self::SHORT_MINUTES).' মিনিটে পড়া যায়' : 'ছোট গল্প: '.Bn::num((string) self::SHORT_MINUTES).' মিনিটে পড়া যায়', null],
            default => [$key, Topics::name($key), Topics::url($key)],
        } + [3 => collect($list)->map(fn ($id) => $posts->get($id))->filter()->values()])
            ->filter(fn ($s) => $s[3]->count() >= self::MIN)->values();
    }

    /** @return array<string, list<int>> */
    private static function ids(?string $topic): array
    {
        $stories = fn () => $topic ? Topics::query($topic)->whereNull('serial_id')
            : Post::published()->where('noindex', false)->whereNull('serial_id')->whereHas('section', fn ($q) => $q->where('slug', self::SECTION))
                ->orderByDesc('likes_count')->orderByDesc('published_at');
        $out = [];
        if (! $topic) {   // a topic's own list already begins with the pieces readers liked most
            $out['liked'] = $stories()->where('likes_count', '>', 0)->limit(self::SIZE)->pluck('id')->all();
        }
        $out['short'] = $stories()->whereBetween('reading_minutes', [1, self::SHORT_MINUTES])->whereNotIn('id', $out['liked'] ?? [])->limit(self::SIZE)->pluck('id')->all();
        if (! $topic) {
            foreach (array_keys(Topics::liveIn('story')) as $kind) {
                $out[$kind] = Topics::query($kind)->whereNull('serial_id')->limit(self::MIN)->pluck('id')->all();
            }
        }

        return $out;
    }

    /** Questions and answers, the same words on the page and in its data. $total: the pieces in the list. @return list<array{0: string, 1: string}> */
    public static function faq(?string $topic, int $total): array
    {
        $name = $topic ? Topics::name($topic) : 'বাংলা গল্প';
        $kinds = array_values(array_diff(Topics::liveIn('story'), [$name]));

        return array_values(array_filter([
            ["হাতপাখায় কতগুলো {$name} আছে?", 'এই তালিকায় এখন '.Bn::num((string) $total).'টি লেখা আছে। নতুন লেখা বেরোলে তালিকায় যোগ হয়।'],
            ["{$name} পড়তে কি টাকা বা অ্যাকাউন্ট লাগে?", 'না। এই তালিকার গল্প বিনামূল্যে, অ্যাকাউন্ট ছাড়াই পড়া যায়। শুধু ধারাবাহিকের পরের দিকের পর্ব পড়তে বিনামূল্যে সাইন ইন করতে হয়।'],
            $kinds ? ['আর কী কী ধরনের গল্প আছে?', implode(', ', $kinds).'। প্রতিটির আলাদা পাতা আছে।'] : null,
            ['আমি কি নিজের লেখা গল্প পাঠাতে পারি?', 'হ্যাঁ, বিনামূল্যে। "লেখা পাঠান" পাতা থেকে গল্প পাঠান; সম্পাদক পড়ে জানাবেন।'],
        ]));
    }

    public static function forget(): void
    {
        foreach ([null, ...array_keys(Topics::LIST)] as $t) {
            Cache::forget('stories:shelves:v1:'.($t ?? 'all'));
        }
    }
}
