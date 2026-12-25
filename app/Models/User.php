<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use SensitiveParameter;

#[Fillable(['name', 'email', 'password', 'role', 'spam_reason', 'is_reviewer', 'site_locale'])]
#[Hidden(['password', 'legacy_password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** D166: reading history is on until the reader switches it off (same default as the database). */
    protected $attributes = ['reading_history' => true, 'is_reviewer' => false, 'board_hidden' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'seen_at' => 'datetime',          // part D: the last time a signed-in reader was here, and the visit before it
            'seen_before_at' => 'datetime',
            'terms_accepted_at' => 'datetime',   // D399
            'password' => 'hashed',
            'role' => Role::class,
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
            'has_email_authentication' => 'boolean',
            'mail_opt_out' => 'boolean',
            'reading_history' => 'boolean',
            'is_reviewer' => 'boolean',
            'board_hidden' => 'boolean',
            'adda_blocked_at' => 'datetime',   // D420: লেখকের আড্ডা
            'adda_mail_off' => 'boolean',
            'adda_seen_at' => 'datetime',
            'bot_reasons' => 'array',
            'bot_checked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Role changes made by a signed-in person (the /desk Users screen) are logged, like console changes.
        static::updated(function (self $user) {
            if ($user->wasChanged('role') && auth()->check()) {
                AuditLog::record('user.role_changed', $user, ['from' => $user->getOriginal('role')?->value ?? $user->getOriginal('role'), 'to' => $user->role?->value, 'via' => 'desk']);
            }
            if ($user->wasChanged('is_reviewer') && auth()->check()) {   // D168
                AuditLog::record($user->is_reviewer ? 'user.reviewer_on' : 'user.reviewer_off', $user, ['by' => auth()->id()]);
            }
        });
    }

    /** Public-site emails in Bengali (the /desk panel sends its own reset email). */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordBn($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        if (\App\Http\Controllers\AccountController::verificationRequired()) {
            $this->notify(new \App\Notifications\VerifyEmailBn);
        }
    }

    public function author(): HasOne
    {
        return $this->hasOne(Author::class);
    }

    public function hasRole(Role $role): bool
    {
        return ($this->role ?? Role::Reader)->atLeast($role);
    }

    /** Only editors and above may open the admin panel (docs/SECURITY.md §3). */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasRole(Role::Editor);
    }

    // --- Filament app-based 2FA (mandatory for panel users) ---

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    // --- Filament email 2FA (one-time code sent to the user's email) ---

    public function hasEmailAuthentication(): bool
    {
        return (bool) $this->has_email_authentication;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        $this->has_email_authentication = $condition;
        $this->save();
    }
}
