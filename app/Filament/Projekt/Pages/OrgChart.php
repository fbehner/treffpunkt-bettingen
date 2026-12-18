<?php

namespace App\Filament\Projekt\Pages;

use App\Filament\Projekt\Resources\ProjectUnits\ProjectUnitResource;
use App\Models\ProjectUnit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * Projektorganigramm: Einheiten als Baum, Partner seitlich.
 */
class OrgChart extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Organigramm';

    protected static ?string $title = 'Projektorganigramm';

    protected static ?string $slug = 'organigramm';

    protected static string|UnitEnum|null $navigationGroup = 'Planung';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.projekt.org-chart';

    protected Width|string|null $maxContentWidth = Width::Full;

    public static function canAccess(): bool
    {
        return auth()->user()?->isProjectMember() ?? false;
    }

    /** Alle Einheiten mit Personen und Zahl offener Aufgaben, nach übergeordneter Einheit gruppiert. */
    public function tree(): Collection
    {
        return ProjectUnit::query()
            ->with('members')
            ->withCount(['tasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', 'erledigt')])
            ->orderBy('sort')->orderBy('id')
            ->get()
            ->groupBy(fn (ProjectUnit $u) => $u->parent_id ?? 0);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label('Organigramm bearbeiten')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->url(ProjectUnitResource::getUrl('index'))
                ->visible(ProjectUnitResource::canAccess()),
        ];
    }
}
