<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use App\Support\Invitations;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/**
 * Registrierung über einen Einladungslink. Das neue Konto hat keine Rolle,
 * bis ein Webadmin es freischaltet.
 */
class InvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = Invitation::findByToken($token);

        if (! $invitation || ! $invitation->isOpen()) {
            return view('invitation.invalid', ['invitation' => $invitation]);
        }

        return view('invitation.register', [
            'invitation' => $invitation,
            'token' => $token,
            'needsUsername' => User::emailInUse($invitation->email),
        ]);
    }

    public function store(Request $request, string $token): View|RedirectResponse
    {
        $invitation = Invitation::findByToken($token);

        if (! $invitation || ! $invitation->isOpen()) {
            return view('invitation.invalid', ['invitation' => $invitation]);
        }

        // Teilt sich die Adresse ein anderes Konto (z. B. Partner/in), ist ein Benutzername Pflicht.
        $needsUsername = User::emailInUse($invitation->email);
        $request->merge(['username' => User::normalizeUsername($request->input('username'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => [$needsUsername ? 'required' : 'nullable', 'string', 'regex:'.User::USERNAME_PATTERN, 'unique:users,username'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ], [
            'password.confirmed' => 'Die beiden Passwörter stimmen nicht überein.',
            'username.required' => 'Mit dieser E-Mail-Adresse gibt es schon ein Konto (z. B. deiner Partnerin oder deines Partners). Bitte wähle einen eigenen Benutzernamen.',
            'username.regex' => 'Der Benutzername braucht 3–40 Zeichen: Kleinbuchstaben, Ziffern, Punkt, Binde- oder Unterstrich (ohne @).',
            'username.unique' => 'Diesen Benutzernamen gibt es schon. Bitte wähle einen anderen.',
        ], [
            'name' => 'Name',
            'username' => 'Benutzername',
            'password' => 'Passwort',
        ]);

        $user = DB::transaction(function () use ($invitation, $data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $invitation->email,
                'password' => $data['password'],
                'roles' => [],
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $invitation->update(['accepted_at' => now(), 'user_id' => $user->id]);

            return $user;
        });

        Invitations::notifyAdmins($user);

        return redirect()->route('invitation.done');
    }

    public function done(): View
    {
        return view('invitation.done');
    }
}
