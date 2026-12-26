<?php

/**
 * D494: কার লেখা? (Who Wrote It?). Built only from the magazine's own published pieces, read from the database when
 * the day's round is made: a title or an opening line, and the reader names the writer. Nothing here is invented.
 *
 * Which pieces may be asked (the weekly পত্রিকার কুইজ's rule, made stricter): published, Bengali, not hidden from
 * search, not written or drafted by the desk, not an editorial, not a serial's episode, with exactly one writer whose
 * byline is a real name and who has not asked to be left out of our social posts. The game shows itself only when
 * there are at least 40 such pieces by at least 8 writers; with fewer it has no page and no tile.
 * The game itself: resources/js/arcade/games/kar-lekha.js.
 */
use App\Models\Author;
use App\Models\Post;
use App\Support\ArcadeDeal;
use Illuminate\Support\Facades\Cache;

$eligible = fn () => Post::published()
    ->whereNull('ai_drafted_at')->where('language', 'bn')->where('noindex', false)->whereNull('serial_id')
    ->whereDoesntHave('section', fn ($s) => $s->where('slug', 'editorial'))
    ->whereDoesntHave('authors', fn ($a) => $a->where('is_desk', true))
    ->has('authors', '=', 1)
    ->whereHas('authors', fn ($a) => $a->where('social_tag_opt_out', false)
        ->where(fn ($n) => $n->where(fn ($b) => $b->whereNotNull('display_name_bn')->where('display_name_bn', '!=', ''))
            ->orWhere(fn ($e) => $e->whereNotNull('display_name')->where('display_name', '!=', '')->where('display_name', 'not like', '%@%'))));

// [piece id => writer id], kept an hour (ids only: Laravel 13 will not take models from the cache, D18)
$pool = function () use ($eligible): array {
    try {
        return Cache::remember('hp.arcade.kar-lekha.pool', 3600, fn () => $eligible()
            ->join('author_post', 'author_post.post_id', '=', 'posts.id')->orderBy('posts.id')->pluck('author_post.author_id', 'posts.id')->all());
    } catch (Throwable) {
        return [];   // no database yet (a fresh install, a build step): the game simply is not there
    }
};
$enough = fn (array $p): bool => count($p) >= 40 && count(array_unique($p)) >= 8;

