<?php

namespace App\Filament\Support;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\MailRetry;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/**
 * D430 (owner: "we need a way, so from desk we can send email to any writer or user"): one letter to one person,
 * written and sent by the owner. On the users and writers lists and pages, and in পাঠানো চিঠি (with a search for anyone).
 * Never to many at once (bulk mail asks the owner first, CLAUDE.md §3). Each letter is kept in পাঠানো চিঠি and the log.
 */
final class DeskLetter
{
    /** @param  \Closure|null  $who  gives the person from the row or page; null shows a search for anyone */
    public static function action(string $name = 'mailPerson', ?\Closure $who = null): Action
    {
        $to = fn ($record) => $who ? $who($record) : null;

        return Action::make($name)->label(__('ই-মেল পাঠান'))->icon('heroicon-o-envelope')->color('gray')
            ->visible(fn ($record = null) => auth()->user()?->hasRole(Role::Admin) && (! $who || filled($to($record)?->email)))
            ->modalHeading(__('একজনকে ই-মেল'))
            ->modalDescription(__('শুধু এই একজনের কাছে যাবে, "নমস্কার" আর নাম দিয়ে শুরু হবে, শেষে "হাতপাখা সম্পাদকমণ্ডলী"। পাঠানো চিঠিতে রাখা থাকবে।'))
            ->fillForm(['subject' => 'হাতপাখা থেকে একটি চিঠি'])
            ->schema(fn ($record = null) => array_filter([
                $who ? Placeholder::make('to')->label(__('কাকে'))->content(fn () => ($u = $to($record)) ? $u->name.' · '.$u->email.($u->spam_reason ? ' · '.__('স্প্যাম চিহ্নিত') : '') : '') : null,
                $who ? null : Select::make('user')->label(__('কাকে'))->required()->searchable()
                    ->helperText(__('নাম বা ই-মেলের কয়েকটি অক্ষর লিখুন'))
                    ->getSearchResultsUsing(fn (string $search) => User::query()->whereNotNull('email')
                        ->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                        ->orderBy('name')->limit(20)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->name.' · '.$u->email])->all())
                    ->getOptionLabelUsing(fn ($value) => ($u = User::find($value)) ? $u->name.' · '.$u->email : ''),
                TextInput::make('subject')->label(__('বিষয়'))->required()->maxLength(150),
                Textarea::make('message')->label(__('চিঠি'))->required()->rows(8)->maxLength(5000)
                    ->helperText(__('ফাঁকা লাইন দিলে নতুন অনুচ্ছেদ। "নমস্কার, নাম" নিজে থেকে বসবে, লিখবেন না।')),
                TextInput::make('link')->label(__('একটি লিংক (ইচ্ছে হলে)'))->url()->maxLength(500)->placeholder('https://hatpakha.com/…'),
                TextInput::make('button')->label(__('লিংকের বোতামে কী লেখা থাকবে'))->maxLength(40)->placeholder('হাতপাখায় দেখুন'),
            ]))
            ->modalSubmitActionLabel(__('পাঠান'))
            ->action(function (array $data, $record = null) use ($who, $to) {
                $user = $who ? $to($record) : User::find((int) ($data['user'] ?? 0));
                if (! $user || blank($user->email)) {
                    Notification::make()->title(__('এঁর ই-মেল ঠিকানা নেই'))->warning()->send();

                    return;
                }
                $ok = self::send($user, (string) $data['subject'], (string) $data['message'], $data['link'] ?? null, $data['button'] ?? null);
                Notification::make()->title($ok ? __('পাঠানো হয়েছে') : __('এখনই পাঠানো গেল না, একটু পরে চেষ্টা করুন'))->body($ok ? \App\Filament\Support\Done::offLive() : null)->{$ok ? 'success' : 'warning'}()->send();
            });
    }

    public static function send(User $user, string $subject, string $message, ?string $link = null, ?string $button = null): bool
    {
        $link = $link && preg_match('#^https?://#i', $link) ? $link : null;
        $ok = MailRetry::send(fn () => $user->notify(new \App\Notifications\DeskLetter(trim($subject), trim($message), $link, $button ? trim($button) : null)));
        AuditLog::record($ok ? 'user.desk_letter' : 'user.desk_letter_failed', $user, ['by' => auth()->id(), 'subject' => mb_substr(trim($subject), 0, 150)]);

        return $ok;
    }
}
