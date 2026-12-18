<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/** Neues Passwort setzen – im Feld steht E-Mail oder Benutzername des Kontos. */
class ResetPassword extends BaseResetPassword
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Konto (E-Mail oder Benutzername)')
            ->disabled()
            ->autofocus();
    }
}
