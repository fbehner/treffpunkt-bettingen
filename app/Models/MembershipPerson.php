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
     * E-Mail für ein Benutzerkonto: eigene Adresse, sonst die der Mitgliedschaft
     * (bei Kindern nie). Paare dürfen sich eine Adresse teilen – jedes Konto
     * bekommt dann einen eigenen Benutzernamen.
     */
    public function accountEmail(): ?string
    {
        $email = $this->email ?: ($this->relation !== 'kind' ? $this->membership?->email : null);

        return filled($email) ? trim($email) : null;
    }

    /**
     * Auswahl für „Vereinsmitglied einladen“: Personen aktiver Mitgliedschaften
     * mit E-Mail-Adresse, die noch kein Konto und keine offene Einladung haben.
     *
     * Ob jemand schon ein Konto hat: über die Einladung (Person gemerkt), sonst
     * über die Adresse – bei einer gemeinsamen Adresse zusätzlich über den Namen.
     */
    public static function invitable(): Collection
    {
        $invitedIds = Invitation::query()
            ->whereNotNull('membership_person_id')
            ->where(fn ($q) => $q->whereNotNull('accepted_at')->orWhere('expires_at', '>', now()))
            ->pluck('membership_person_id')
            ->flip();

        $usersByEmail = User::query()->get(['email', 'name'])
            ->groupBy(fn (User $u) => mb_strtolower(trim($u->email)));

        $people = static::query()
            ->with('membership.people')
            ->whereHas('membership', fn ($q) => $q->active())
            ->orderBy('last_name')->orderBy('first_name')
            ->get();

        return $people
            ->filter(function (self $p) use ($invitedIds, $usersByEmail) {
                $email = $p->accountEmail();
                if (! $email || $invitedIds->has($p->id)) {
                    return false;
                }

                $users = $usersByEmail->get(mb_strtolower($email));
                if (! $users) {
                    return true;
                }

                $shared = $p->membership->people
                    ->filter(fn (self $other) => $other->id !== $p->id && mb_strtolower((string) $other->accountEmail()) === mb_strtolower($email))
                    ->isNotEmpty();

                // Eigene Adresse mit Konto → hat schon eines. Gemeinsame Adresse → nur bei gleichem Namen.
                return $shared && ! $users->contains(fn (User $u) => mb_strtolower(trim($u->name)) === mb_strtolower($p->fullName()));
            })
            ->values();
    }

    /** Teilt die Person ihre Adresse mit anderen Personen der Mitgliedschaft oder einem bestehenden Konto? */
    public function sharesEmail(): bool
    {
        $email = mb_strtolower((string) $this->accountEmail());

        return $email !== '' && (
            User::emailInUse($email)
            || $this->membership->people->contains(fn (self $o) => $o->id !== $this->id && mb_strtolower((string) $o->accountEmail()) === $email)
        );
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
