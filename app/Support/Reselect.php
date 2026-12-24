<?php

namespace App\Support;

use App\Ai\EditorPackage;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\PostVersion;
use App\Models\SentLetter;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * D478 (owner, 2026-12-24): a piece that was selected with a day, taken back by its writer for one comma and sent
 * again came in as an ordinary new piece; its day passed and nothing told the desk. Such a piece is now known:
 * the desk sees "selected earlier, the day was …" with what changed and one button to keep the earlier decision;
 * the writer is told so, in the mail and in the account. Publishing stays the owner's click.
 *
 * Nothing new is stored on the piece: the audit log already says the piece was taken back and what it was then
 * ("submission.withdrawn", was = scheduled / confirm), and now also the planned time. A later selection, a decline
 * or the writer deleting the draft is a newer entry, and ends it. So pieces resent before this fix are known too.
 */
final class Reselect
{
    /** A piece in one of these had been selected by the editor. */
    public const SELECTED = ['scheduled', 'confirm'];

    /** The audit entries that say where a writer's piece stands; the newest ones decide. */
    private const ENTRIES = ['submission.withdrawn', 'submission.approved', 'submission.rejected', 'submission.confirm_requested',
        'submission.published_without_words', 'submission.draft_deleted'];

    /** The planned time of a selected piece, when its writer takes it back (kept in the audit entry). */
    public static function plannedAt(Post $post): ?Carbon
    {
        return match ($post->status) {
            'scheduled' => $post->published_at?->copy(),
            'confirm' => filled($post->pending_edits['at'] ?? null) ? rescue(fn () => Carbon::parse($post->pending_edits['at']), null, false) : null,
            default => null,
        };
    }

    /**
     * The pieces among these that were selected earlier and then taken back, in one query.
     *
     * @return array<int, array{at: ?Carbon, day: ?Carbon, was: string, taken_at: Carbon}> by post id; "at" is the exact
     *         planned time when it is known, "day" the day to show (also read from the writer's letter for older pieces)
     */
    public static function among(Collection $posts): array
    {
        $posts = $posts->filter(fn ($p) => $p instanceof Post && $p->exists && $p->submitted_by && in_array($p->status, ['draft', 'pending', 'changes'], true));
        if ($posts->isEmpty()) {
            return [];
        }
        $logs = AuditLog::whereIn('action', self::ENTRIES)->where('subject_type', (new Post)->getMorphClass())->whereIn('subject_id', $posts->map->getKey()->all())
            ->orderByDesc('id')->get(['id', 'action', 'subject_id', 'meta', 'created_at'])->groupBy('subject_id');
        $out = [];
        foreach ($logs as $id => $own) {
            foreach ($own as $log) {
                if ($log->action !== 'submission.withdrawn') {
                    break;   // a decision since then: the earlier selection no longer counts
                }
                if (! in_array($log->meta['was'] ?? null, self::SELECTED, true)) {
                    continue;   // taken back a second time while it waited: look further back
                }
                $at = filled($log->meta['at'] ?? null) ? rescue(fn () => Carbon::parse($log->meta['at']), null, false) : null;
                $out[(int) $id] = ['at' => $at, 'day' => $at ?? self::letterDay((int) $id, $log->created_at), 'was' => (string) $log->meta['was'], 'taken_at' => $log->created_at];
                break;
            }
        }

        return $out;
    }

    /** @return array{at: ?Carbon, day: ?Carbon, was: string, taken_at: Carbon}|null */
    public static function earlier(Post $post): ?array
    {
        return self::among(collect([$post]))[$post->id] ?? null;
    }

    /** A piece that waits for the editor again after it had been selected. */
    public static function waiting(Post $post): ?array
    {
        return $post->status === 'pending' ? self::earlier($post) : null;
    }

