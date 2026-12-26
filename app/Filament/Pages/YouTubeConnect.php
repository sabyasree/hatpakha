<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Support\YouTubeChannel;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;

/**
 * D417: an admin's one-time Google sign-in, so the reels may go up on the Hatpakha YouTube channel. Opening this page
 * sends the admin to Google; Google sends them back here with a code, which is swapped for the keys (kept
 * encrypted). Inside /desk, so the desk's sign-in and two-step check guard it; the "state" check stops a forged return.
 */
class YouTubeConnect extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;   // D512: the title follows the desk's language

    protected string $view = 'filament.pages.youtube-connect';

    protected static ?string $slug = 'youtube-connect';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'YouTube সংযোগ';

    public ?string $error = null;

    public static function canAccess(): bool
    {
        return \App\Filament\Support\Deleting::isAdmin();
    }

    public function mount(): void
    {
        if (! YouTubeChannel::configured()) {
            $this->error = __('Google অ্যাপের চাবি (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET) এখনও দেওয়া হয়নি।');

            return;
        }
        $code = request()->query('code');
        $back = request()->query('state');
        if (filled(request()->query('error'))) {
            $this->error = __('Google অনুমতি দেয়নি').': '.mb_substr((string) (request()->query('error_description') ?: request()->query('error')), 0, 200);

            return;
        }
        if (is_string($code) && $code !== '') {
            $expected = session()->pull('youtube.state');
            if (! is_string($back) || ! $expected || ! hash_equals((string) $expected, $back)) {
                $this->error = __('সাইন ইন মেলেনি; আবার চেষ্টা করুন।');

                return;
            }
            [$ok, $why] = YouTubeChannel::exchange($code);
            if (! $ok) {
                $this->error = __('Google চাবি দেয়নি').': '.$why;

                return;
            }
            AuditLog::record('marketing.youtube_connected', null, ['by' => auth()->id()]);
            Notification::make()->title(__('YouTube যুক্ত হয়েছে'))->success()->send();
            $this->redirect(Marketing::getUrl());

            return;
        }
        $state = Str::random(40);
        session()->put('youtube.state', $state);
        $this->redirect(YouTubeChannel::authorizeUrl($state));
    }
}
