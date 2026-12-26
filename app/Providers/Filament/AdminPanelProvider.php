<?php

namespace App\Providers\Filament;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** "হাতপাখা ডেস্ক" — editors and admins only, 2FA mandatory (docs/SECURITY.md §2–3). */
class AdminPanelProvider extends PanelProvider
{
    /**
     * 2FA methods (docs/SECURITY.md §2, D20). Email codes are offered only when the site can
     * really send email: with MAIL_MAILER=log (staging) nobody would receive the code.
     */
    public static function twoFactorProviders(?string $mailer = null): array
    {
        $providers = [AppAuthentication::make()->recoverable()];

        if (! in_array($mailer ?? config('mail.default'), ['log', null, ''], true)) {
            $providers[] = EmailAuthentication::make()->codeExpiryMinutes(5);
        }

        return $providers;
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('desk')
            ->path('desk')
            ->login()
            ->passwordReset()
            // Everyone can change their name, password and 2FA (app / recovery codes) here.
            ->profile(isSimple: false)
            // বাংলা / English switch for each desk user (D45).
            ->userMenuItems([
                \Filament\Actions\Action::make('deskLanguage')
                    ->label(fn () => app()->getLocale() === 'en' ? 'বাংলা' : 'English')
                    ->icon('heroicon-o-language')
                    ->url(fn () => route('desk.language', app()->getLocale() === 'en' ? 'bn' : 'en')),
            ])
            // D512 (owner: "Build all the desk fixes and features and new menu as proposed"): seven groups in the order
            // of the work, none longer than ten; the three opened rarely are folded. Red numbers wait for you.
            ->navigationGroups(collect(\App\Filament\Support\DeskMenu::GROUPS)->map(
                fn (bool $folded, string $name) => NavigationGroup::make($name)->label(fn () => \App\Filament\Support\DeskMenu::text($name))->collapsed($folded)
            )->values()->all())
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications(false)
            ->multiFactorAuthentication(self::twoFactorProviders(), isRequired: true)
            ->brandName('হাতপাখা ডেস্ক')
            ->brandLogo(asset('images/logo-wordmark.png'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/logo.png'))
            ->colors([
                'primary' => Color::hex('#CB1B32'),
                'info' => Color::hex('#2DAAE2'),
                'warning' => Color::hex('#E39A6A'),
                // Logo palette only (docs/DESIGN.md): no stock green/red in the desk either.
                'success' => Color::hex('#2DAAE2'),   // D279 (UX audit): palette blue and red only
                'danger' => Color::hex('#CB1B32'),
                'gray' => Color::hex('#4D5A63'),   // D279: grey numbers (for information) in the palette's ink
            ])
            ->font('Anek Bangla', url: asset('fonts/fonts.css').'?v=1', provider: LocalFontProvider::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->middleware([\App\Http\Middleware\DeskLocale::class], isPersistent: true)
            // Bengali calendar names + Bengali digits on screen (public/js/desk-bn.js).
            // D260 (owner: "these action links take a long row; make them a vertical list"): a row with four or more
            // buttons shows them one under another, so the table keeps its width for the title and the writer.
            ->renderHook(\Filament\View\PanelsRenderHook::STYLES_AFTER, fn () => new \Illuminate\Support\HtmlString(
                '<style>.fi-btn.fi-color-success:not(.fi-outlined),.fi-btn.fi-color-warning:not(.fi-outlined),.fi-btn.fi-color-info:not(.fi-outlined){color:#13212C}.fi-btn.fi-color-success:not(.fi-outlined) .fi-icon,.fi-btn.fi-color-warning:not(.fi-outlined) .fi-icon,.fi-btn.fi-color-info:not(.fi-outlined) .fi-icon{color:#13212C}.fi-ta-row td .fi-ta-actions:has(> :nth-child(4)){flex-direction:column;align-items:flex-start;flex-wrap:nowrap;gap:.45rem;min-width:11rem}/* D372 WCAG 2.2 AA: Filament\'s light greys (generated from the ink colour) gave 2.2 to 3.7:1 for descriptions, breadcrumbs, sidebar groups and placeholders; darker steps, light mode only, keep every grey text at 4.5:1 or more */html:not(.dark){--gray-400:oklch(0.53 0 238.214);--gray-500:oklch(0.5 0 238.214);--gray-600:oklch(0.47 0 238.214);--gray-700:oklch(0.43 0 238.214);--gray-800:oklch(0.37 0 238.214);--gray-900:oklch(0.31 0 238.214);--gray-950:oklch(0.25 0 238.214)}.fi-badge-delete-btn{min-width:24px;min-height:24px}</style>'))
            // D512: the desk's own small stylesheet (keyboard focus, lists on a phone, the sticky save bar) and the
            // script that opens a folded menu group when the current page is in it.
            ->renderHook(\Filament\View\PanelsRenderHook::STYLES_AFTER, fn () => new \Illuminate\Support\HtmlString('<link rel="stylesheet" href="'.asset('css/desk.css').'?v=1">'))
            ->renderHook(\Filament\View\PanelsRenderHook::SIDEBAR_NAV_END, fn () => new \Illuminate\Support\HtmlString('<script src="'.asset('js/desk-menu.js').'?v=1"></script>'))
            ->renderHook(\Filament\View\PanelsRenderHook::BODY_END, fn () => app()->getLocale() === 'bn' ? new \Illuminate\Support\HtmlString('<script src="'.asset('js/desk-bn.js').'?v=3"></script>') : '')
            ->authMiddleware([Authenticate::class])
            ->loginRouteSlug('login')
            ->authGuard('web');
    }
}
