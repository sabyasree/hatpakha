<?php

namespace App\Notifications;

use App\Support\Url;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Owner, 2026-11-10 (D122): "we received it" after a form. For the contact and advertising forms it never repeats
 * the visitor's text or name (the address typed in may not be theirs, so the e-mail must be useless to a prankster),
 * and an address gets at most one a day. For a writing submission it goes to the writer's own verified account.
 */
class FormReceived extends Notification
{
    public function __construct(public string $kind, public ?string $title = null) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return match ($this->kind) {
            // D233: "we received your writing" goes by the mail service chosen in the desk when there is one, like every
            // other letter to a writer (D224). Hostinger's mailbox closed the connection on one (owner's error list, 2026-11-18).
            // mark() also sends it by the chosen mail service, and keeps a copy for the desk (D350)
            // D438: one question under the letter, "how was sending it?" (three links; the answer is saved on the page they open)
            'submission' => \App\Support\WriterLetters::mark(\App\Support\MailTemplates::mail('submission_received', ['{নাম}' => $notifiable->name, '{লেখা}' => $this->title], Url::to('/account/writings'))
                ->line(\App\Support\ReaderSignals::writerMailLine((int) $notifiable->getKey())), 'submission_received'),
            // D478: a piece that had been selected, taken back and sent again: not the "2–3 weeks" letter
            'submission_again' => \App\Support\WriterLetters::mark(\App\Support\MailTemplates::mail('submission_again', ['{নাম}' => $notifiable->name, '{লেখা}' => $this->title], Url::to('/account/writings')), 'submission_again'),
            'advertise' => \App\Support\MailTemplates::mail('advertise_received', []),
            default => \App\Support\MailTemplates::mail('contact_received', []),
        };
    }
}
