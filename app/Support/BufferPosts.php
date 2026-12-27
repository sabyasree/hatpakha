<?php

namespace App\Support;

use App\Filament\Pages\Marketing;
use App\Models\AuditLog;
use App\Models\Issue;
use App\Models\Post;
use App\Models\Setting;
use App\Models\SocialPost;
use Illuminate\Support\Facades\Http;

/**
 * Posting to X and LinkedIn through Buffer's free plan (D358; owner, 2026-12-01: "can I use some other free service to
 * post to X", then connected X and LinkedIn to a free Buffer account: "for now use both; once LinkedIn is approved I'll
 * remove it from Buffer and use the direct one"). X charges per post since February 2026; Buffer's free plan includes
 * its API (3 channels, about 1,000 calls a channel a month), and Buffer deals with the networks.
 *
 *   - The key (BUFFER_API_KEY) lives only in ENV_FILE. Each network's channel is found in the Buffer account by itself
 *     (by its service) and remembered with its name, so the desk shows which account it is; BUFFER_X_CHANNEL_ID and
 *     BUFFER_LINKEDIN_CHANNEL_ID can name them instead.
 *   - Each network has its own switch (off until the owner turns it on, D42) and posts one a weekday: X at 18:40, LinkedIn
 *     at 10:42 Kolkata, the same choice as the direct LinkedIn posting (a piece, an issue, a writer, an announcement; no
 *     riddles, games or reels). The text is the Facebook text, cut to fit, with the piece's link last so the network
 *     draws the piece's own card; a post with no link carries its picture.
 *   - D481: LinkedIn alone also gets the day's riddle card on Monday and the day's word card on Wednesday (the choice
 *     and the rules are LinkedInPage's), with the short WhatsApp line, the games link last, and the card as its picture.
 *     X and Pinterest get no games.
 *   - LinkedIn through Buffer marks the post the same way as the direct LinkedIn posting (li_post_id), so nothing is
 *     posted twice, and it stands aside while the direct LinkedIn connection is ready and switched on (D342, D481).
 *   - Only from the live site: staging never posts to the real accounts.
 */
final class BufferPosts
{
    /** service names in Buffer, the post's columns, the owner's switch, the remembered channel, the time and the text limit */
    public const NETWORKS = [
        'x' => ['label' => 'X', 'services' => ['twitter', 'x'], 'id' => 'x_post_id', 'error' => 'x_error', 'auto' => 'x.auto', 'channel' => 'x.buffer_channel', 'at' => '18:40', 'max' => 280],
        'linkedin' => ['label' => 'LinkedIn', 'services' => ['linkedin'], 'id' => 'li_post_id', 'error' => 'li_error', 'auto' => 'linkedin.buffer_auto', 'channel' => 'linkedin.buffer_channel', 'at' => '10:40', 'max' => 2900],
        // D394: a pin always carries the post's picture, goes to the pieces' board, and links to the piece
        'pinterest' => ['label' => 'Pinterest', 'services' => ['pinterest'], 'id' => 'pin_post_id', 'error' => 'pin_error', 'auto' => 'pinterest.buffer_auto', 'channel' => 'pinterest.buffer_channel', 'at' => '20:40', 'max' => 500],
    ];

    private const API = 'https://api.buffer.com';

    /** X shortens every link to this many characters; Bengali letters count as one each. */
    private const LINK = 23;

    public static function configured(): bool
    {
        return filled(config('services.buffer.key'));
    }

    private static function net(string $net): array
    {
        return self::NETWORKS[$net] ?? throw new \InvalidArgumentException('Unknown network '.$net);
    }

    /**
     * Is this network served through Buffer at all? LinkedIn not while the direct connection is ready and its switch is
     * on (D481: with the direct switch off, Buffer used to stand aside too, and nothing went by either way).
     */
    public static function serves(string $net): bool
    {
        return self::configured() && isset(self::NETWORKS[$net]) && ! ($net === 'linkedin' && LinkedInPage::ready() && LinkedInPage::auto());
    }

