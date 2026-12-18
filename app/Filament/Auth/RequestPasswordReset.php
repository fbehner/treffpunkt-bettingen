<?php

namespace App\Filament\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Password;
use SensitiveParameter;

/**
 * „Passwort vergessen“ mit E-Mail oder Benutzername. Teilen sich mehrere Konten
 * eine Adresse, bekommt jedes seinen eigenen Link (mit Namen angesprochen).
 */
class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('E-Mail oder Benutzername')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    public function request(): void
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return;
        }

        $login = mb_strtolower(trim((string) $this->form->getState()['email']));

        // Schlüssel je Konto: Benutzername oder E-Mail (siehe User::getEmailForPasswordReset)
        $keys = str_contains($login, '@')
            ? User::query()->whereRaw('lower(email) = ?', [$login])->get()->map->getEmailForPasswordReset()->unique()->all()
            : [$login];

        $status = Password::INVALID_USER;
        foreach ($keys ?: [$login] as $key) {
            $result = Password::broker(Filament::getAuthPasswordBroker())->sendResetLink(
                ['email' => $key],
                function (CanResetPassword $user, #[SensitiveParameter] string $token): void {
                    if (! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
                        return;
                    }

                    $notification = app(ResetPasswordNotification::class, ['token' => $token]);
                    $notification->url = Filament::getResetPasswordUrl($token, $user);
                    $user->notify($notification);

                    event(new PasswordResetLinkSent($user));
                },
            );

            if ($result === Password::RESET_LINK_SENT || $status !== Password::RESET_LINK_SENT) {
                $status = $result;
            }
        }

        if ($status !== Password::RESET_LINK_SENT) {
            $this->getFailureNotification($status)?->send();

            return;
        }

        $this->getSentNotification($status)?->send();
        $this->form->fill();
    }
}
