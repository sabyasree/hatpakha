<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Support\LinkedInPage;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;

/**
 * D342: an admin's one-time LinkedIn sign-in, so the marketing team may post on the Hatpakha page. Opening this page
 * sends the admin to LinkedIn; LinkedIn sends them back here with a code, which is swapped for the key (kept
 * encrypted). Inside /desk, so the desk's sign-in and two-step check guard it; the "state" check stops a forged return.
 */
class LinkedInConnect extends Page
{
    use \App\Filament\Concerns\TranslatedPageLabels;   // D512: the title follows the desk's language

    protected string $view = 'filament.pages.linkedin-connect';

    protected static ?string $slug = 'linkedin-connect';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'LinkedIn সংযোগ';

    public ?string $error = null;

    public static function canAccess(): bool
    {
        return \App\Filament\Support\Deleting::isAdmin();
    }

    public function mount(): void
    {
        if (! LinkedInPage::configured()) {
            $this->error = __('LinkedIn অ্যাপের চাবি (LINKEDIN_CLIENT_ID, LINKEDIN_CLIENT_SECRET, LINKEDIN_ORGANIZATION_ID) এখনও দেওয়া হয়নি।');

            return;
        }
        $code = request()->query('code');
        $back = request()->query('state');
        if (filled(request()->query('error'))) {
            $this->error = __('LinkedIn অনুমতি দেয়নি').': '.mb_substr((string) (request()->query('error_description') ?: request()->query('error')), 0, 200);

            return;
        }
        if (is_string($code) && $code !== '') {
            $expected = session()->pull('linkedin.state');
            if (! is_string($back) || ! $expected || ! hash_equals((string) $expected, $back)) {
                $this->error = __('সাইন ইন মেলেনি; আবার চেষ্টা করুন।');

                return;
            }
            [$ok, $why] = LinkedInPage::exchange($code);
            if (! $ok) {
                $this->error = __('LinkedIn চাবি দেয়নি').': '.$why;

                return;
            }
            AuditLog::record('marketing.linkedin_connected', null, ['by' => auth()->id()]);
            Notification::make()->title(__('LinkedIn যুক্ত হয়েছে'))->success()->send();
            $this->redirect(Marketing::getUrl());

            return;
        }
        $state = Str::random(40);
        session()->put('linkedin.state', $state);
        $this->redirect(LinkedInPage::authorizeUrl($state));
    }
}
