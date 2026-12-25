<?php

namespace App\Support;

use App\Models\Post;
use App\Models\SentLetter;
use App\Models\User;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\Messages\MailMessage;
use Symfony\Component\Mime\Email;

/**
 * D161 (owner: "where can I see the letters sent to writers?"): letters to writers are marked when they are written,
 * and a copy is kept the moment they are actually sent, for /desk → পাঠানো চিঠি and the piece's page.
 */
final class WriterLetters
{
    public const KIND_HEADER = 'X-Hatpakha-Letter';

    public const POST_HEADER = 'X-Hatpakha-Post';

    /** Plain names for the kinds of letter. */
    public const KINDS = [
        'decision_approved' => 'মনোনীত', 'decision_changes' => 'বদল চাওয়া', 'decision_confirm' => 'সম্মতি চাওয়া', 'decision_declined' => 'এবার নয়', 'date_changed' => 'তারিখ বদল', 'confirm_reminder' => 'সম্মতির কথা মনে করানো', 'serial_next' => 'ধারাবাহিক: পরের পর্ব', 'serial_next_soon' => 'ধারাবাহিক: পর্ব আসেনি',
        'writer_note' => 'সম্পাদকের চিঠি', 'certificate_ready' => 'শংসাপত্র', 'honour' => 'সম্মান', 'issue_piece' => 'সংখ্যায় লেখা', 'anthology_piece' => 'সংকলনে লেখা',
        // D350 (owner: "after a piece is published, is the writer getting e-mails? I don't see those in sent letters; many
        // are missing"): every letter to a person is kept, not only the editor's decisions. Sign-in and password e-mails
        // are left out on purpose (their links open the account); the newsletter keeps its own list.
        'piece_live' => 'লেখা প্রকাশিত', 'submission_received' => 'লেখা পাওয়া গেছে', 'submission_again' => 'বাছাই হওয়া লেখা আবার পাওয়া গেছে', 'new_comments' => 'লেখায় মন্তব্য', 'comment_reply' => 'মন্তব্যের উত্তর', 'adda_reply' => 'আড্ডায় উত্তর',
        'kolom_picked' => 'পাঠকের কলমে বাছাই', 'game_title' => 'খেলার খেতাব', 'new_from_writer' => 'অনুসরণকারীকে: নতুন লেখা', 'new_episode' => 'অনুসরণকারীকে: নতুন পর্ব',
        'relaunch' => 'ফিরে আসার চিঠি', 'desk_letter' => 'ডেস্ক থেকে চিঠি',
        // Part D: the notes behind the owner's switches (Handover::NOTES)
        'reads_mark' => 'পাঠক-সংখ্যার খবর', 'new_followers' => 'নতুন অনুসরণকারীর খবর', 'welcome_1' => 'স্বাগত চিঠি ১', 'welcome_2' => 'স্বাগত চিঠি ২', 'welcome_3' => 'স্বাগত চিঠি ৩',
    ];

    public static function mark(MailMessage $mail, string $kind, ?Post $post = null): MailMessage
    {
        // D224: a letter to a writer goes by the mail service chosen in /desk → চিঠি → পাঠানোর পথ (Brevo or Amazon SES) when
        // there is one. Hostinger's own mailbox passes mail on through a filter that refused an editor's reply to a writer
        // ("550 5.7.1 [CS] Message blocked", 2026-11-17); the mail services carry our own DKIM signature and report bounces.
        if (($road = BulkMail::provider()) && blank($mail->mailer)) {
            $mail->mailer(BulkMail::PROVIDERS[$road][1]);
        }

        return $mail->withSymfonyMessage(function (Email $m) use ($kind, $post) {
            $m->getHeaders()->addTextHeader(self::KIND_HEADER, $kind);
            if ($post?->id) {
                $m->getHeaders()->addTextHeader(self::POST_HEADER, (string) $post->id);
            }
        });
    }

    public static function record(MessageSent $event): void
    {
        $m = $event->message;
        $kind = $m->getHeaders()->get(self::KIND_HEADER)?->getBodyAsString();
        if (! $kind || ! $m instanceof Email) {
            return;
        }
        $to = collect($m->getTo())->map(fn ($a) => $a->getAddress())->first();
        $postId = (int) ($m->getHeaders()->get(self::POST_HEADER)?->getBodyAsString() ?? 0);
        rescue(fn () => SentLetter::create([
            'kind' => mb_substr($kind, 0, 40),
            'to_email' => mb_substr((string) $to, 0, 190),
            'user_id' => $to ? User::where('email', $to)->value('id') : null,
            'post_id' => $postId && Post::withTrashed()->whereKey($postId)->exists() ? $postId : null,
            'subject' => mb_substr((string) $m->getSubject(), 0, 300),
            'html' => (string) $m->getHtmlBody(),
            'sent_at' => now(),
        ]), null, false);
    }
}