    /** D481: today's game card, which LinkedIn alone gets. */
    private static function game(SocialPost $s, string $net): bool
    {
        return $net === 'linkedin' && LinkedInPage::gameToday($s);
    }

    public static function auto(string $net): bool
    {
        $v = Setting::get(self::net($net)['auto']);

        return $net === 'pinterest' ? $v !== '0' : $v === '1';   // D394: the owner asked for pins, so they start on
    }

    public static function toggle(string $net): bool
    {
        $on = ! self::auto($net);
        Setting::put(self::net($net)['auto'], $on ? '1' : '0');

        return $on;
    }

    /** @return array<string, mixed>|null the GraphQL "data", or null (the reason is in $why) */
    private static function call(string $query, array $variables = [], ?string &$why = null): ?array
    {
        $res = rescue(fn () => Http::withToken((string) config('services.buffer.key'))->acceptJson()->timeout(30)
            ->post(self::API, array_filter(['query' => $query, 'variables' => $variables ?: null])), null, false);
        if (! $res) {
            $why = 'no connection';

            return null;
        }
        if ($res->status() === 429) {
            $why = 'Buffer: too many requests today';

            return null;
        }
        if ($err = $res->json('errors.0.message')) {
            $why = 'Buffer: '.mb_substr((string) $err, 0, 250);

            return null;
        }
        if (! $res->successful()) {
            $why = 'Buffer: HTTP '.$res->status();

            return null;
        }

        return (array) $res->json('data');
    }

    /** The network's channel in the Buffer account: named in ENV_FILE, remembered, or looked up once. @return array{id: string, name: string}|null */
    public static function channel(string $net, ?string &$why = null): ?array
    {
        $n = self::net($net);
        if (filled($id = config('services.buffer.'.$net.'_channel'))) {
            return ['id' => (string) $id, 'name' => ''];
        }
        $kept = json_decode((string) Setting::get($n['channel']), true);
        if (is_array($kept) && filled($kept['id'] ?? null)) {
            return ['id' => (string) $kept['id'], 'name' => (string) ($kept['name'] ?? '')];
        }
        $orgs = self::call('query { account { organizations { id } } }', [], $why);
        foreach ((array) ($orgs['account']['organizations'] ?? []) as $org) {
            $org = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($org['id'] ?? ''));   // written into the query, so only safe letters
            if ($org === '') {
                continue;
            }
            $data = self::call('query { channels(input: { organizationId: "'.$org.'" }) { id name displayName service } }', [], $why);
            foreach ((array) ($data['channels'] ?? []) as $c) {
                if (in_array(strtolower((string) ($c['service'] ?? '')), $n['services'], true) && filled($c['id'] ?? null)) {
                    $found = ['id' => (string) $c['id'], 'name' => (string) ($c['displayName'] ?? $c['name'] ?? '')];
                    Setting::put($n['channel'], (string) json_encode($found, JSON_UNESCAPED_UNICODE));

                    return $found;
                }
            }
        }
        $why ??= __('Buffer-এ :network যুক্ত নেই', ['network' => $n['label']]);

