<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Anmeldung mit E-Mail oder Benutzername. Paare können sich eine E-Mail-Adresse
 * teilen; dann entscheidet das Passwort, welches Konto gemeint ist.
 *
 * Im Feld „email“ (Anmeldung, Passwort-Link) darf auch ein Benutzername stehen –
 * er enthält nie ein @.
 */
class LoginUserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $login = $credentials['email'] ?? null;

        if (! is_string($login) || $login === '') {
            return parent::retrieveByCredentials($credentials);
        }

        $login = mb_strtolower(trim($login));
        $query = $this->newModelQuery();

        if (! str_contains($login, '@')) {
            return $query->where('username', $login)->first();
        }

        $users = $query->whereRaw('lower(email) = ?', [$login])->orderBy('id')->get();

        if ($users->count() <= 1) {
            return $users->first();
        }

        // Gemeinsame Adresse: mit Passwort das passende Konto suchen …
        if (isset($credentials['password']) && ! isset($credentials['token'])) {
            foreach ($users as $user) {
                if ($this->validateCredentials($user, $credentials)) {
                    return $user;
                }
            }

            return $users->first();
        }

        // … sonst (Passwort-Link) das Konto ohne Benutzernamen; die anderen laufen über ihren Namen.
        return $users->firstWhere('username', null) ?? $users->first();
    }
}
