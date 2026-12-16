<?php

namespace App\Support;

use App\Ai\Illustrator;
use App\Ai\SerialWriter;
use App\Models\AuditLog;
use App\Models\Post;
use App\Models\Serial;

/**
 * D434 (owner, 2026-12-16, asked how many pictures: "Poster + every 5th episode"). The pictures of the desk's daily
 * serials, kept by the handed-over job "serials":
 *   - the serial's poster is painted from its cover_prompt when it has none;
 *   - episodes 1, 6, 11, 16… carry a scene (posts.image_prompt) and get a picture of their own, painted in the three
 *     days before they go out (or after, if it could not be done before) and put on by itself;
 *   - every other episode shows the picture of the picture-episode before it, else the poster. The path is copied onto
 *     the episode, so every page, share card and search detail that reads a piece's picture needs no change; the file
 *     and its WebP sizes are shared (CoverImage never deletes a file still shown somewhere).
 * At most PER_RUN paintings in one run (every ten minutes) and TRIES tries for one picture, one a day, so the cost is
 * spread and a failing picture is not asked for again and again. With pictures switched off, episodes still go out,
 * with the poster or with none.
 */
final class SerialArt
{
    public const PER_RUN = 2;

    public const TRIES = 3;

    public const DAYS_BEFORE = 3;

    /** The serials this applies to: the desk's own daily ones, running. */
    public static function serials()
    {
        return Serial::where('cadence', 'daily')->whereNull('user_id')->where('status', 'active');
    }

    /** @return int how many pictures were painted */
    public static function run(int $max = self::PER_RUN): int
    {
        $painted = 0;
        foreach (self::serials()->get() as $serial) {
            $prompt = trim((string) ($serial->bible['cover_prompt'] ?? ''));
            if (! $serial->cover_path && $prompt !== '' && $painted < $max && ! Illustrator::blocked() && self::mayTry('serial_poster', $serial)) {
                AuditLog::record('handover.serial_poster', $serial, ['auto' => true]);
                rescue(fn () => SerialWriter::cover($serial, $prompt), null, true);
                $painted++;
            }
            $painted += self::episodes($serial->fresh(), $max - $painted);
        }

        return $painted;
    }

    /** One serial: paint what is due, then give every episode without a picture of its own the one before it. */
    public static function episodes(Serial $serial, int $max = self::PER_RUN): int
    {
        $painted = 0;
        $cover = $serial->cover_path ? ['path' => $serial->cover_path, 'width' => $serial->cover_width, 'height' => $serial->cover_height] : null;
        $last = null;      // the newest picture of an episode's own, so far
        $known = array_filter([$cover['path'] ?? null]);   // paths this job may replace: the poster and episodes' own pictures
        $soon = now()->addDays(self::DAYS_BEFORE);
        foreach ($serial->episodes()->whereIn('status', ['draft', 'scheduled', 'published'])->get() as $ep) {
            $n = (int) $ep->episode_no;
            $out = in_array($ep->status, ['scheduled', 'published'], true) && $ep->published_at;
            if ($serial->paintsEpisode($n)) {
                $own = $ep->featured_image_path && ! in_array($ep->featured_image_path, $known, true);
                if (! $own && $out && $ep->published_at->lte($soon) && filled($ep->image_prompt)) {
                    if (! $ep->proposed_image_path && $painted < $max && ! Illustrator::blocked() && self::mayTry('episode_painted', $ep)) {
                        AuditLog::record('handover.episode_painted', $ep, ['auto' => true]);   // counted before the call: a try that fails is still a try
                        rescue(fn () => SerialWriter::picture($ep, (string) $ep->image_prompt), null, true);
                        $painted++;
                        $ep->refresh();
                    }
                    if ($ep->proposed_image_path) {
                        if ($ep->featured_image_path) {   // a borrowed picture gives way to its own, and is not kept as a spare
                            $ep->forceFill(['featured_image_path' => null, 'featured_image_width' => null, 'featured_image_height' => null])->saveQuietly();
                        }
                        CoverImage::acceptProposed($ep);
                        Handover::note('cover', $ep);
                        $own = true;
                    }
                }
                if ($own) {
                    $last = ['path' => $ep->featured_image_path, 'width' => $ep->featured_image_width, 'height' => $ep->featured_image_height];
                    $known[] = $last['path'];

                    continue;
                }
                if (! $out || $ep->published_at->isFuture()) {
                    continue;   // not out yet: its own picture may still come
                }
            }
            // No picture of its own: the one before it, else the poster. A picture a person put there is left alone.
            $use = $last ?? $cover;
            if ($use && $ep->featured_image_path !== $use['path'] && (! $ep->featured_image_path || in_array($ep->featured_image_path, $known, true))) {
                $ep->forceFill(['featured_image_path' => $use['path'], 'featured_image_width' => $use['width'], 'featured_image_height' => $use['height'], 'image_is_ai' => true])->saveQuietly();
            }
        }

        return $painted;
    }

    /** One try a day (India time), TRIES in all, for one picture. */
    private static function mayTry(string $what, $subject): bool
    {
        $tries = AuditLog::where('action', 'handover.'.$what)->where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->id);

        return (clone $tries)->count() < self::TRIES && ! (clone $tries)->where('created_at', '>=', now('Asia/Kolkata')->startOfDay()->utc())->exists();
    }
}
