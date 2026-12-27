<?php

namespace App\Ai;

use App\Models\AuditLog;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\Review;
use App\Support\Slug;
use Carbon\CarbonInterface;

/**
 * The AI editor's prepared work for one piece (D42), applied only when the owner approves.
 * Copy-edits go through CopyEdit (exact find → replace, server-checked); metadata fills tags,
 * teaser and Google fields. Word-level edits need the writer's OK first ("confirm" status).
 */
final class EditorPackage
{
    /** The latest finished report for a piece, or null. */
    public static function report(Post $post): ?array
    {
        $r = $post->latestAiReview;

        return $r && $r->status === 'done' && is_array($r->report) ? $r->report : null;
    }

    /** @return array<int,array{original:string,replacement:string,kind:string}> */
    public static function edits(Post $post): array
    {
        // The proofreader's careful pass first (D50), then anything extra the editor noticed.
        $all = array_merge((array) ($post->proof['edits'] ?? []), (array) (self::report($post)['edits'] ?? []));
        $seen = [];

        // D210: a fix the owner took back is never offered or put in again.
        $seen = array_fill_keys(self::$takenBack[$post->id] ??= \App\Models\PostVersion::where('post_id', $post->id)->where('kind', 'reverted')->get()
            ->map(fn ($v) => ($v->changes[0]['original'] ?? '').'→'.($v->changes[0]['replacement'] ?? ''))->all(), true);

        return array_values(array_filter($all, function ($e) use (&$seen) {
            $k = ($e['original'] ?? '').'→'.($e['replacement'] ?? '');

            return isset($seen[$k]) ? false : ($seen[$k] = true);
        }));
    }

    /** Forget what was remembered for one request (the tests reuse piece numbers). */
    public static function forget(): void
    {
        self::$takenBack = [];
        self::$open = [];
    }

    /** @var array<int, list<string>> "ভুল→ঠিক" keys of fixes taken back, per piece (one request) */
    private static array $takenBack = [];

    /**
     * D210 (owner: "what the AI is changing is not in the change history of the piece. Also need a revert option for
     * a specific change"): take one fix back. The corrected words are found in the piece as it stands now and put back
     * as the writer wrote them; the fix is remembered as taken back, so it is not offered or put in again.
     */
    public static function revertFix(Post $post, \App\Models\PostVersion $version, int $index): bool
    {
        $pair = $version->post_id === $post->id && $version->kind === 'ai_fix' ? ($version->changes[$index] ?? null) : null;
        if (! $pair || ! empty($pair['reverted'])) {
            return false;
        }
        $result = CopyEdit::apply((string) $post->body_html, [['original' => $pair['replacement'], 'replacement' => $pair['original'], 'kind' => 'typo']]);
        if (! $result['applied']) {
            return false;   // the words were changed again since; nothing to put back
        }
        self::history($post, fn () => $post->forceFill([
            'body_html' => $result['html'],
            'review_fixes' => array_values(array_filter((array) $post->review_fixes, fn ($e) => ($e['original'] ?? '') !== $pair['original'] || ($e['replacement'] ?? '') !== $pair['replacement'])) ?: null,
        ])->save(), 'reverted', [['original' => $pair['original'], 'replacement' => $pair['replacement'], 'of' => $version->id]]);
        $changes = $version->changes;
        $changes[$index]['reverted'] = true;
        $version->forceFill(['changes' => $changes])->save();
        unset(self::$takenBack[$post->id]);
        self::$open = [];
        AuditLog::record('post.fix_reverted', $post, ['original' => $pair['original'], 'replacement' => $pair['replacement']]);

        return true;
    }

    /** Run a change to the words and write it into the piece's history (with the text from before, the first time). */
    private static function history(Post $post, \Closure $change, string $kind, array $changes): void
    {
        [$oldTitle, $oldBody] = [(string) $post->title, (string) $post->body_html];
        Post::$ownHistory = true;
        try {
            $change();
        } finally {
            Post::$ownHistory = false;
        }
        rescue(function () use ($post, $oldTitle, $oldBody, $kind, $changes) {
            if (! \App\Models\PostVersion::where('post_id', $post->id)->exists()) {
                \App\Models\PostVersion::create(['post_id' => $post->id, 'kind' => 'before', 'title' => $oldTitle, 'body_html' => $oldBody,
                    'user_id' => $post->submitted_by, 'created_at' => $post->submitted_at ?? $post->created_at ?? now()]);
            }
            \App\Models\PostVersion::snap($post, $kind, null, auth()->id())->forceFill(['changes' => $changes])->save();
        }, null, true);
    }