// the first line a reader would see: plain text, not the title again, never with the writer's name in it
$opening = function (Post $post, string $writer): ?string {
    $text = html_entity_decode(strip_tags(preg_replace('~<(br|/p|/div|/h\d|/li)\b[^>]*>~i', "\n", (string) $post->body_html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    foreach (preg_split('/\R+/u', $text) as $line) {
        $line = trim(preg_replace('/\s+/u', ' ', $line));
        if (mb_strlen($line) < 14 || $line === trim((string) $post->title) || ($writer !== '' && str_contains($line, $writer))) {
            continue;
        }
        if (mb_strlen($line) > 130) {
            $line = rtrim(preg_replace('/\s+\S*$/u', '', mb_substr($line, 0, 130)), " ,;:\u{2014}-").'…';
        }

        return $line;
    }

    return null;
};

$day = function (string $day, string $level) use ($pool, $enough, $opening): array {
    $p = $pool();
    if (! $enough($p)) {
        return ['q' => base64_encode('[]')];
    }
    // five pieces a day per level, dealt through the ledger: a piece asked anywhere rests as long as the list allows
    $ids = ArcadeDeal::daily('kar-lekha', $level, $day, 'question', array_map(fn (int $id) => 'piece:'.$id, array_keys($p)), 5);
    $ids = array_map(fn (string $s) => (int) substr($s, 6), $ids);
    $posts = Post::published()->with(['authors', 'section'])->whereIn('id', $ids)->get()->keyBy('id');
    $names = Author::whereIn('id', array_unique($p))->get()->mapWithKeys(fn ($a) => [$a->id => $a->publicName()])->filter()->all();
    $out = [];
    foreach ($ids as $id) {
        $post = $posts[$id] ?? null;
        $author = $post?->authors->first();
        if (! $post || ! $author || ($names[$author->id] ?? '') === '') {
            continue;   // unpublished or changed since the pool was read: the round is one shorter, never wrong
        }
        $right = $names[$author->id];
        // the other names: writers of other eligible pieces, never a second spelling of the same name
        $others = array_values(array_unique(array_filter($names, fn (string $n, int $aid) => $aid !== $author->id && $n !== $right, ARRAY_FILTER_USE_BOTH)));
        usort($others, fn (string $a, string $b) => strcmp(sha1("$day|$level|$id|$a"), sha1("$day|$level|$id|$b")));
        $options = [...array_slice($others, 0, $level === 'kothin' ? 5 : 3), $right];
        usort($options, fn (string $a, string $b) => strcmp(sha1("$day|$id|o|$a"), sha1("$day|$id|o|$b")));
        $line = $level === 'sohoj' || str_contains((string) $post->title, $right) ? null : $opening($post, $right);
        $title = trim((string) $post->title);
        if ($line === null && str_contains($title, $right)) {
            continue;   // the title names its writer and there is no usable line: not a question
        }
        $out[] = [
            'clue' => $line ?? $title, 'line' => $line !== null, 'options' => $options, 'right' => array_search($right, $options, true),
            'title' => $title, 'kind' => $post->kindLabel(), 'year' => (int) $post->published_at?->format('Y'), 'url' => $post->url(),
        ];
    }

    return ['q' => base64_encode(json_encode($out, JSON_UNESCAPED_UNICODE))];
};

return [
    // no 'ready' key at all while the magazine has too few pieces: the game is then a planned one, like any without a file
    ...($enough($pool()) ? ['ready' => true] : []),
    'fun' => null,   // PLAN 3 (9): the play-tester's mark (1-5) goes here; 4 or more keeps the game live
    // D496: no round in পাঁচমিশালি: a short round would ask today's own questions and give the day away before it is played
    'short' => false,
    'since' => '2026-12-25',
    'how' => [
        'হাতপাখায় প্রকাশিত একটা লেখার শিরোনাম বা প্রথম লাইন দেখানো হবে। নিচের নামগুলো থেকে লেখককে বেছে নিন।',
        'উত্তর দিলেই ঠিক নামটা, লেখার শিরোনাম আর লেখাটা পড়ার লিংক দেখা যাবে। তারপর "পরের প্রশ্ন"।',
        'রোজ পাঁচটা প্রশ্ন, প্রতিটা ঠিক উত্তরে ২০ পয়েন্ট: মোট ১০০।',
        'শেষ করলে একটা তারা, চারটে ঠিক হলে দুটো, পাঁচটাই ঠিক হলে তিনটে। কম্পিউটারে ১ থেকে ৬ বোতামে উত্তর, Enter-এ পরের প্রশ্ন।',
    ],
    'levels' => [
        'sohoj' => 'লেখার শিরোনাম দেখে লেখক চিনুন; চারটে নাম থেকে বাছাই।',
        'majhari' => 'শিরোনাম নেই, শুধু লেখার প্রথম লাইন; চারটে নাম থেকে বাছাই।',
        'kothin' => 'শুধু প্রথম লাইন, আর ছ\'টা নাম থেকে বাছাই।',
    ],
    'qa' => [
        ['প্রশ্নগুলো কোথা থেকে আসে?', 'শুধু হাতপাখায় প্রকাশিত লেখা থেকে: লেখার নিজের শিরোনাম বা প্রথম লাইন, আর লেখকের নিজের নাম। কিছুই বানানো নয়। হাতপাখা ডেস্কের নিজের লেখা, সম্পাদকীয় আর ধারাবাহিকের পর্ব এই খেলায় আসে না।'],
        ['উত্তর না জানলে?', 'আন্দাজ করুন, তারপর লেখাটা পড়ে নিন: প্রতিটা উত্তরের পরে লেখার লিংক থাকে। খেলাটার আসল মজা নতুন লেখক আর নতুন লেখা খুঁজে পাওয়ায়।'],
        ['একই লেখা কি বারবার আসবে?', 'যে লেখা একবার এসেছে, বাকি লেখাগুলো ঘুরে না আসা পর্যন্ত সেটা আর ফেরে না।'],
    ],
    // exact: 5 × 20
    'score' => ['dir' => 'high', 'unit' => ['পয়েন্ট', 'points'], 'max' => 100, 'min_secs' => 5],
    // how many pieces can be asked: the same list for every level
    'pool' => fn (string $level) => count($pool()),
    'pool_kind' => 'question',
    'data' => fn (string $d, string $level) => $day($d, $level),
];
