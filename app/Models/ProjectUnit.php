<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Einheit im Organigramm des Aufbauprojekts: Gremium, Projektleitung,
 * Arbeitspaket oder Partner. Arbeitspakete gruppieren die Aufgaben.
 */
class ProjectUnit extends Model
{
    public const KINDS = [
        'gremium' => 'Gremium',
        'leitung' => 'Leitung',
        'arbeitspaket' => 'Arbeitspaket',
        'partner' => 'Partner',
    ];

    protected $fillable = ['parent_id', 'kind', 'code', 'name', 'description', 'planned_size', 'external_people', 'color', 'sort'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_unit_user')->orderBy('name');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }

    /** Kurzbezeichnung für Listen, z. B. „AP1 Betrieb“. */
    public function label(): string
    {
        return trim(($this->code ? $this->code.' ' : '').$this->name);
    }

    /** Personen ohne Konto, eine pro Zeile. */
    public function externalPeople(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->external_people))));
    }

    /** Alle Einheiten für Auswahlfelder, Arbeitspakete zuerst. */
    public static function options(): array
    {
        return static::query()
            ->orderByRaw("case when kind = 'arbeitspaket' then 0 else 1 end")
            ->orderBy('sort')->orderBy('id')
            ->get()
            ->mapWithKeys(fn (self $u) => [$u->id => $u->label()])
            ->all();
    }
}
