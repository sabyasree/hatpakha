<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * D528: did the pins really reach Pinterest? (owner, 2026-12-27: "nothing is posted on pinterest"). Buffer taking a pin
 * (BufferPosts::createPin) is not the same as Pinterest showing it: Buffer sends it two minutes later, and a refusal is
 * written only on the post in Buffer. This asks Buffer: is the channel connected, are the two boards there, and what
 * became of the last pins. Runs after each day's printable and piece, and from the button in /desk → মার্কেটিং.
 */
final class PinterestCheck
{
    public const RESULT = 'pinterest.check';

    /** A printable Buffer could not deliver is tried again after this many days, not after the usual 45. */
    public const RETRY_DAYS = 7;

    /** @return array{at: string, ok: bool, problems: list<string>, pins: list<array{status: string, at: ?string, text: string, error: ?string, link: ?string}>}|null */
    public static function last(): ?array
    {
        $r = json_decode((string) Setting::get(self::RESULT), true);

        return is_array($r) && isset($r['at'], $r['problems'], $r['pins']) ? $r : null;
    }

    /** By itself, on the live site only. */
    public static function auto(): void
    {
        if (BufferPosts::configured() && MailGuard::live() && (PinterestPrintables::auto() || BufferPosts::auto('pinterest'))) {
            self::run();
        }
    }

    /** @return array{at: string, ok: bool, problems: list<string>, pins: list<array<string, mixed>>} */
    public static function run(): array
    {
        [$problems, $pins] = self::ask();
        $r = ['at' => now()->toIso8601String(), 'ok' => $problems === [], 'problems' => $problems, 'pins' => $pins];
        Setting::put(self::RESULT, (string) json_encode($r, JSON_UNESCAPED_UNICODE));
        if ($problems) {
            AuditLog::record('marketing.pinterest_check', null, ['problems' => $problems]);
        }

        return $r;
    }

    /** @return array{0: list<string>, 1: list<array<string, mixed>>} */
    private static function ask(): array
    {
        if (! BufferPosts::configured()) {
            return [[__('Buffer-এর চাবি দেওয়া নেই')], []];
        }
        $why = null;
        if (! ($channel = BufferPosts::channel('pinterest', $why))) {
            return [[(string) $why], []];
        }
        $state = BufferPosts::channelState($channel['id'], $why);
        if ($state === null) {
            return [[(string) ($why ?? 'Buffer: no answer')], []];
        }
        $problems = [];
        if ($state['isDisconnected'] ?? false) {
            $problems[] = __('Buffer-এ Pinterest-এর সংযোগ কেটে গেছে: Buffer → Channels → Pinterest → Reconnect');
        }
        if ($state['isLocked'] ?? false) {
            $problems[] = __('Buffer Pinterest চ্যানেলটি আটকে রেখেছে (ফ্রি প্ল্যানে যত চ্যানেল চলে তার বেশি আছে): Buffer → Channels');
        }
        if ($state['isQueuePaused'] ?? false) {
            $problems[] = __('Buffer-এ Pinterest-এর পোস্ট থামানো আছে (Paused): Buffer → Pinterest → Resume');
        }
        $printables = (string) config('services.buffer.pinterest_board');
        foreach ([[$printables, ''], [(string) config('services.buffer.pinterest_pieces_board'), $printables]] as [$want, $not]) {
            $why = $missing = null;
            if (! BufferPosts::board($channel['id'], $want, $why, $not, $missing)) {
                $problems[] = (string) $why;
            } elseif ($missing) {
                $problems[] = $missing;
            }
        }
        $why = null;
        $pins = BufferPosts::recent((string) ($state['organizationId'] ?? ''), $channel['id'], $why);
        if ($pins === null) {
            return [array_values(array_unique([...$problems, (string) ($why ?? 'Buffer: no answer')])), []];
        }
        if ($pins === []) {
            $problems[] = __('Buffer-এ সাইটের পাঠানো একটিও পিন নেই');
        }
        foreach ($pins as $p) {
            if ($p['status'] === 'error') {
                self::again($p['text']);
            }
        }
        if ($bad = collect($pins)->firstWhere('status', 'error')) {
            $problems[] = __('Pinterest পিন নেয়নি').': '.($bad['error'] ?: '?');
        }
        $stuck = collect($pins)->first(fn ($p) => $p['status'] !== 'sent' && $p['status'] !== 'error' && $p['at'] && Carbon::parse($p['at'])->lt(now()->subHour()));
        if ($stuck) {
            $problems[] = __('একটি পিন সময় পেরিয়েও Buffer-এ আটকে আছে').' ('.$stuck['status'].')';
        }

        return [array_values(array_unique($problems)), array_map(fn ($p) => ['text' => self::name($p['text'])] + $p, $pins)];
    }

    /** The first line of a pin's text, or the page its link names. */
    private static function name(string $text): string
    {
        return self::key($text) ?? mb_substr(trim((string) strtok($text, "\n")), 0, 80);
    }

    private static function key(string $text): ?string
    {
        return str_contains($text, 'utm_campaign=printables') && preg_match('~utm_content=([A-Za-z0-9%/-]+)~', $text, $m) ? rawurldecode($m[1]) : null;
    }

    /** A printable that did not arrive is not "pinned": it comes round again in a week, after those never pinned. */
    private static function again(string $text): void
    {
        $key = self::key($text);
        $log = PinterestPrintables::log();
        $soon = now('America/New_York')->subDays(PinterestPrintables::GAP_DAYS - self::RETRY_DAYS)->toDateString();
        if ($key !== null && isset($log[$key]) && $log[$key] > $soon) {
            Setting::put(PinterestPrintables::LOG, (string) json_encode([$key => $soon] + $log));
        }
    }
}
