<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Phase des Aufbauprojekts (Gantt-Chart). */
class ProjectPhase extends Model
{
    protected $fillable = ['number', 'name', 'starts_on', 'ends_on', 'description'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }

    public function label(): string
    {
        return $this->number.' '.$this->name;
    }

    /** Stichworte, eines pro Zeile. */
    public function points(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->description))));
    }
}