    /**
     * Pieces taken back before the planned time was kept: the day is read from the "selected" letter the writer got
     * ("প্রকাশের তারিখ: ২৪ ডিসেম্বর ২০২৬"). Only the day, so it is shown and never used as a time.
     */
    private static function letterDay(int $postId, Carbon $before): ?Carbon
    {
        return rescue(function () use ($postId, $before) {
            $html = SentLetter::where('post_id', $postId)->where('kind', 'decision_approved')->where('sent_at', '<=', $before)->latest('sent_at')->value('html');
            if (! $html || ! preg_match('/প্রকাশের তারিখ:\s*([০-৯]{1,2})\s+(\S+?)\s+([০-৯]{4})/u', html_entity_decode(strip_tags((string) $html)), $m)) {
                return null;
            }
            $digits = fn (string $s) => (int) strtr($s, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
            $month = array_search($m[2], Bn::MONTHS, true);

            return $month === false ? null : Carbon::create($digits($m[3]), $month + 1, $digits($m[1]), 12, 0, 0, 'Asia/Kolkata');
        }, null, false);
    }

    /**
     * What the writer changed between the text that had been selected and the text sent again.
     *
     * @return array{html: string, added: int, removed: int, same: bool}|null
     */
    public static function changed(Post $post, ?array $earlier = null): ?array
    {
        $earlier ??= self::earlier($post);
        if (! $earlier) {
            return null;
        }
        $from = PostVersion::where('post_id', $post->id)->where('kind', 'withdrawn')->where('created_at', '<=', $earlier['taken_at'])->latest('id')->first();
        if (! $from) {
            return null;
        }
        // what the writer sent, before any small fix the desk has put in since
        $to = PostVersion::where('post_id', $post->id)->whereIn('kind', ['submitted', 'resubmitted'])->where('id', '>', $from->id)->latest('id')->first();

        return TextDiff::compare((string) $from->body_html, (string) ($to?->body_html ?? $post->body_html), (string) $from->title, (string) ($to?->title ?? $post->title));
    }

    /** "আগে মনোনীত · প্রকাশের দিন ছিল ২৪ ডিসেম্বর ২০২৬ · লেখক ফিরিয়ে নিয়ে আবার পাঠিয়েছেন (+২ শব্দ, −১ শব্দ)", or null. */
    public static function line(Post $post, ?array $earlier = null): ?string
    {
        $earlier ??= self::waiting($post);
        if (! $earlier) {
            return null;
        }
        $diff = rescue(fn () => self::changed($post, $earlier), null, false);
        $words = $diff ? ' ('.($diff['same'] ? __('লেখায় কোনো বদল নেই') : __('+:a শব্দ, −:r শব্দ', ['a' => Bn::num((string) $diff['added']), 'r' => Bn::num((string) $diff['removed'])])).')' : '';

        return __('আগে মনোনীত').' · '.($earlier['day'] ? __('প্রকাশের দিন ছিল').' '.Bn::date($earlier['day']).' · ' : '').__('লেখক ফিরিয়ে নিয়ে আবার পাঠিয়েছেন').$words;
    }

    /** The next day the desk would offer this piece today (the same choice as the "মনোনীত" dialog). */
    public static function nextDay(Post $post): Carbon
    {
        return Carbon::instance($post->serial ? $post->serial->nextEpisodeAt($post->id) : (WriterInvites::forIssue($post) ? WriterInvites::issueAt() : Schedule::nextSlot()));
    }

    /** The earlier planned time while it is still ahead; otherwise the next day the desk would offer. */
    public static function keepAt(Post $post, ?array $earlier = null): Carbon
    {
        $earlier ??= self::waiting($post);

        return $earlier && $earlier['at']?->isFuture() ? $earlier['at']->copy() : self::nextDay($post);
    }

    /**
     * The owner's click on "আগের সিদ্ধান্ত বহাল রাখুন": the piece is selected again through the ordinary approval
     * (small fixes in, the writer's "selected" mail with the real day). Never called by a job.
     */
    public static function keep(Post $post, User $editor): Carbon
    {
        $earlier = self::waiting($post);
        abort_unless($earlier !== null, 422);
        $at = self::keepAt($post, $earlier);
        $note = filled($post->review_note) && ! str_starts_with((string) $post->review_note, EditorPackage::OBJECTED) ? (string) $post->review_note : null;
        // the address chosen at the first selection is still on the piece (a piece that waited for the writer's OK had none yet)
        $slug = $earlier['was'] === 'scheduled' && filled($post->slug) ? (string) $post->slug : null;
        EditorPackage::approve($post, $editor, $at, $slug, $note, EditorPackage::openSafe($post), false);
        AuditLog::record('submission.reselected', $post, ['by' => $editor->id, 'at' => $at->toIso8601String(), 'earlier' => $earlier['at']?->toIso8601String()]);

        return $at;
    }
}
