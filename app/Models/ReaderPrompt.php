<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** D175: one week's theme in পাঠকের কলম. */
class ReaderPrompt extends Model
{
    protected $guarded = ['id'];

    public const KINDS = ['six' => 'ছয় শব্দের গল্প', 'letter' => 'না-পাঠানো চিঠি', 'memory' => 'এক লাইনের স্মৃতি'];

    public const STATUSES = ['open' => 'লেখা নেওয়া চলছে', 'closed' => 'বাছাই চলছে', 'published' => 'প্রকাশিত'];

    protected function casts(): array
    {
        return ['opens_at' => 'datetime', 'closes_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function entries(): HasMany { return $this->hasMany(ReaderEntry::class); }

    public function picked(): HasMany { return $this->entries()->where('status', 'picked')->orderByDesc('ai_score')->orderBy('id'); }

    /** D266: the stricter of this week's stored limit and today's rule for its kind. */
    public function limit(): int { return min((int) ($this->max_chars ?: 9999), \App\Support\Kolom::LIMITS[$this->kind] ?? 600); }

    public function maxLines(): int { return \App\Support\Kolom::LINES[$this->kind] ?? 12; }

    public function url(): string { return \App\Support\Url::to('/kolom/'.$this->slug); }

    /**
     * D485: the one place that says when entries stop, read from closes_at in India time ("২৫ ডিসেম্বর ২০২৬, রাত ৯টা").
     * The home page and /lekhar-dak/ had "সন্ধ্যা ৬টা" written by hand while /kolom/ read the real time (Friday 9pm,
     * App\Support\Kolom::openWeek). Every page asks here; the day the picks come out is Kolom::RESULT_WHEN.
     */
    public function deadlineLabel(): ?string
    {
        if (! $this->closes_at) {
            return null;
        }
        $d = $this->closes_at->copy()->setTimezone('Asia/Kolkata');
        $h = (int) $d->format('G');
        $part = match (true) { $h < 4 => 'রাত', $h < 12 => 'সকাল', $h < 16 => 'দুপুর', $h < 18 => 'বিকেল', $h < 20 => 'সন্ধ্যা', default => 'রাত' };
        $clock = \App\Support\Bn::num((string) ($h % 12 ?: 12)).'টা'.((int) $d->format('i') ? ' '.\App\Support\Bn::num($d->format('i')) : '');

        return \App\Support\Bn::date($d).', '.$part.' '.$clock;
    }

    public function isOpen(): bool { return $this->status === 'open' && (! $this->closes_at || $this->closes_at->isFuture()); }

    public static function current(): ?self
    {
        return static::where('status', 'open')->latest('id')->first();
    }
}
