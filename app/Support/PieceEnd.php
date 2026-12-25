<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Section;
use App\Models\User;

/**
 * Part D: what a reader finds when a piece ends (research: a reader who opens a second page is far likelier to come
 * back). Two things, built here and drawn by partials/piece-next and partials/piece-end:
 *   next   the one clear step on: the next episode of a serial, else, for a signed-in reader, the piece they left
 *          unfinished ("যেখানে থেমেছিলেন"). It sits on top of the "পরের লেখা" cards.
 *   box    ONE box in place of three: "আজ হাতপাখায়" (today's piece, today's games), the links into the other doors
 *          (App\Support\CrossLinks: "হাতপাখায় আরও", "আপনিও লিখুন") and one quiet line for a home with children.
 * Only what exists today is linked; a part with nothing to show is left out, and so is the whole box.
 */
final class PieceEnd
{
    /** @return list<array{kind: string, label: string, title: string, url: string, note: ?string}> */
    public static function next(Post $post, ?User $user, ?array $nav): array
    {
        $en = ($post->language ?? 'bn') !== 'bn';
        $rows = [];
        if ($nav && ($n = $nav['next'] ?? null)) {
            $rows[] = ['kind' => 'episode', 'label' => $en ? 'Next episode' : 'পরের পর্ব', 'title' => (string) $n->title, 'url' => $n->url(),
                'note' => $en ? null : Bn::trim((string) $post->serial?->title.($n->episode_no ? ' · পর্ব '.Bn::num((string) $n->episode_no) : ''), ' ·')];
        }
        if ($user && $user->reading_history && ! $post->isKids()) {
            $left = rescue(fn () => ReadingHistory::unfinished($user, 4)->first(fn (Post $p) => $p->id !== $post->id && ($p->language ?? 'bn') === ($post->language ?? 'bn')
                && (! $nav || $p->id !== ($nav['next']->id ?? 0))), null, false);
            if ($left) {
                $rows[] = ['kind' => 'continue', 'label' => $en ? 'Where you stopped' : 'যেখানে থেমেছিলেন', 'title' => (string) $left->title, 'url' => $left->url(),
                    'note' => $en ? null : Bn::num((string) $left->progress).'% পড়া হয়েছে'];
            }
        }

        return $rows;
    }

    /** The children's hub of the ছোটদের door, when the section has something published. */
    public static function kidsHub(): ?string
    {
        $live = rescue(fn () => cache()->remember('xl:kids-section', 600, fn () => (bool) Section::where('slug', Section::KIDS)->where('is_active', true)
            ->whereHas('posts', fn ($q) => $q->where('status', 'published'))->exists()), false, false);

        return $live ? Url::to(Doors::ALL['kids'][2]) : null;
    }

    /**
     * @return array{today: list<array{label: string, url: string, door: string}>, groups: list<array>, kids: ?array{lead: string, link: string, url: string}}|null
     */
    public static function box(Post $post, bool $hasRiddle = false): ?array
    {
        if (($post->language ?? 'bn') !== 'bn' || ! $post->isLive()) {
            return null;
        }
        $hub = self::kidsHub();
        if ($post->isKids()) {   // D101: a children's piece stays short: one line, no box
            return $hub ? ['today' => [], 'groups' => [], 'kids' => ['lead' => 'ছোটদের জন্য আরও:', 'link' => 'ছড়া, বাংলা শেখা আর ছাপার পাতা', 'url' => $hub]] : null;
        }
        $today = [];
        $piece = rescue(fn () => Morning::piece(), null, false);
        if ($piece && $piece->id !== $post->id && ($piece->language ?? 'bn') === 'bn') {
            $today[] = ['label' => 'আজকের লেখা: '.\Illuminate\Support\Str::limit((string) $piece->title, 48), 'url' => $piece->url(), 'door' => Doors::ALL['read'][0]];
        }
        if (! $hasRiddle) {   // the riddle card above already is today's game
            $today[] = ['label' => 'আজকের খেলা: '.implode(', ', HomeToday::games(null)['names']), 'url' => Url::to(Doors::ALL['play'][2]), 'door' => Doors::ALL['play'][0]];
        }
        // the links into the other doors (part B), minus what this box already says itself
        $said = array_filter([...array_column($today, 'url'), $hub]);
        $groups = [];
        foreach (CrossLinks::forPiece($post, true) as $g) {
            $g['links'] = array_values(array_filter($g['links'], fn ($l) => ! in_array($l['url'], $said, true)));
            if ($g['links']) {
                $groups[] = $g;
            }
        }
        $kids = $hub ? ['lead' => 'বাড়িতে ছোটরা আছে?', 'link' => 'ছড়া, বাংলা শেখা আর ছাপার পাতা: ছোটদের হাতপাখা', 'url' => $hub] : null;

        return $today || $groups || $kids ? ['today' => $today, 'groups' => $groups, 'kids' => $kids] : null;
    }
}