    /** Checkbox labels for the approve dialog, e.g. "করিনা → করি না · বানান". */
    public static function editOptions(Post $post): array
    {
        $out = [];
        foreach (self::edits($post) as $i => $e) {
            $out[$i] = $e['original'].' → '.$e['replacement'].' · '.__(CopyEdit::LABELS[$e['kind']] ?? $e['kind']);
        }

        return $out;
    }

    /** By default only edits that never change the writer's words are ticked. */
    public static function safeIndexes(Post $post): array
    {
        return array_keys(array_filter(self::edits($post), fn ($e) => in_array($e['kind'], CopyEdit::SAFE, true)));
    }

    /**
     * The owner's one-click approval of the package.
     *
     * @param array<int,int|string> $chosen indexes of the edits the owner kept
     * @return string "published" or "confirm" (waiting for the writer)
     */
    public static function approve(Post $post, User $owner, CarbonInterface $at, ?string $slug, ?string $note, array $chosen, bool $metadata, bool $applyTitleFix = false): string
    {
        $edits = self::edits($post);
        $chosen = array_values(array_intersect(array_map('intval', $chosen), array_keys($edits)));
        $safe = array_values(array_filter($chosen, fn ($i) => $edits[$i]['kind'] !== 'word'));
        $word = array_values(array_filter($chosen, fn ($i) => $edits[$i]['kind'] === 'word'));

        self::rememberFixes($post, self::applyEdits($post, array_intersect_key($edits, array_flip($safe))));
        if ($titleFix = ($post->proof['title_fix'] ?? '')) {
            if ($applyTitleFix) {
                $post->forceFill(['title' => $titleFix])->save();
            }
        }
        if ($metadata && ($r = self::report($post))) {
            self::applyMetadata($post, $r);
        }

        // Word changes: the writer sees them first (owner's rule, D42). No account (old WordPress piece) = owner decides.
        if ($word && $post->submittedBy) {
            $post->forceFill([
                'status' => 'confirm',
                'pending_edits' => ['edits' => array_values(array_intersect_key($edits, array_flip($word))), 'at' => $at->toIso8601String(), 'slug' => $slug, 'note' => $note, 'by' => $owner->id],
                'review_note' => $note, 'reviewed_at' => now(), 'reviewed_by' => $owner->id,
            ])->save();
            AuditLog::record('submission.confirm_requested', $post, ['by' => $owner->id, 'edits' => count($word)]);
            $post->submittedBy->notify(new \App\Notifications\SubmissionDecision($post, 'confirm'));

            return 'confirm';
        }
        self::applyEdits($post, array_intersect_key($edits, array_flip($word)));
        Review::approve($post, $owner, $at, $slug, $note);

        return 'published';
    }

    /**
     * Before a piece goes back to its writer ("বদল চাই"): put in the small fixes the editor ticked, so the writer
     * revises the corrected text. Never a word change (those need the writer's OK, D42).
     *
     * @param array<int,int|string> $chosen
     */
    public static function applySafeEdits(Post $post, array $chosen): int
    {
        $edits = self::edits($post);
        $keep = array_intersect(array_map('intval', $chosen), self::safeIndexes($post));
        $applied = self::applyEdits($post, array_intersect_key($edits, array_flip($keep)));
        self::rememberFixes($post, $applied);

        return count($applied);
    }

    /** The writer accepts the word changes: apply them and publish as the owner decided. */
    public static function writerAccepts(Post $post): void
    {
        $p = (array) $post->pending_edits;
        self::applyEdits($post, (array) ($p['edits'] ?? []));
        $owner = User::find($p['by'] ?? null) ?? $post->reviewedBy ?? User::where('role', 'admin')->firstOrFail();
        $at = \Illuminate\Support\Carbon::parse($p['at'] ?? now());
        $post->forceFill(['pending_edits' => null])->save();
        // D272 (audit): a planned day that has passed meanwhile moves to the next right day: a serial's next Saturday,
        // the ফিরে আসা issue's day while it is ahead, else now
        if ($at->isPast()) {
            $at = $post->serial ? $post->serial->nextEpisodeAt($post->id) : (\App\Support\WriterInvites::forIssue($post) ? \App\Support\WriterInvites::issueAt() : now());
        }
        Review::approve($post, $owner, $at, $p['slug'] ?? null, $p['note'] ?? null);
    }

