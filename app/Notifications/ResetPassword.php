<?php

namespace App\Notifications;

use Filament\Auth\Notifications\ResetPassword as FilamentResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Link zum Zurücksetzen des Passworts – deutsch, spricht die Person mit Namen an
 * und nennt den Benutzernamen (wichtig, wenn sich ein Paar eine Adresse teilt).
 */
class ResetPassword extends FilamentResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        $mail = (new MailMessage)
            ->subject('Passwort zurücksetzen'.($notifiable->username ? ' für '.$notifiable->name : ''))
            ->greeting('Hallo '.$notifiable->name)
            ->line('Du bekommst diese E-Mail, weil für dein Konto beim Treffpunkt Bettingen ein neues Passwort angefordert wurde.')
            ->action('Passwort zurücksetzen', $this->resetUrl($notifiable))
            ->line("Der Link ist {$minutes} Minuten gültig.");

        if ($notifiable->username) {
            $mail->line('Der Link gilt für das Konto mit dem Benutzernamen „'.$notifiable->username.'“.');
        }

        return $mail
            ->line('Falls du kein neues Passwort angefordert hast, kannst du diese E-Mail einfach ignorieren.')
            ->salutation("Herzliche Grüsse\nVerein Treffpunkt Bettingen");
    }
}