        return null;
    }

    /**
     * D394: a Pinterest board of the channel, found by the last part of its address (…/hatpakha/free-printable/) or its
     * name. With $want blank, the first board that is not $not (the pieces go to a board other than the printables').
     * D532: Buffer keeps its own copy of the list and can leave out a board that is on Pinterest; one of our own boards is
     * then named by its number, and $missing says that Buffer's list lacked it.
     */
    public static function board(string $channel, string $want, ?string &$why = null, string $not = '', ?string &$missing = null): ?string
    {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', $channel);   // written into the query, so only safe letters
        $data = self::call('query { channel(input: { id: "'.$id.'" }) { metadata { ... on PinterestMetadata { boards { serviceId name url } } } } }', [], $why);
        $boards = (array) ($data['channel']['metadata']['boards'] ?? []);
        $key = fn (array $b) => strtolower(basename(rtrim(parse_url((string) ($b['url'] ?? ''), PHP_URL_PATH) ?: '', '/')));
        $is = fn (array $b, string $w) => $w !== '' && ($key($b) === strtolower($w) || strcasecmp((string) ($b['name'] ?? ''), $w) === 0);
        foreach ($boards as $b) {
            if (filled($b['serviceId'] ?? null) && ($want !== '' ? $is($b, $want) : ! $is($b, $not))) {
                return (string) $b['serviceId'];
            }
        }
        if ($data !== null) {   // Buffer answered: the board is not there (otherwise $why already says why)
            $names = implode(', ', array_filter(array_map(fn (array $b) => trim((string) ($b['name'] ?? '')) ?: $key($b), $boards))) ?: __('একটিও না');
            if ($known = $want !== '' ? (config('services.buffer.pinterest_board_ids')[strtolower($want)] ?? null) : null) {
                $missing = __('Buffer-এর তালিকায় “:board” বোর্ড নেই (Buffer যা দেখছে: :names)। পিন তবু বোর্ডের নম্বর ধরে পাঠানো হচ্ছে; না পৌঁছালে Buffer → Channels → Pinterest → Reconnect', ['board' => $want, 'names' => $names]);

                return (string) $known;
            }
            $why = $want !== '' ? __('Buffer-এর তালিকায় “:board” বোর্ড নেই (Buffer যা দেখছে: :names)। Buffer → Channels → Pinterest → Reconnect', ['board' => $want, 'names' => $names]) : __('লেখার পিনের জন্য Pinterest-এ আরেকটি বোর্ড বানান');
        }

        return null;
    }

    /** D528: how the channel stands in Buffer. @return array<string, mixed>|null */
    public static function channelState(string $channel, ?string &$why = null): ?array
    {
        $id = preg_replace('/[^A-Za-z0-9_-]/', '', $channel);
        $data = self::call('query { channel(input: { id: "'.$id.'" }) { organizationId isDisconnected isLocked isQueuePaused } }', [], $why);

        return is_array($data['channel'] ?? null) ? $data['channel'] : null;
    }

    /** D528: the channel's last posts and what became of them, newest first. @return list<array{status: string, at: ?string, text: string, error: ?string, link: ?string}>|null */
    public static function recent(string $org, string $channel, ?string &$why = null, int $n = 10): ?array
    {
        $safe = fn (string $v) => preg_replace('/[^A-Za-z0-9_-]/', '', $v);
        $data = self::call('query { posts(first: '.$n.', input: { organizationId: "'.$safe($org).'", filter: { channelIds: ["'.$safe($channel).'"] }, sort: [{ field: createdAt, direction: desc }] }) { edges { node { status dueAt text externalLink error { message } } } } }', [], $why);
        if (! isset($data['posts'])) {
            return null;
        }

        return array_values(array_map(fn ($e) => [
            'status' => (string) ($e['node']['status'] ?? ''),
            'at' => $e['node']['dueAt'] ?? null,
            'text' => (string) ($e['node']['text'] ?? ''),
            'error' => filled($e['node']['error']['message'] ?? null) ? mb_substr((string) $e['node']['error']['message'], 0, 250) : null,
            'link' => $e['node']['externalLink'] ?? null,
        ], (array) ($data['posts']['edges'] ?? [])));
    }

    /** D394: a pin (picture, title, description, link) on a board, two minutes from now. @return array{0: bool, 1: string} */
    public static function createPin(string $channel, string $board, string $title, string $text, string $link, string $picture): array
    {
        $why = null;
        $input = ['text' => $text, 'channelId' => $channel, 'schedulingType' => 'automatic', 'mode' => 'customScheduled',
            'dueAt' => now()->addMinutes(2)->utc()->format('Y-m-d\TH:i:s.v\Z'), 'assets' => [['image' => ['url' => $picture]]],
            'metadata' => ['pinterest' => ['title' => $title, 'url' => $link, 'boardServiceId' => $board]]];
        $data = self::call('mutation Post($input: CreatePostInput!) { createPost(input: $input) { ... on PostActionSuccess { post { id } } ... on MutationError { message } } }', ['input' => $input], $why);
        $id = $data['createPost']['post']['id'] ?? null;

        return $id ? [true, (string) $id] : [false, (string) ($data['createPost']['message'] ?? $why ?? 'Buffer: no answer')];
    }

    /** May this one go to the network? null = yes, else why not. */
    public static function postable(SocialPost $s, string $net): ?string
    {
        $n = self::net($net);
        if ($s->{$n['id']}) {
            return __('আগেই :network-এ পোস্ট হয়েছে', ['network' => $n['label']]);
        }
        $game = self::game($s, $net);
        if (! ($game || in_array($s->kind, LinkedInPage::KINDS, true)) || $s->format === 'reel') {
            return __('এই ধরনের পোস্ট :network-এ যায় না', ['network' => $n['label']]);
        }
        if (blank($s->texts[$game ? 'whatsapp' : 'facebook'] ?? null)) {
            return __('পোস্টের লেখা নেই');
        }
        $subject = $s->subject;
        if ($s->subject_type && ! $subject) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');
        }
        if (($subject instanceof Post && ! $subject->isLive()) || ($subject instanceof Issue && $subject->status !== 'published')) {
            return __('লেখা বা সংখ্যাটি এখনও প্রকাশিত নয়');
        }

        return null;
    }

    /** Which post goes next: the oldest of the last week's that has not gone to this network and has not failed there (LinkedIn on a game day: today's game card, D481). */
    public static function next(string $net): ?SocialPost
    {
        $n = self::net($net);
        if ($net === 'linkedin' && ($game = LinkedInPage::todaysGame())) {
            return $game;
        }

        return SocialPost::with('subject')->whereIn('kind', LinkedInPage::KINDS)->whereIn('status', ['ready', 'posted'])
            ->whereNull($n['id'])->whereNull($n['error'])->where('created_at', '>=', now()->subDays(7))
            ->oldest()->limit(30)->get()->first(fn (SocialPost $s) => self::postable($s, $net) === null);
    }

    /** At the network's time on weekdays, when its switch is on: one post. */
    public static function autoPost(string $net): ?SocialPost
    {
        if (! self::serves($net) || ! MailGuard::live() || ! self::auto($net)) {
            return null;
        }
        $s = self::next($net);

        return $s && self::publish($s, $net)[0] ? $s : null;
    }

    /**
     * The text for the network: the Facebook text without its link, cut at a sentence or word to fit, then the tagged
     * link last (the network draws the piece's card from it). @return array{0: string, 1: bool} [text, carries a picture]
     */
    public static function text(SocialPost $s, string $net): array
    {
        $n = self::net($net);
        $text = trim((string) $s->texts[self::game($s, $net) ? 'whatsapp' : 'facebook']);
        $subject = $s->subject;
        $link = ($subject instanceof Post || $subject instanceof Issue || filled($s->texts['link'] ?? null)) ? Marketing::link($s) : null;
        if ($link) {
            $text = trim((string) preg_replace('/\s*'.preg_quote($link, '/').'\S*/u', '', $text));
        }
        $text = ShareTags::without($text);   // D520: the magazine's two tags are kept whole: taken out before the cut, put back after it
        $tagged = $link ? MarketingAnalyst::tag($link, $s, $net) : null;
        $room = $n['max'] - ($tagged ? ($net === 'x' ? self::LINK : mb_strlen($tagged)) + 2 : 0) - mb_strlen(ShareTags::line()) - 2;
        if ($net === 'x' && ($tags = SocialTags::line($s, 'x')) !== '') {   // D401: the writers' @names, kept whole
            $room -= mb_strlen($tags) + 2;
        }
        if (mb_strlen($text) > $room) {
            $cut = mb_substr($text, 0, $room - 1);
            $at = max((int) mb_strrpos($cut, '।'), (int) mb_strrpos($cut, '?'), (int) mb_strrpos($cut, '!'), (int) mb_strrpos($cut, "\n"));
            $text = $at > $room / 2 ? rtrim(mb_substr($cut, 0, $at + 1)) : rtrim((string) preg_replace('/\s+\S*$/u', '', $cut)).'…';
        }

        if ($net === 'x') {
            $text = SocialTags::add($text, $s, 'x');
        }
        $text = ShareTags::ensure($text);

        return [$tagged ? $text."\n\n".$tagged : $text, $tagged === null];
    }

    /** @return array{0: bool, 1: string} [posted, Buffer's post id or the reason] */
    public static function publish(SocialPost $s, string $net, ?int $by = null): array
    {
        $n = self::net($net);
        if (! self::configured()) {
            return [false, __('Buffer-এর চাবি দেওয়া নেই')];
        }
        if (! self::serves($net)) {
            return [false, __('LinkedIn এখন সরাসরি যুক্ত: Buffer দিয়ে আর যায় না')];
        }
        if (! MailGuard::live()) {
            return [false, __('শুধু আসল সাইট থেকে :network-এ পোস্ট হয়', ['network' => $n['label']])];
        }
        if ($why = self::postable($s, $net)) {
            return [false, $why];
        }
        $why = null;
        if (! ($channel = self::channel($net, $why))) {
            return [false, (string) $why];
        }

        [$text, $withPicture] = self::text($s, $net);
        // a post with a link leaves its picture to the network's own card, but a game card is the post (D481)
        $picture = $withPicture || $net === 'pinterest' || self::game($s, $net) ? InstagramPage::picture($s) : null;
        $meta = null;
        if ($net === 'pinterest') {
            if (! $picture) {
                $why = __('পিনের জন্য ছবি নেই');
                $s->forceFill([$n['error'] => $why])->save();

                return [false, $why];
            }
            if (! ($board = self::board($channel['id'], (string) config('services.buffer.pinterest_pieces_board'), $why, (string) config('services.buffer.pinterest_board')))) {
                return [false, (string) $why];   // not marked as failed: it can go once the board is made
            }
            $subject = $s->subject;
            $link = ($subject instanceof Post || $subject instanceof Issue || filled($s->texts['link'] ?? null)) ? MarketingAnalyst::tag(Marketing::link($s), $s, $net) : null;
            $meta = ['pinterest' => array_filter(['title' => mb_substr((string) $s->title, 0, 100), 'url' => $link, 'boardServiceId' => $board])];
        }
        $input = array_filter([
            'text' => $text,
            'channelId' => $channel['id'],
            'schedulingType' => 'automatic',
            'mode' => 'customScheduled',
            'dueAt' => now()->addMinutes(2)->utc()->format('Y-m-d\TH:i:s.v\Z'),
            'assets' => $picture ? [['image' => ['url' => $picture]]] : null,
            'metadata' => $meta,
        ], fn ($v) => $v !== null);
        $data = self::call('mutation Post($input: CreatePostInput!) { createPost(input: $input) { ... on PostActionSuccess { post { id } } ... on MutationError { message } } }', ['input' => $input], $why);
        $id = $data['createPost']['post']['id'] ?? null;
        if (! $id) {
            $why = (string) ($data['createPost']['message'] ?? $why ?? 'Buffer: no answer');
            $s->forceFill([$n['error'] => mb_substr($why, 0, 300)])->save();
            AuditLog::record('marketing.buffer_failed', null, ['social_post' => $s->id, 'network' => $net, 'error' => $why]);

            return [false, $why];
        }
        // LinkedIn: kept as "buffer:<id>" so the desk knows it went through Buffer (no LinkedIn address to link to)
        $s->forceFill([$n['id'] => ($net === 'linkedin' ? 'buffer:' : '').$id, $n['error'] => null])->save();
        AuditLog::record('marketing.buffer', null, ['social_post' => $s->id, 'network' => $net, 'buffer' => (string) $id, 'by' => $by]);

        return [true, (string) $id];
    }
}
