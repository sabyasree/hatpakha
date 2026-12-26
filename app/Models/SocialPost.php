<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A ready-to-post marketing draft (D51). Plain text only; printed escaped. */
class SocialPost extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['texts' => 'array', 'posted_at' => 'datetime', 'fb_scheduled_at' => 'datetime', 'design' => 'array', 'media' => 'array', 'metrics' => 'array', 'slot_at' => 'datetime', 'comment_at' => 'datetime', 'metrics_at' => 'datetime'];
    }

    /**
     * D520: a new post carries #hatpakha #hatpakhamagazine in the words for each network, whoever wrote them (a
     * template or the AI). On Facebook they stand before the link, which stays last. Posts made before this get the
     * tags when they are sent (FacebookPage, InstagramPage, BufferPosts, TelegramChannel, YouTubeChannel).
     */
    protected static function booted(): void
    {
        static::creating(function (SocialPost $s): void {
            $texts = (array) $s->texts;
            foreach (['facebook', 'instagram', 'whatsapp', 'telegram'] as $net) {
                if (is_string($texts[$net] ?? null) && trim($texts[$net]) !== '') {
                    $texts[$net] = \App\Support\ShareTags::ensure($texts[$net], $net === 'facebook');
                }
            }
            $s->texts = $texts;
        });
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * D170 (owner: "if I share to Facebook, the post goes away and I can't share it on Instagram"): a post leaves the
     * ready list by itself only when every channel set up for it is done: Facebook posted (or not set up, or no
     * Facebook text) and Instagram posted (or not set up, no Instagram text, or no picture it can take).
     * "পোস্ট করেছি" still moves it at once.
     */
    public function settle(?int $by = null): void
    {
        $fbDone = $this->fb_post_id || ! \App\Support\FacebookPage::configured() || blank($this->texts['facebook'] ?? null) || filled($this->texts['fb_skip'] ?? null);   // D405
        $igDone = $this->ig_media_id || $this->ig_container || ! \App\Support\InstagramPage::configured() || blank($this->texts['instagram'] ?? null)
            || (! \App\Support\InstagramPage::picture($this) && ! \App\Filament\Pages\Marketing::card($this));
        if ($fbDone && $igDone && ($this->status ?? 'ready') === 'ready') {   // a new row's status is the database default
            $this->forceFill(['status' => 'posted', 'posted_at' => now(), 'posted_by' => $by])->save();
        }
    }

    /** Extra lines for quote cards (D170), each copied exactly from the piece. */
    public function quotes(): array
    {
        return array_values(array_filter(array_merge([(string) ($this->texts['quote'] ?? '')], (array) ($this->texts['quotes'] ?? [])), fn ($q) => is_string($q) && $q !== ''));
    }

    public static function hasFor(Model $subject, string $kind): bool
    {
        return static::where('kind', $kind)->where('subject_type', $subject->getMorphClass())->where('subject_id', $subject->getKey())->exists();
    }
}
