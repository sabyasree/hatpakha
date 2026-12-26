<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * D495: the board page (সেরাদের তালিকা; its top-three block is the সেরাদের মঞ্চ), the recognition side of the খেলাঘর (PLAN 2, A; PLAN 4, point 8). The league (GameScores,
 * GameTitles) is untouched: this only gathers what the page /khela/board/ shows beside it (each game's own week)
 * and gives every winner a page of their own, /khela/bijoyi/{token}/.
 *
 * A winner's page is for a title that was really given: a league title (game_titles: the week's, month's or year's
 * first three) or the first place of one game's finished week. The address carries no name and no e-mail: a number
 * and a signature only. A player who hides their name from the boards has no such page (404).
 */
final class ArcadeStage
{
    /** Rows of a game's week shown on the stage before "আরও". */
    public const SHOW = 3;

    private static function mac(string $body): string
    {
        return substr(hash_hmac('sha256', 'arcade-winner|'.$body, (string) config('app.key')), 0, 20);
    }

    /** The token of a league title (a game_titles row). */
    public static function titleToken(int $titleId): string
    {
        $body = 't'.base_convert((string) $titleId, 10, 36);

        return $body.'-'.self::mac($body);
    }

    /** The token of one game's weekly first place. */
    public static function gameToken(string $slug, string $week, int $userId): string
    {
        $body = 'g'.base_convert((string) $userId, 10, 36).'_'.str_replace('-', '', $week).'_'.$slug;

        return $body.'-'.self::mac($body);
    }

    public static function url(string $token): string
    {
        return Url::to('/khela/bijoyi/'.$token);
    }

    /** The address of a league title's page, by who, what and when; null when there is no such title. */
    public static function titleUrl(int $userId, string $kind, string $period): ?string
    {
        $id = DB::table('game_titles')->where('user_id', $userId)->where('kind', $kind)->where('period', $period)->value('id');

        return $id ? self::url(self::titleToken((int) $id)) : null;
    }

    /**
     * What a winner's page shows, or null when the token is not ours, the title does not exist, or the winner is not
     * to be named (hidden from the boards, kept off by the desk, closed as spam, the site's admin).
     *
     * @return ?array{user_id:int,name:string,title:string,when:string,line:string,place:int,kind:string,game:?array,token:string,first:bool}
     */
    public static function winner(string $token): ?array
    {
        if (strlen($token) > 120 || ! preg_match('/^([tg][a-z0-9_\-]*?)-([a-f0-9]{20})$/', $token, $m) || ! hash_equals(self::mac($m[1]), $m[2])) {
            return null;
        }
        $body = $m[1];
        $n = fn ($x) => Bn::num(number_format((int) $x));
        if ($body[0] === 't') {
            $t = DB::table('game_titles')->where('id', (int) base_convert(substr($body, 1), 36, 10))->first();
            $who = $t ? self::named((int) $t->user_id) : null;
            if (! $who) {
                return null;
            }
            $place = (int) $t->place;
            $name = ['year' => 'বছরের সেরা', 'month' => 'মাসের সেরা', 'week' => 'সপ্তাহের সেরা'][$t->kind] ?? 'সেরা';
            $when = GameTitles::label((string) $t->kind, (string) $t->period);

            return ['user_id' => (int) $t->user_id, 'name' => $who, 'title' => $place === 1 ? $name : $name.' তিনে', 'when' => $t->kind === 'week' ? self::weekOf((string) $t->period) : $when.'-এ',
                'line' => 'সব খেলা মিলিয়ে '.$n($t->points).' পয়েন্ট পেয়ে '.GameTitles::PLACES[$place].' হয়েছেন।', 'place' => $place, 'kind' => (string) $t->kind, 'game' => null,
                'token' => $token, 'first' => $place === 1];
        }
        if (! preg_match('/^g([a-z0-9]+)_(\d{4})(\d{2})(\d{2})_([a-z0-9-]+)$/', $body, $p)) {
            return null;
        }
        $userId = (int) base_convert($p[1], 36, 10);
        $week = $p[2].'-'.$p[3].'-'.$p[4];
        $g = Arcade::find($p[5]);
        // only a week that has ended has a winner
        if (! $g || ! Arcade::hasBoard($g) || $week >= WeeklyQuiz::week() || WeeklyQuiz::week($week) !== $week) {
            return null;
        }
        $first = ArcadeScores::board($g, null, $week, 1, ArcadeScores::rankings($week)[$g['slug']] ?? [])['rows'][0] ?? null;
        if (! $first || $first['user_id'] !== $userId) {
            return null;
        }

        return ['user_id' => $userId, 'name' => $first['name'], 'title' => '“'.$g['bn'].'” খেলায় সপ্তাহের সেরা', 'when' => self::weekOf($week),
            'line' => $g['bn'].' খেলায় '.ArcadeScores::say($g, $first['score']).' নিয়ে প্রথম হয়েছেন।', 'place' => 1, 'kind' => 'game', 'game' => $g, 'token' => $token, 'first' => true];
    }

