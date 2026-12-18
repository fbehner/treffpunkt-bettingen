<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Ordner der Dateiablage im Projektbereich. */
class ProjectFolder extends Model
{
    protected $fillable = ['parent_id', 'name'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ProjectFile::class);
    }

    public function isEmpty(): bool
    {
        return ! $this->children()->exists() && ! $this->files()->exists();
    }

    /** Pfad von der Ablage bis zu diesem Ordner. */
    public function trail(): array
    {
        $trail = [];
        for ($folder = $this; $folder; $folder = $folder->parent) {
            array_unshift($trail, $folder);
        }

        return $trail;
    }
}
