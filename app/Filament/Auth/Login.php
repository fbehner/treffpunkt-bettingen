<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * Anmeldung mit E-Mail-Adresse oder Benutzername (für alle Bereiche).
 * Die Zuordnung macht App\Auth\LoginUserProvider.
 */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('E-Mail oder Benutzername')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }
}
