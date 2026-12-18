<?php

namespace App\Models;

use App\Support\ProjectMails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aufgabe im Aufbauprojekt: verantwortliche Person, Termin, Status.
 * Erscheint im Kanban-Board und – mit Termin – im Gantt-Chart.
 */
class ProjectTask extends Model
{
    /** Spalten des Kanban-Boards in dieser Reihenfolge. */
    public const STATUSES = [
        'offen' => 'Offen',
        'in_arbeit' => 'In Arbeit',
        'blockiert' => 'Blockiert',
        'erledigt' => 'Erledigt',
    ];

    public const STATUS_COLORS = [
        'offen' => 'gray',
        'in_arbeit' => 'info',
        'blockiert' => 'danger',
        'erledigt' => 'success',
    ];

    protected $fillable = ['title', 'description', 'status', 'project_unit_id', 'project_phase_id', 'assignee_id', 'created_by', 'starts_on', 'due_on', 'sort'];

    protected $attributes = ['status' => 'offen'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'due_on' => 'date', 'completed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $task) {
            $task->created_by ??= auth()->id();
        });

        static::saving(function (self $task) {
            if ($task->isDirty('status')) {
                $task->completed_at = $task->status === 'erledigt' ? now() : null;
            }
        });

        // Neue verantwortliche Person per E-Mail informieren (nie sich selbst).
        static::created(fn (self $task) => $task->notifyAssignee());
        static::updated(function (self $task) {
            if ($task->wasChanged('assignee_id')) {
                $task->notifyAssignee();
            }
        });
    }

    private function notifyAssignee(): void
    {
        if ($this->assignee_id && (int) $this->assignee_id !== auth()->id()) {
            ProjectMails::taskAssigned($this);
        }
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProjectUnit::class, 'project_unit_id');
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(ProjectPhase::class, 'project_phase_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '!=', 'erledigt');
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'erledigt' && $this->due_on && $this->due_on->lt(today());
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
