<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * D469: an address on the parents-and-teachers list for free printables. Apart from the magazine's list
 * (NewsletterSubscriber): another table, another consent, another unsubscribe. No name and nothing about a child.
 * An unsubscribed or bounced row is kept so the address is never mailed again.
 */
class PrintableSubscriber extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token'];

    public const ROLES = ['parent', 'teacher'];

    public const STATUS = ['unconfirmed' => 'নিশ্চিত করেননি', 'subscribed' => 'তালিকায় আছেন', 'unsubscribed' => 'বন্ধ করেছেন', 'bounced' => 'ই-মেল ফেরত এসেছে বা স্প্যাম বলা হয়েছে'];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime', 'confirm_sent_at' => 'datetime', 'last_mail_at' => 'datetime', 'last_seen_at' => 'datetime',
            'unsubscribed_at' => 'datetime', 'packs_opened' => 'integer'];
    }

    /** Addresses a letter may go to: the link in the first mail was opened, and the list was not left. */
    public function scopeMailable(Builder $q): Builder
    {
        return $q->where('status', 'subscribed')->whereNotNull('consented_at');
    }

    /** May still open a pack with its link (everyone but those who left or whose mail came back). One who left and asks again gets a new key (PrintablesList::ask). */
    public function active(): bool
    {
        return in_array($this->status, ['unconfirmed', 'subscribed'], true);
    }
}
