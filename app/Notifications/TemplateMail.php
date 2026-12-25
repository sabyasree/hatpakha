<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** D123: an e-mail written from one of the owner's templates (MailTemplates), with its placeholders filled in. */
class TemplateMail extends Notification
{
    /** @param array<string, string> $values */
    public function __construct(public string $key, public array $values = [], public ?string $url = null, public ?int $postId = null) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $mail = \App\Support\MailTemplates::mail($this->key, ['{নাম}' => (string) ($notifiable->name ?? '')] + $this->values, $this->url);

        // Part D: the come-back letters carry the one-click stop for the mail app's own "unsubscribe" button too (RFC 8058)
        $stop = strtok((string) ($this->values['{বন্ধের_লিংক}'] ?? ''), "\n");
        if (in_array($this->key, ['reads_mark', 'new_followers', 'welcome_1', 'welcome_2', 'welcome_3'], true) && str_contains((string) $stop, '/newsletter/unsubscribe/')) {
            $mail->withSymfonyMessage(function ($message) use ($stop) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$stop.'>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
        }

        // Letters to writers keep a copy for the desk (D161).
        return isset(\App\Support\WriterLetters::KINDS[$this->key]) ? \App\Support\WriterLetters::mark($mail, $this->key, $this->postId ? \App\Models\Post::find($this->postId) : null) : $mail;
    }
}
