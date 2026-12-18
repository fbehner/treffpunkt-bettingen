<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Datei der Projektablage. Liegt auf der nicht öffentlichen Disk „projekt“
 * und ist nur über den geschützten Download im Projektbereich abrufbar.
 */
class ProjectFile extends Model
{
    public const DISK = 'projekt';

    protected $fillable = ['project_folder_id', 'name', 'path', 'mime', 'size', 'description', 'uploaded_by'];

    protected static function booted(): void
    {
        static::deleted(fn (self $file) => Storage::disk(self::DISK)->delete($file->path));
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(ProjectFolder::class, 'project_folder_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function humanSize(): string
    {
        $size = (float) $this->size;
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($size < 1024 || $unit === 'GB') {
                return ($unit === 'B' ? (int) $size : number_format($size, 1, '.', "'")).' '.$unit;
            }
            $size /= 1024;
        }

        return '';
    }
}
