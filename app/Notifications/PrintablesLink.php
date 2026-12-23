<?php

namespace App\Notifications;

use App\Models\PrintableSubscriber;
use App\Support\BulkMail;
use App\Support\ColoringPages;
use App\Support\PrintablesList;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * D469, D471: the one mail a visitor asked for: the link to a coloring, tracing or worksheet pack (or, from the small card, to the printables
 * library). Opening the link confirms the address. English for every language but Bengali. Carries the unsubscribe
 * link, the one-click headers and, only if MAIL_POSTAL_ADDRESS is set, the postal address.
 */
class PrintablesLink extends Notification
{
    /** $pack: a coloring category, or (D471) the id of a tracing or worksheet pack; null for the library's link. */
    public function __construct(public PrintableSubscriber $subscriber, public ?string $pack = null) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    /** @return array{subject: string, title: string, lines: array<int, string>, button: string, url: string} */
    public function words(): array
    {
        $bn = PrintablesList::bn($this->subscriber->lang);
        $p = PrintablesList::pack($this->pack);
        if ($p && $p['family'] !== 'coloring') {   // D471: a tracing page's whole set, a maths page's sheets with answer keys, the teachers' forms
            $url = PrintablesList::packUrl($p['id'], $this->subscriber);
            $n = $p['count'];
            if ($bn) {
                $num = \App\Support\Bn::num((string) $n);

                return [
                    'subject' => 'আপনার লেখার পাতার প্যাক: '.$p['name'], 'title' => 'আপনার প্যাক তৈরি',
                    'lines' => ['নিচের বোতামে চাপলে "'.$p['name'].'"-এর সব '.$num.'টি পাতা একসঙ্গে খুলবে: একবারে ছাপুন, প্রতি কাগজে একটি পাতা, বা একটি PDF ফাইলে রেখে দিন।', 'লিংকটি আপনার নিজের; রেখে দিন, পরে আবার খোলা যাবে।'],
                    'button' => 'প্যাক খুলুন', 'url' => $url,
                ];
            }
            $kind = ' pack';
            $sheets = $p['family'] === 'tracing' || $p['keys'] === 0
                ? 'all '.$n.' sheets of "'.$p['title'].'"'
                : $n.' different sheets of "'.$p['title'].'" and '.(isset($p['keysWord']) ? $p['keysWord'] : 'their answer keys');

            return [
                'subject' => 'Your '.$p['name'].$kind, 'title' => 'Your '.$p['name'].$kind.' is ready',
                'lines' => ['The button below opens '.$sheets.' on one page: print them in one go, one sheet to a page, or save them together as one PDF file.',
                    'The link is your own. Keep this e-mail and you can open the pack again any time.'],
                'button' => 'Open the pack', 'url' => $url,
            ];
        }
        $c = $p ? ColoringPages::categories()[$this->pack] : null;
        if ($c) {
            $n = ColoringPages::counts()[$this->pack] ?? 0;

            return $bn ? [
                'subject' => 'আপনার রং করার পাতার প্যাক: '.$c['name'], 'title' => 'আপনার প্যাক তৈরি',
                'lines' => ['নিচের বোতামে চাপলে "'.$c['title'].'"-এর সব ছবি এক পাতায় খুলবে: একসঙ্গে ছাপুন বা ZIP হিসেবে নামিয়ে নিন।', 'লিংকটি আপনার নিজের; রেখে দিন, পরে আবার খোলা যাবে।'],
                'button' => 'প্যাক খুলুন', 'url' => PrintablesList::packUrl($this->pack, $this->subscriber),
            ] : [
                'subject' => 'Your '.$c['name'].' coloring pack', 'title' => 'Your '.$c['name'].' coloring pack is ready',
                'lines' => ['The button below opens '.($n ? 'all '.$n.' pictures' : 'every picture').' of "'.$c['title'].'" on one page: print them in one go, or download them as a ZIP file.',
                    'The link is your own. Keep this e-mail and you can open the pack again any time.'],
                'button' => 'Open the pack', 'url' => PrintablesList::packUrl($this->pack, $this->subscriber),
            ];
        }

        return $bn ? [
            'subject' => 'হাতপাখার ছাপার পাতা: আপনার লিংক', 'title' => 'ই-মেলটি নিশ্চিত করুন',
            'lines' => ['নিচের বোতামে চাপলে আপনার ঠিকানা নিশ্চিত হবে, আর ছাপার পাতার তালিকা খুলবে।', 'লিংকটি আপনার নিজের; রেখে দিন, পরে আবার খোলা যাবে।'],
            'button' => 'নিশ্চিত করুন ও তালিকা খুলুন', 'url' => PrintablesList::libraryUrl($this->subscriber),
        ] : [
            'subject' => 'Your free printables library', 'title' => 'Confirm your e-mail',
            'lines' => ['The button below confirms your address and opens your printables library: every coloring, tracing and worksheet pack, to print in one go.',
                'The link is your own. Keep this e-mail and you can open the library again any time.'],
            'button' => 'Confirm and open the library', 'url' => PrintablesList::libraryUrl($this->subscriber),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $w = $this->words();
        $unsubscribe = PrintablesList::unsubscribeUrl($this->subscriber->id);
        $data = $w + ['bn' => PrintablesList::bn($this->subscriber->lang), 'unsubscribeUrl' => $unsubscribe,
            'libraryUrl' => PrintablesList::libraryUrl($this->subscriber), 'postal' => trim((string) config('mail.postal_address'))];
        $m = (new MailMessage)->subject($w['subject'])->view(['html' => 'emails.printables-link', 'text' => 'emails.printables-link-text'], $data)
            ->withSymfonyMessage(function ($message) use ($unsubscribe) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$unsubscribe.'>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });

        return BulkMail::road($m);
    }
}
