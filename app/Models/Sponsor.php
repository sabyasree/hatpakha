<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * D512: one line of the desk's sponsor and income record (admins only; never shown to readers). Income is what has
 * been paid (`paid_on` set), counted in the month and year of that day; a cancelled line counts nowhere.
 */
class Sponsor extends Model
{
    protected $guarded = ['id'];

    /** The places a sponsor can take, as the বিজ্ঞাপন page offers them (D454), and "other". */
    public const PLACES = [
        'kolom' => 'পাঠকের কলম', 'serial' => 'ধারাবাহিক', 'issue' => 'উৎসব বা মাসিক সংখ্যা', 'contest' => 'খেলা, কুইজ বা প্রতিযোগিতা',
        'news' => 'বই বা অনুষ্ঠানের খবর', 'advert' => 'বিজ্ঞাপন', 'support' => 'পাশে থাকুন (অনুদান)', 'other' => 'অন্য',
    ];

    public const STATUS = ['enquiry' => 'খোঁজ এসেছে', 'booked' => 'ঠিক হয়েছে', 'running' => 'এখন চলছে', 'done' => 'শেষ হয়েছে', 'cancelled' => 'বাতিল হয়েছে'];

    /** A sponsor enquiry's topic (ContactMessage::TOPICS['advertise']) => the place it asks about. */
    public const FROM_TOPIC = ['sponsor_kolom' => 'kolom', 'sponsor_serial' => 'serial', 'sponsor_issue' => 'issue', 'sponsor_contest' => 'contest'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'paid_on' => 'date', 'amount' => 'integer'];
    }

    protected static function booted(): void
    {
        static::created(fn (Sponsor $s) => AuditLog::record('sponsor.created', $s, ['name' => $s->name, 'amount' => $s->amount, 'status' => $s->status]));
        static::updated(function (Sponsor $s) {
            $changed = array_intersect_key($s->getChanges(), array_flip(['amount', 'status', 'paid_on', 'place', 'starts_on', 'ends_on']));
            if ($changed) {
                AuditLog::record('sponsor.updated', $s, ['name' => $s->name] + array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v, $changed));
            }
        });
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class, 'contact_message_id');
    }

    /**
     * Rupees for the desk: paid this month and this year (Kolkata), and what is agreed but not yet paid.
     *
     * @return array{month:int,year:int,due:int,open:int}
     */
    public static function totals(?Carbon $at = null): array
    {
        $at = ($at ?? now())->copy()->timezone('Asia/Kolkata');
        $paid = fn (Carbon $from, Carbon $to) => (int) static::where('status', '!=', 'cancelled')->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])->sum('amount');

        return [
            'month' => $paid($at->copy()->startOfMonth(), $at->copy()->endOfMonth()),
            'year' => $paid($at->copy()->startOfYear(), $at->copy()->endOfYear()),
            'due' => (int) static::whereIn('status', ['booked', 'running', 'done'])->whereNull('paid_on')->sum('amount'),
            'open' => (int) static::where('status', 'enquiry')->count(),
        ];
    }
}
