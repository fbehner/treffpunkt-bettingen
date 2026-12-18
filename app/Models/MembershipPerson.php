<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Eine Person einer Mitgliedschaft.
 */
class MembershipPerson extends Model
{
    protected $table = 'membership_people';

    public const RELATIONS = [
        'haupt' => 'Hauptperson',
        'partner' => 'Partner/in',
        'kind' => 'Kind',
        'kontakt' => 'Kontaktperson (Verein)',
    ];

    protected $fillable = [
        'membership_id', 'relation', 'first_name', 'last_name', 'birthdate', 'birth_year',
        'email', 'phone', 'sort',
    ];

    protected $casts = [
        'birthdate' => 'date',
        'birth_year' => 'integer',
    ];

    protected static function booted(): void
    {
        // Jahrgang aus dem Geburtsdatum ableiten.
        static::saving(function (MembershipPerson $person) {
            if ($person->birthdate) {
                $person->birth_year = (int) $person->birthdate->format('Y');
            }
        });
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /**
     * E-Mail für ein Benutzerkonto: eigene Adresse, bei Haupt- und Kontaktperson
     * sonst die der Mitgliedschaft (bei Partner/Kind nie – die gehört jemand anderem).
     */
    public function accountEmail(): ?string
    {
        $email = $this->email ?: (in_array($this->relation, ['haupt', 'kontakt'], true) ? $this->membership?->email : null);

        return filled($email) ? trim($email) : null;
    }

    /**
     * Personen aktiver Mitgliedschaften, die noch kein Konto und keine offene
     * Einladung haben – Auswahl für „Vereinsmitglied einladen“.
     */
    public static function invitable(): Collection
    {
        $taken = User::query()->pluck('email')
            ->merge(Invitation::query()->open()->pluck('email'))
            ->map(fn ($e) => mb_strtolower(trim($e)))
            ->flip();

        return static::query()
            ->with('membership')
            ->whereHas('membership', fn ($q) => $q->active())
            ->orderBy('last_name')->orderBy('first_name')
            ->get()
            ->filter(fn (self $p) => $p->accountEmail() && ! $taken->has(mb_strtolower($p->accountEmail())))
            ->unique(fn (self $p) => mb_strtolower($p->accountEmail()))
            ->values();
    }

    /** Alter in Jahren; nur mit Jahrgang ungefähr (Alter am Jahresende). */
    public function age(): ?int
    {
        if ($this->birthdate) {
            return $this->birthdate->age;
        }

        return $this->birth_year ? (int) now()->year - $this->birth_year : null;
    }
}
