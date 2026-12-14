<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** D430: a letter the owner writes in the desk to one writer or reader. Sent only by their click; kept in পাঠানো চিঠি. */
class DeskLetter extends Notification
{
    public function __construct(public string $subject, public string $message, public ?string $link = null, public ?string $button = null) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject)->greeting('নমস্কার, '.$notifiable->name);
        \App\Support\MailText::add($mail, $this->message);
        if ($this->link && preg_match('#^https?://#i', $this->link)) {   // only a web address becomes a button
            $mail->action($this->button ?: 'হাতপাখায় দেখুন', $this->link);
        }

        return \App\Support\WriterLetters::mark($mail->salutation('— হাতপাখা সম্পাদকমণ্ডলী'), 'desk_letter');
    }
}
