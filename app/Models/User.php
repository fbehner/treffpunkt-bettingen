<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Rollen. Ein Konto kann mehrere haben.
     * - admin: Website-Administration (Benutzer, Einstellungen, alle Inhalte)
     * - redaktion: Inhalte der Website bearbeiten
     * - mitglieder: Backoffice – Gesuche, Mitglieder, Beiträge (Personendaten)
     * - reservationen: Backoffice – Raumreservationen (ohne Mitgliederdaten)
     * - projektteam: Projektbereich – Aufgaben, Dateien, Übersichten
     * - projektleitung: Projektbereich – zusätzlich Phasen, Meilensteine, Organigramm
     */
    public const ROLES = [
        'admin' => 'Webadmin',
        'redaktion' => 'Redaktion',
        'mitglieder' => 'Mitgliederverwaltung',
        'reservationen' => 'Reservationen',
        'projektteam' => 'Projektteam',
        'projektleitung' => 'Projektleitung',
    ];

    public const ROLE_HINTS = [
        'admin' => 'Website: Benutzerkonten, Einstellungen und alle Inhalte',
        'redaktion' => 'Website: Seiten, Angebote und Aktuelles bearbeiten',
        'mitglieder' => 'Backoffice: Beitrittsgesuche, Mitglieder und Beiträge',
        'reservationen' => 'Backoffice: Raumreservationen bestätigen und erfassen',
        'projektteam' => 'Projektbereich: Aufgaben, Dateien, Organigramm und Zeitplan',
        'projektleitung' => 'Projektbereich: zusätzlich Phasen, Meilensteine und Organigramm ändern',
    ];

    /** Welche Rollen in welchen Bereich dürfen. */
    public const PANEL_ROLES = [
        'admin' => ['admin', 'redaktion'],
        'backoffice' => ['mitglieder', 'reservationen'],
        'projekt' => ['projektteam', 'projektleitung'],
    ];

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'roles',
        'is_active',
    ];

    /** Standardwerte – gleich wie in der Migration. */
    protected $attributes = [
        'roles' => '["redaktion"]',
        'is_active' => true,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'roles' => 'array',
        ];
    }

    /** Erlaubte Zeichen für Benutzernamen (ohne @, damit sie nie wie eine Adresse aussehen). */
    public const USERNAME_PATTERN = '/^[a-z0-9][a-z0-9._-]{2,39}$/';

    public static function normalizeUsername(?string $value): ?string
    {
        $value = mb_strtolower(trim((string) $value));

        return $value === '' ? null : $value;
    }

    /** Teilt sich das Konto die E-Mail-Adresse mit anderen? Dann ist der Benutzername Pflicht. */
    public static function emailInUse(string $email, ?int $exceptId = null): bool
    {
        return static::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    /**
     * Schlüssel für Passwort-Links: der Benutzername, falls vorhanden – so kommen
     * sich Konten mit gemeinsamer Adresse nicht in die Quere.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->username ?: $this->email;
    }

    /** Wie man sich anmeldet: Benutzername oder E-Mail. */
    public function loginName(): string
    {
        return $this->username ?: $this->email;
    }

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles ?? [], true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function canManageMembers(): bool
    {
        return $this->is_active && $this->hasRole('mitglieder');
    }

    public function canManageReservations(): bool
    {
        return $this->is_active && $this->hasRole('reservationen');
    }

    /** Projektbereich: Aufgaben und Dateien. */
    public function isProjectMember(): bool
    {
        return $this->is_active && ($this->hasRole('projektteam') || $this->hasRole('projektleitung'));
    }

    /** Projektbereich: Phasen, Meilensteine und Organigramm ändern. */
    public function isProjectLead(): bool
    {
        return $this->is_active && $this->hasRole('projektleitung');
    }

    /** Aktive Konten im Projektteam (für Auswahlfelder). */
    public static function projectMembers(): Builder
    {
        return static::query()->where('is_active', true)
            ->where(fn ($q) => $q->whereJsonContains('roles', 'projektteam')->orWhereJsonContains('roles', 'projektleitung'))
            ->orderBy('name');
    }

    /** Nur aktive Konten mit passender Rolle dürfen in einen Bereich. */
    public function canAccessPanel(Panel $panel): bool
    {
        $allowed = self::PANEL_ROLES[$panel->getId()] ?? [];

        return $this->is_active && count(array_intersect($allowed, $this->roles ?? [])) > 0;
    }

    /** Rollen als lesbare Liste. */
    public function roleLabels(): string
    {
        return collect($this->roles ?? [])->map(fn ($r) => self::ROLES[$r] ?? $r)->join(', ');
    }
}