    /** How an objection is written in review_note; the desk's আজকের কাজ shows these first (D256). */
    public const OBJECTED = 'লেখকের আপত্তি: ';

    /**
     * D272 (audit): the writer has not answered about the word changes. The editor publishes it as the writer sent it
     * (only the small fixes already in it), on the planned day or the next right one. The word changes are dropped.
     */
    public static function publishWithoutWords(Post $post, User $editor): void
    {
        abort_unless($post->status === 'confirm', 422);
        $p = (array) $post->pending_edits;
        $at = \Illuminate\Support\Carbon::parse($p['at'] ?? now());
        if ($at->isPast()) {
            $at = $post->serial ? $post->serial->nextEpisodeAt($post->id) : (\App\Support\WriterInvites::forIssue($post) ? \App\Support\WriterInvites::issueAt() : now());
        }
        $post->forceFill(['pending_edits' => null])->save();
        Review::approve($post, $editor, $at, $p['slug'] ?? null, $p['note'] ?? null);
        AuditLog::record('submission.published_without_words', $post, ['by' => $editor->id]);
    }

    /** The writer objects: back to the owner's queue with the writer's words; nothing changed. */
    public static function writerObjects(Post $post, string $reason): void
    {
        $post->forceFill(['status' => 'pending', 'pending_edits' => null, 'review_note' => self::OBJECTED.$reason])->save();
        AuditLog::record('submission.writer_objected', $post);
    }

    /** @return list<array> the edits that were found and put in */
    public static function applyEdits(Post $post, array $edits): array
    {
        if (! $edits) {
            return [];
        }
        $edits = array_values($edits);
        $result = CopyEdit::apply((string) $post->body_html, $edits);
        if ($result['applied']) {
            // sanitised + tidied on save; each fix is kept in the piece's history, so one can be taken back (D210)
            self::history($post, fn () => $post->forceFill(['body_html' => $result['html']])->save(), 'ai_fix',
                array_values(array_map(fn ($e) => ['original' => (string) $e['original'], 'replacement' => (string) $e['replacement'], 'kind' => (string) ($e['kind'] ?? '')], array_intersect_key($edits, array_flip($result['applied'])))));
        }
        AuditLog::record('post.copyedits_applied', $post, ['applied' => count($result['applied']), 'not_found' => count($result['missing'])]);

        return array_values(array_intersect_key($edits, array_flip($result['applied'])));
    }

    /** Remember the small fixes, so the writer's e-mail and page can list them (D160). */
    private static function rememberFixes(Post $post, array $applied): void
    {
        // Fixes the editor already put in by hand this round (D192) are listed together with these, once.
        $earlier = array_values(array_filter((array) $post->review_fixes, fn ($e) => ! empty($e['desk'])));
        $all = [];
        foreach (array_merge($earlier, $applied) as $e) {
            $all[$e['original'].'→'.$e['replacement']] = ['original' => $e['original'], 'replacement' => $e['replacement']];
        }
        $post->forceFill(['review_fixes' => $all ? array_values($all) : null])->save();
    }

    /**
     * D192 (owner, 2026-11-14: "how to apply the corrections as an admin, without sending back to the writer?"): the
     * small fixes that are still waiting, i.e. whose words are still in the piece. Spelling, punctuation, spacing and
     * typos only; a change of the writer's words is never put in from here.
     *
     * @return array<int, string> index => "ভুল → ঠিক · কী ধরনের"
     */
    public static function waitingFixes(Post $post): array
    {
        return array_intersect_key(self::openOptions($post), array_flip(self::safeIndexes($post)));
    }

    /** @var array<string, list<int>> which corrections can still go in, per text (one request) */
    private static array $open = [];

