<?php

namespace App\Filament\Projekt\Pages;

use App\Filament\Projekt\Resources\ProjectTasks\Schemas\ProjectTaskForm;
use App\Models\ProjectTask;
use App\Models\ProjectUnit;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Kanban-Board: Aufgaben nach Status, verschiebbar per Ziehen.
 */
class TaskBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?string $navigationLabel = 'Aufgaben-Board';

    protected static ?string $title = 'Aufgaben-Board';

    protected static ?string $slug = 'aufgaben-board';

    protected static string|UnitEnum|null $navigationGroup = 'Planung';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.projekt.task-board';

    protected Width|string|null $maxContentWidth = Width::Full;

    /** Filter: Arbeitspaket-ID, „mine“ für eigene Aufgaben. */
    #[Url(as: 'paket')]
    public ?string $unit = null;

    #[Url]
    public ?string $person = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isProjectMember() ?? false;
    }

    /** Aufgaben je Status-Spalte. */
    public function columns(): array
    {
        $tasks = ProjectTask::query()
            ->with(['assignee', 'unit'])
            ->when($this->unit, fn ($q) => $q->where('project_unit_id', $this->unit))
            ->when($this->person === 'mine', fn ($q) => $q->where('assignee_id', auth()->id()))
            ->when($this->person === 'none', fn ($q) => $q->whereNull('assignee_id'))
            ->when(is_numeric($this->person), fn ($q) => $q->where('assignee_id', $this->person))
            // Erledigte nur der letzten 30 Tage, damit die Spalte überschaubar bleibt
            ->where(fn ($q) => $q->where('status', '!=', 'erledigt')->orWhere('completed_at', '>=', now()->subDays(30))->orWhereNull('completed_at'))
            ->orderByRaw('case when due_on is null then 1 else 0 end')
            ->orderBy('due_on')
            ->orderBy('id')
            ->get()
            ->groupBy('status');

        return collect(ProjectTask::STATUSES)
            ->map(fn (string $label, string $status) => ['label' => $label, 'tasks' => $tasks->get($status, new Collection)])
            ->all();
    }

    public function unitOptions(): array
    {
        return ProjectUnit::options();
    }

    public function personOptions(): array
    {
        return User::projectMembers()->pluck('name', 'id')->all();
    }

    /** Per Ziehen in eine andere Spalte verschoben. */
    public function moveTask(int $taskId, string $status): void
    {
        abort_unless(array_key_exists($status, ProjectTask::STATUSES), 422);

        $task = ProjectTask::findOrFail($taskId);
        if ($task->status !== $status) {
            $task->update(['status' => $status]);
            Notification::make()->title('„'.$task->title.'“: '.$task->statusLabel())->success()->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createTask')
                ->label('Aufgabe erfassen')
                ->icon(Heroicon::OutlinedPlus)
                ->modalHeading('Aufgabe erfassen')
                ->modalSubmitActionLabel('Erfassen')
                ->modalWidth(Width::TwoExtraLarge)
                ->schema(ProjectTaskForm::components())
                ->fillForm(fn () => ['status' => 'offen', 'project_unit_id' => $this->unit])
                ->action(function (array $data) {
                    ProjectTask::create($data);
                    Notification::make()->title('Aufgabe erfasst')->success()->send();
                }),
        ];
    }

    /** Karte anklicken: Aufgabe bearbeiten. */
    public function editTaskAction(): Action
    {
        return Action::make('editTask')
            ->modalHeading('Aufgabe bearbeiten')
            ->modalSubmitActionLabel('Speichern')
            ->modalWidth(Width::TwoExtraLarge)
            ->schema(ProjectTaskForm::components())
            ->fillForm(fn (array $arguments) => ProjectTask::findOrFail($arguments['task'])->attributesToArray())
            ->action(function (array $data, array $arguments) {
                ProjectTask::findOrFail($arguments['task'])->update($data);
                Notification::make()->title('Gespeichert')->success()->send();
            });
    }
}
