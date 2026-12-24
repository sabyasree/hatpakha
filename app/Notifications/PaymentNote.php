<?php

namespace App\Notifications;

use App\Support\BulkMail;
use App\Support\Payments;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * D473: a mail about a payment: the receipt, a bundle's link, a sponsor booking's news, a supporter's thank-you.
 * Sent because the person paid or booked (never a campaign). Words come ready from App\Support\Payments and its
 * products; the receipt carries the site's own legal line and no tax number.
 */
class PaymentNote extends Notification
{
    public function __construct(public array $words) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $w = $this->words + ['bn' => true, 'lines' => [], 'button' => null, 'url' => null, 'receipt' => null, 'small' => null, 'smallUrl' => null, 'smallLink' => null];
        $w['operator'] = Payments::OPERATOR;

        return BulkMail::road((new MailMessage)->subject($w['subject'])->view(['html' => 'emails.payment', 'text' => 'emails.payment-text'], $w));
    }
}