    /**
     * The corrections that are still to do: those whose words are still in the piece, tried exactly the way they are
     * applied. One already put in (by "সংশোধন বসান", or by hand) is no longer offered anywhere: not in "মনোনীত", not in
     * "বদল চাই" (owner, 2026-11-14: "I already added the corrections; on approve the same corrections show again").
     *
     * @return list<int> indexes into edits()
     */
    public static function openIndexes(Post $post): array
    {
        $edits = self::edits($post);
        $key = $post->id.':'.md5((string) $post->body_html).':'.count($edits);

        $text = html_entity_decode(strip_tags((string) $post->body_html));

        return self::$open[$key] ??= array_values(array_filter(array_keys($edits), function ($i) use ($edits, $post, $text) {
            [$from, $to] = [(string) $edits[$i]['original'], (string) $edits[$i]['replacement']];
            // A fix that only adds to the words ("জুড়ে" → "জুড়ে।") still "finds" them after it went in. It is done when
            // every place the old words stand is already the corrected one (D210: it was being put in again and again).
            if ($from !== '' && str_contains($to, $from) && mb_substr_count($text, $to) > 0 && mb_substr_count($text, $to) >= mb_substr_count($text, $from)) {
                return false;
            }

            return CopyEdit::apply((string) $post->body_html, [$edits[$i]])['applied'] !== [];
        }));
    }

    /** @return array<int, string> index => "ভুল → ঠিক · কী ধরনের", only those still to do */
    public static function openOptions(Post $post): array
    {
        return array_intersect_key(self::editOptions($post), array_flip(self::openIndexes($post)));
    }

    /** The small fixes still to do (ticked by default in the dialogs). @return list<int> */
    public static function openSafe(Post $post): array
    {
        return array_values(array_intersect(self::safeIndexes($post), self::openIndexes($post)));
    }

    /** The changes of the writer's words the AI suggested: shown, never applied without the writer. @return list<string> */
    public static function wordChanges(Post $post): array
    {
        return array_values(array_diff_key(self::openOptions($post), array_flip(self::safeIndexes($post))));
    }

    /**
     * Put the ticked small fixes into the piece now. The piece stays where it is (no e-mail, no change of status); the
     * fixes are remembered, so the writer is told of them in the next letter about this piece. Returns how many went in.
     */
    public static function applyNow(Post $post, array $chosen): int
    {
        $edits = self::edits($post);
        $keep = array_intersect(array_map('intval', $chosen), array_keys(self::waitingFixes($post)));
        $applied = self::applyEdits($post, array_intersect_key($edits, array_flip($keep)));
        if ($applied) {
            $mine = array_map(fn ($e) => ['original' => $e['original'], 'replacement' => $e['replacement'], 'desk' => true], $applied);
            $post->forceFill(['review_fixes' => array_values(array_merge(array_filter((array) $post->review_fixes, fn ($e) => ! empty($e['desk'])), $mine))])->save();
        }

        return count($applied);
    }

    /** "ভুল → ঠিক" lines for the ticked small fixes, for the e-mail preview before anything is applied. */
    /**
     * The ticked small fixes as the e-mail lists them. Returned as pairs, never as joined text: a fix whose words hold a
     * line break (a poem's lines) broke the preview when the text was split again (owner, 2026-11-14: "error when
     * clicking request changes").
     *
     * @return list<array{original: string, replacement: string}>
     */
    public static function fixesPreview(Post $post, array $chosen): array
    {
        $edits = self::edits($post);
        $keep = array_intersect(array_map('intval', $chosen), self::safeIndexes($post));

        return collect($keep)->map(fn ($i) => ['original' => (string) $edits[$i]['original'], 'replacement' => (string) $edits[$i]['replacement']])->values()->all();
    }

    public static function applyMetadata(Post $post, array $r): void
    {
        $post->forceFill(array_filter([
            // D272: what the editor typed stays; the AI only fills what is empty
            'seo_title' => $post->seo_title ?: (mb_substr((string) ($r['seo_title'] ?? ''), 0, 70) ?: null),
            'seo_description' => $post->seo_description ?: (mb_substr((string) ($r['seo_description'] ?? ''), 0, 160) ?: null),
            'excerpt' => $post->excerpt ?: (($r['excerpt'] ?? '') ?: null),
        ]))->save();
        $ids = [];
        foreach (array_slice((array) ($r['tags'] ?? []), 0, 5) as $name) {
            $name = trim(strip_tags((string) $name));
            if ($name === '' || mb_strlen($name) > 40) {
                continue;
            }
            $tag = Tag::where('name', $name)->first() ?? Tag::firstOrCreate(['slug' => Slug::normalize(str_replace(' ', '-', $name))], ['name' => $name]);
            $ids[] = $tag->id;
        }
        if ($ids) {
            $post->tags()->syncWithoutDetaching($ids);
        }
    }
}
