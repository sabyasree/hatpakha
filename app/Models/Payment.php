<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * D473: one order or one monthly charge taken through Razorpay. The amount is always the server's price; a row is
 * "paid" only after Razorpay's signature or signed webhook. No card or bank detail is kept.
 */
class Payment extends Model
{
    protected $guarded = ['id'];

    public const KINDS = ['sponsor' => 'স্পনসর', 'bundle' => 'ছাপার বান্ডল', 'supporter' => 'মাসিক সহায়তা', 'adfree' => 'বিজ্ঞাপন ছাড়া'];

    public const STATUS = ['created' => 'টাকা আসেনি', 'paid' => 'টাকা এসেছে', 'failed' => 'হয়নি', 'refunded' => 'ফেরত দেওয়া হয়েছে'];

    protected function casts(): array
    {
        return ['notes' => 'array', 'paid_at' => 'datetime', 'refunded_at' => 'datetime', 'amount_paise' => 'integer', 'receipt_no' => 'integer',
            'refunded_paise' => 'integer', 'fulfilled_at' => 'datetime', 'fulfil_tries' => 'integer'];
    }

    /** "₹149" or "₹49.50", in the payer's numerals: Bengali for the magazine's supporters and sponsors, Latin for the English bundles. */
    public function rupees(?bool $bn = null): string
    {
        return \App\Support\Payments::rupees($this->amount_paise, $bn ?? \App\Support\Payments::bengali($this));
    }

    /** The number printed on the receipt: HP-000012. */
    public function receipt(): string
    {
        return $this->receipt_no ? 'HP-'.str_pad((string) $this->receipt_no, 6, '0', STR_PAD_LEFT) : '';
    }
}
