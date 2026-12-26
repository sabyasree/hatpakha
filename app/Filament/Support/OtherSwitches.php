<?php

namespace App\Filament\Support;

use App\Filament\Pages\AiSettings;
use App\Filament\Pages\Certificates;
use App\Filament\Pages\Marketing;
use App\Filament\Pages\WritersRoomDesk;
use App\Filament\Resources\ReaderEntries\ReaderEntryResource;
use App\Filament\Resources\WriterInvites\WriterInviteResource;
use App\Models\Setting;

/**
 * D515: what runs by itself is switched on several pages. Each switch stays where it is; this is the one list of
 * them, read-only, shown at the foot of নিজে থেকে চলা কাজ with a link to the page that holds the switch.
 * A channel that is not connected has no switch and is left out.
 */
class OtherSwitches
{
    /** @return list<array{page: string, url: string, name: string, on: bool}> */
    public static function all(): array
    {
        $rows = [];
        $add = function (string $page, string $class, string $name, callable $on) use (&$rows) {
            $state = rescue($on, null, false);
            if ($state !== null) {
                $rows[] = ['page' => $page, 'url' => $class::getUrl(), 'name' => $name, 'on' => (bool) $state];
            }
        };

        $add('আড্ডা', WritersRoomDesk::class, 'পরিষ্কার ভালো কথা নিজে থেকে দেখানো', fn () => \App\Support\WritersRoom::auto());
        foreach (\App\Support\OpenAdda::JOBS as $key => $job) {
            $add('আড্ডা', WritersRoomDesk::class, $job[0], fn () => \App\Support\OpenAdda::jobOn($key));
        }
        $add('পাঠকের কলম', ReaderEntryResource::class, 'প্রতি সপ্তাহে নিজে থেকে প্রকাশ', fn () => \App\Support\Kolom::auto());
        $add('লেখকদের আমন্ত্রণ', WriterInviteResource::class, 'আমন্ত্রণ নিজে থেকে পাঠানো', fn () => \App\Support\WriterInvites::auto());
        $add('শংসাপত্র', Certificates::class, 'শংসাপত্র নিজে থেকে দেওয়া', fn () => Setting::get('certificates.auto') === '1');
        $add('এআই সেটিং ও খরচ', AiSettings::class, 'এআই-এর সব কাজ', fn () => ! \App\Ai\AiSwitch::paused());
        $add('এআই সেটিং ও খরচ', AiSettings::class, 'এসইও-র বদল নিজে থেকে বসানো', fn () => \App\Ai\SeoExpert::automatic());

        $add('মার্কেটিং', Marketing::class, 'ফেসবুকে নিজে থেকে পোস্ট', fn () => \App\Support\FacebookPage::configured() ? \App\Support\FacebookPage::auto() : null);
        $add('মার্কেটিং', Marketing::class, 'LinkedIn-এ নিজে থেকে পোস্ট', fn () => \App\Support\LinkedInPage::configured() ? \App\Support\LinkedInPage::auto() : null);
        $add('মার্কেটিং', Marketing::class, 'YouTube-এ নিজে থেকে রিল', fn () => \App\Support\YouTubeChannel::configured() ? \App\Support\YouTubeChannel::auto() : null);
        $add('মার্কেটিং', Marketing::class, 'টেলিগ্রামে নিজে থেকে পোস্ট', fn () => \App\Support\TelegramChannel::configured() ? \App\Support\TelegramChannel::auto() : null);
        if (rescue(fn () => \App\Support\BufferPosts::configured(), false, false)) {
            foreach (array_keys(\App\Support\BufferPosts::NETWORKS) as $net) {
                $add('মার্কেটিং', Marketing::class, __('Buffer দিয়ে নিজে থেকে পোস্ট').': '.ucfirst($net), fn () => \App\Support\BufferPosts::serves($net) ? \App\Support\BufferPosts::auto($net) : null);
            }
            $add('মার্কেটিং', Marketing::class, 'Pinterest-এ রোজ একটি ছাপার পাতা', fn () => \App\Support\PinterestPrintables::auto());
        }
        $add('মার্কেটিং', Marketing::class, 'ফেসবুক ও ইনস্টাগ্রামের মন্তব্যে নিজে থেকে উত্তর', fn () => \App\Support\FacebookPage::configured() ? \App\Support\CommentReplies::auto() : null);

        return $rows;
    }
}
