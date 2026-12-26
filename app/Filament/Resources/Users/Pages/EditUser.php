<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    use \App\Filament\Concerns\AsksBeforeSave;

    /** D512: the role in the form would let this person open the desk, and it is not the role they have now. */
    public function givesDeskAccess(): bool
    {
        $role = $this->data['role'] ?? null;
        $new = $role instanceof \App\Enums\Role ? $role : \App\Enums\Role::tryFrom((string) $role);
        $old = $this->record->role instanceof \App\Enums\Role ? $this->record->role : \App\Enums\Role::tryFrom((string) $this->record->role);

        return $new !== null && $new->atLeast(\App\Enums\Role::Editor) && $new !== $old;
    }

    /**
     * D512 (owner approved: "changing a user's role to editor/admin asks first"): the save button asks before a role
     * that opens the desk is given or changed, and names the consequence. The change is logged as before (User model).
     */
    protected function saveQuestion(): ?array
    {
        if (! $this->givesDeskAccess()) {
            return null;
        }
        $role = $this->data['role'] ?? null;
        $new = $role instanceof \App\Enums\Role ? $role : \App\Enums\Role::from((string) $role);

        return [
            __(':name-কে ":role" করবেন?', ['name' => $this->record->name, 'role' => __($new->label())]),
            ($new === \App\Enums\Role::Admin
                ? __('অ্যাডমিন সবকিছু করতে পারেন: চিঠি পাঠানো, ব্যবহারকারী ও ভূমিকা বদলানো, লেখা মোছা, সব সেটিং।')
                : __('ইনি ডেস্ক খুলতে পারবেন: লেখা পড়ে সিদ্ধান্ত দেওয়া, প্রকাশ করা, মন্তব্য ও বার্তা দেখা।'))
                .' '.__('প্রথম বার ঢোকার সময় তাঁকে ২-ধাপ যাচাই চালু করতে হবে। বদলটি কাজের খাতায় লেখা থাকবে।'),
            __('হ্যাঁ, ভূমিকা দিন'),
        ];
    }

    protected function getHeaderActions(): array
    {
        // Admins can't delete their own account from here (avoids locking the desk out).
        return [
            // Staging sends no e-mail, so a new account can't click its link: the owner can mark it as checked.
            \Filament\Actions\Action::make('markVerified')->label(__('ই-মেল যাচাই হয়েছে ধরুন'))->icon('heroicon-o-check-badge')->color('gray')
                ->visible(fn () => auth()->user()?->hasRole(\App\Enums\Role::Admin) && ! $this->record->hasVerifiedEmail())
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->forceFill(['email_verified_at' => now()])->save();
                    \App\Models\AuditLog::record('user.email_marked_verified', $this->record, ['by' => auth()->id()]);
                    \Filament\Notifications\Notification::make()->title(__('যাচাই হয়েছে বলে ধরা হলো'))->success()->send();
                }),
            \Filament\Actions\Action::make('viewAs')->label(__('লেখকের চোখে দেখুন'))->icon('heroicon-o-eye')->color('gray')
                ->visible(fn () => auth()->user()?->hasRole(\App\Enums\Role::Admin) && ($u = $this->record) && ! $u->hasRole(\App\Enums\Role::Editor))
                ->requiresConfirmation()->modalHeading(__('এঁর চোখে সাইটটি দেখুন'))
                ->modalDescription(__('শুধু দেখা যাবে: কিছু বদলানো বা পাঠানো যাবে না। ৩০ মিনিট পরে বা "বন্ধ করুন" টিপলে শেষ হবে।'))
                ->action(fn () => ($to = \App\Http\Middleware\ViewAs::start($this->record)) ? $this->redirect($to) : null),
            // D512 (owner approved): someone who lost their phone gets a fresh start with 2-step sign-in, from the desk
            // (it needed the command line: hatpakha:password --reset-2fa). Admin only, asked first, logged.
            \Filament\Actions\Action::make('reset2fa')->label(__('২-ধাপ যাচাই নতুন করে চালু করান'))->icon('heroicon-o-key')->color('gray')
                ->visible(fn () => (auth()->user()?->hasRole(\App\Enums\Role::Admin) ?? false) && ! $this->record->is(auth()->user())
                    && (filled($this->record->app_authentication_secret) || $this->record->has_email_authentication))
                ->requiresConfirmation()->modalHeading(fn () => __(':name-এর ২-ধাপ যাচাই মুছে নতুন করে চালু করাবেন?', ['name' => $this->record->name]))
                ->modalDescription(__('ফোন হারালে বা অ্যাপ মুছে গেলে এটি করুন। এখনকার অ্যাপ-কোড আর উদ্ধার-কোড আর কাজ করবে না; পরের বার ডেস্কে ঢোকার সময় তিনি নতুন করে ২-ধাপ যাচাই চালু করবেন। পাসওয়ার্ড বদলায় না। আগে নিশ্চিত হোন, অনুরোধটি সত্যিই তাঁরই।'))
                ->modalSubmitActionLabel(__('হ্যাঁ, মুছে নতুন করে চালু করান'))
                ->action(function () {
                    $this->record->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null, 'has_email_authentication' => false])->save();
                    \App\Models\AuditLog::record('user.2fa_reset', $this->record, ['by' => auth()->id(), 'via' => 'desk']);
                    \Filament\Notifications\Notification::make()->title(__('২-ধাপ যাচাই মুছে দেওয়া হয়েছে'))->body(__('পরের বার ডেস্কে ঢোকার সময় তিনি নতুন করে চালু করবেন।'))->success()->send();
                }),
            \App\Filament\Support\DeskLetter::action('mailPerson', fn () => $this->record),   // D430
            \App\Filament\Resources\Users\Tables\UsersTable::gameBlock()->record(fn () => $this->record),   // D245
            \App\Filament\Support\Deleting::page(static::$resource)->hidden(fn () => $this->record->is(auth()->user())),
        ];
    }
}
