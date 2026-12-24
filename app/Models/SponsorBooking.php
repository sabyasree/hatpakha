<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * D474: a sponsor's booked place: a line under pieces, a card on the home page, or a line in one weekly letter.
 * Always labelled "সৌজন্যে"; never on children's or printable pages, the editorial, or inside a piece's text.
 */
class SponsorBooking extends Model
{
    protected $guarded = ['id'];

    public const STATUS = ['unpaid' => 'টাকা আসেনি', 'expired' => 'টাকা আসেনি, সময় পেরিয়েছে', 'paid_late' => 'টাকা দেরিতে এসেছে, দিন ঠিক করুন', 'paid_waiting' => 'আপনার দেখার অপেক্ষায়', 'scheduled' => 'দিন ঠিক, শুরু হয়নি', 'live' => 'চলছে', 'ended' => 'শেষ', 'declined' => 'ফিরিয়ে দেওয়া, টাকা ফেরত'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'hold_until' => 'datetime', 'live_at' => 'datetime', 'ended_at' => 'datetime',
            'days' => 'integer', 'views' => 'integer', 'clicks' => 'integer'];
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    /** The address of the picture, for the home card. */
    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('media/'.$this->image_path) : null;
    }

    /** "example.com", shown beside the link so a reader sees where it goes. */
    public function host(): string
    {
        return (string) preg_replace('/^www\./', '', (string) parse_url($this->url, PHP_URL_HOST));
    }
}
