<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A letter to readers and/or writers (D58). Plain text fields, escaped in the e-mail. */
class Newsletter extends Model
{
    protected $guarded = ['id'];

    /** D469: the pl_ audiences are the printables list (parents and teachers), a list apart from readers and writers. */
    public const AUDIENCES = ['readers' => 'পাঠক (যাঁরা চিঠি চেয়েছেন)', 'writers' => 'লেখক (নিবন্ধিত)', 'both' => 'পাঠক ও লেখক',
        'pl_all' => 'ছাপার পাতার তালিকা: সবাই', 'pl_en' => 'ছাপার পাতার তালিকা: ইংরেজি', 'pl_bn' => 'ছাপার পাতার তালিকা: বাংলা'];

    /** D469: a letter to the printables list. */
    public function printables(): bool
    {
        return array_key_exists((string) $this->audience, \App\Support\PrintablesList::AUDIENCES);
    }

    /** D469: English around the letter (header, footer) for the printables list, unless it is the Bengali part of it. */
    public function englishChrome(): bool
    {
        return in_array($this->audience, ['pl_all', 'pl_en'], true);
    }

    public const STATUS = ['draft' => 'খসড়া', 'queued' => 'পাঠানোর অপেক্ষায়', 'sending' => 'পাঠানো হচ্ছে', 'sent' => 'পাঠানো হয়েছে', 'cancelled' => 'বাতিল'];

    public const SOURCES = ['owner' => 'আপনি', 'ai_weekly' => 'এআই (সাপ্তাহিক)', 'ai_writers' => 'এআই (লেখকদের চিঠি)', 'ai_topic' => 'এআই (আপনার বিষয়)'];

    protected function casts(): array
    {
        return ['items' => 'array', 'extras' => 'array', 'queued_at' => 'datetime', 'sent_at' => 'datetime', 'auto_send_at' => 'datetime'];
    }

    /** D208: a letter the owner is still changing does not leave under their hands; the twelve hours start again. */
    protected static function booted(): void
    {
        static::updating(function (self $n) {
            if ($n->auto_send_at && ! $n->isDirty('auto_send_at') && auth()->check() && $n->isDirty(['subject', 'intro', 'closing', 'items', 'preheader'])) {
                $n->auto_send_at = now()->addHours(\App\Support\Handover::LETTER_HOURS);
            }
        });
    }

    public function deliveries(): HasMany { return $this->hasMany(NewsletterDelivery::class); }

    public function editable(): bool { return $this->status === 'draft'; }

    /** D512: a fingerprint of what the letter says and to whom; a test letter is "for this version" while it is the same. */
    public function version(): string
    {
        $said = collect(['audience', 'subject', 'preheader', 'intro', 'items', 'closing', 'cta_label', 'cta_target', 'extras'])
            ->mapWithKeys(fn (string $k) => [$k => $this->getAttribute($k)])->all();

        return sha1((string) json_encode($said, JSON_UNESCAPED_UNICODE));
    }

    /** A new draft with the same words, pieces and audience (owner, 2026-11-11). Nothing about sending is copied. */
    public function duplicate(?User $by): self
    {
        $copy = self::create([
            'audience' => $this->audience, 'subject' => $this->subject, 'preheader' => $this->preheader, 'intro' => $this->intro,
            'items' => $this->items, 'closing' => $this->closing, 'cta_label' => $this->cta_label, 'cta_target' => $this->cta_target,
            'source' => 'owner', 'status' => 'draft', 'created_by' => $by?->id,
        ]);
        AuditLog::record('newsletter.duplicated', null, ['from' => $this->id, 'to' => $copy->id]);

        return $copy;
    }
}