    /**
     * "১৩–১৯ ডিসেম্বরের সপ্তাহে", as a person writes it on a certificate (till 2026-12-25 it was joined by machine:
     * "১৩ – ১৯ ডিসেম্বর-এর সপ্তাহে"). Each month's own "of" form is written out.
     */
    public static function weekOf(string $week): string
    {
        $of = ['জানুয়ারির', 'ফেব্রুয়ারির', 'মার্চের', 'এপ্রিলের', 'মে মাসের', 'জুনের', 'জুলাইয়ের', 'আগস্টের', 'সেপ্টেম্বরের', 'অক্টোবরের', 'নভেম্বরের', 'ডিসেম্বরের'];
        $a = \Illuminate\Support\Carbon::parse($week, 'Asia/Kolkata');
        $b = $a->copy()->addDays(6);

        return Bn::num((string) $a->day).($a->month === $b->month ? '' : ' '.Bn::MONTHS[$a->month - 1]).'–'.Bn::num((string) $b->day).' '.$of[$b->month - 1].' সপ্তাহে';
    }

    /** The name a board would show for this player, or null when they are not to be named. */
    private static function named(int $userId): ?string
    {
        $u = DB::table('users')->where('id', $userId)->first(['id', 'name', 'role', 'board_hidden', 'game_blocked_at', 'spam_reason']);
        if (! $u || $u->board_hidden || $u->game_blocked_at || $u->spam_reason !== null || $u->role === \App\Enums\Role::Admin->value) {
            return null;
        }

        return (string) (\App\Models\Author::where('user_id', $userId)->whereNotNull('display_name_bn')->value('display_name_bn') ?? $u->name);
    }

    /** Where a winner's own share picture lives (1200×630), once they have opened their page (as a certificate's, D88). */
    public static function picturePath(string $token): string
    {
        return 'media/og/bijoyi-'.substr(hash('sha256', $token), 0, 24).'.jpg';
    }

    public static function pictureUrl(string $token): ?string
    {
        $file = public_path(self::picturePath($token));

        return is_file($file) ? asset(self::picturePath($token)).'?v='.filemtime($file) : null;
    }

    /**
     * "প্রতিটি খেলার সেরা": this week in every game that has a board, shelf by shelf. Children's and two-player games have
     * none. For each game: the first rows, the signed-in player's own line, and last week's first (with the address of
     * their page when it is the player looking). Two cached reads for all the games together (ArcadeScores::rankings).
     *
     * @return array<string, list<array{game:array,board:array,last:?array}>>
     */
    public static function games(?User $me = null): array
    {
        $week = WeeklyQuiz::week();
        $lastWeek = Carbon::parse($week)->subDays(7)->toDateString();
        $now = ArcadeScores::rankings($week);
        $before = ArcadeScores::rankings($lastWeek);
        $out = [];
        foreach (Arcade::shelves() as $group => $list) {
            foreach ($list as $g) {
                if (! Arcade::hasBoard($g)) {
                    continue;
                }
                $last = isset($before[$g['slug']]) ? (ArcadeScores::board($g, null, $lastWeek, 1, $before[$g['slug']])['rows'][0] ?? null) : null;
                if ($last) {
                    $last['url'] = $me && $last['user_id'] === $me->id ? self::url(self::gameToken($g['slug'], $lastWeek, $me->id)) : null;
                }
                $out[$group][] = ['game' => $g, 'board' => ArcadeScores::board($g, $me, $week, ArcadeScores::TOP, $now[$g['slug']] ?? []), 'last' => $last];
            }
            if (isset($out[$group])) {
                // the games with names on them first; an empty board is one line
                usort($out[$group], fn ($a, $b) => [$b['board']['count'] > 0, $a['game']['classic']] <=> [$a['board']['count'] > 0, $b['game']['classic']]);
            }
        }

        return $out;
    }

    /** A signed-in player's places this week: the league and every game they are on. @return list<array{name:string,rank:int,gap:?int,say:string,game:?array}> */
    public static function places(User $me): array
    {
        $out = [];
        $league = GameScores::board('sweek', $me, 0)['mine'];
        if ($league) {
            $out[] = ['name' => 'সব খেলা মিলিয়ে', 'rank' => (int) $league['rank'], 'gap' => $league['gap'], 'say' => Bn::num(number_format($league['points'])).' পয়েন্ট', 'game' => null];
        }
        $all = ArcadeScores::rankings();
        foreach (Arcade::ready() as $g) {
            $mine = isset($all[$g['slug']]) ? ArcadeScores::board($g, $me, null, 0, $all[$g['slug']])['mine'] : null;
            if ($mine) {
                $out[] = ['name' => $g['bn'], 'rank' => (int) $mine['rank'], 'gap' => ArcadeScores::low($g) ? null : $mine['gap'], 'say' => ArcadeScores::say($g, $mine['score']), 'game' => $g];
            }
        }

        return $out;
    }
}
