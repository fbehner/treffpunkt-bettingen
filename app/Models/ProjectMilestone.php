<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Entscheidpunkt oder Termin im Aufbauprojekt (z. B. E1–E3, EGV). */
class ProjectMilestone extends Model
{
    protected $fillable = ['code', 'name', 'due_on', 'description', 'is_done'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'is_done' => 'boolean'];
    }

    public function label(): string
    {
        return trim(($this->code ? $this->code.' ' : '').$this->name);
    }
}
