<?php

namespace App\Filament\Projekt\Pages;

use App\Models\ProjectFile;
use App\Models\ProjectFolder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Dateiablage des Projektteams mit Ordnern. Dateien liegen nicht öffentlich
 * (Disk „projekt“) und werden über eine geschützte Route ausgeliefert.
 */
class Files extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?string $navigationLabel = 'Dateiablage';

    protected static ?string $title = 'Dateiablage';

    protected static ?string $slug = 'dateien';

    protected static string|UnitEnum|null $navigationGroup = 'Ablage';

    protected string $view = 'filament.projekt.files';

    /** Geöffneter Ordner, leer = oberste Ebene. */
    #[Url(as: 'ordner')]
    public ?int $folder = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isProjectMember() ?? false;
    }

    public function mount(): void
    {
        if ($this->folder && ! ProjectFolder::whereKey($this->folder)->exists()) {
            $this->folder = null;
        }
    }

    public function currentFolder(): ?ProjectFolder
    {
        return $this->folder ? ProjectFolder::find($this->folder) : null;
    }

    public function subfolders()
    {
        return ProjectFolder::query()
            ->where('parent_id', $this->folder)
            ->withCount(['files', 'children'])
            ->orderBy('name')
            ->get();
    }

    public function openFolder(?int $id): void
    {
        $this->folder = $id;
        $this->resetTable();
    }

    public static function canDeleteFile(ProjectFile $file): bool
    {
        $user = auth()->user();

        return $user?->isProjectLead() || $file->uploaded_by === $user?->id;
    }

    public static function folderOptions(): array
    {
        $options = [];
        $walk = function ($parentId, $prefix) use (&$walk, &$options) {
            foreach (ProjectFolder::where('parent_id', $parentId)->orderBy('name')->get() as $f) {
                $options[$f->id] = $prefix.$f->name;
                $walk($f->id, $prefix.$f->name.' / ');
            }
        };
        $walk(null, '');

        return $options;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ProjectFile::query()->with('uploader')->where('project_folder_id', $this->folder))
            ->defaultSort('name')
            ->emptyStateHeading('Keine Dateien in diesem Ordner')
            ->emptyStateDescription('Mit „Dateien hochladen“ fügt ihr hier Dateien hinzu.')
            ->emptyStateIcon(Heroicon::OutlinedDocument)
            ->columns([
                TextColumn::make('name')
                    ->label('Datei')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->icon(Heroicon::OutlinedDocument)
                    ->url(fn (ProjectFile $record) => route('filament.projekt.dateien.download', ['file' => $record, 'ansehen' => 1]))
                    ->openUrlInNewTab()
                    ->description(fn (ProjectFile $record) => $record->description)
                    ->wrap(),
                TextColumn::make('size')
                    ->label('Grösse')
                    ->formatStateUsing(fn (ProjectFile $record) => $record->humanSize())
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('uploader.name')
                    ->label('Hochgeladen von')
                    ->placeholder('–'),
                TextColumn::make('created_at')
                    ->label('Am')
                    ->dateTime('d.m.Y H:i', config('app.timezone'))
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('download')
                    ->label('Herunterladen')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->iconButton()
                    ->url(fn (ProjectFile $record) => route('filament.projekt.dateien.download', $record)),
                EditAction::make()
                    ->iconButton()
                    ->modalHeading('Datei bearbeiten')
                    ->schema([
                        TextInput::make('name')->label('Dateiname')->required()->maxLength(200),
                        Select::make('project_folder_id')->label('Ordner')->options(fn () => self::folderOptions())->placeholder('– oberste Ebene –'),
                        Textarea::make('description')->label('Beschreibung')->rows(2),
                    ]),
                DeleteAction::make()
                    ->iconButton()
                    ->visible(fn (ProjectFile $record) => self::canDeleteFile($record)),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')
                ->label('Dateien hochladen')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Dateien hochladen')
                ->modalSubmitActionLabel('Hochladen')
                ->schema([
                    FileUpload::make('files')
                        ->label('Dateien')
                        ->multiple()
                        ->required()
                        ->disk(ProjectFile::DISK)
                        ->directory(fn () => now()->format('Y/m'))
                        ->visibility('private')
                        ->storeFileNamesIn('names')
                        ->maxSize(40960)
                        ->helperText('Höchstens 40 MB pro Datei.'),
                    Textarea::make('description')->label('Beschreibung (optional, gilt für alle)')->rows(2),
                ])
                ->action(function (array $data) {
                    $disk = Storage::disk(ProjectFile::DISK);
                    foreach ((array) $data['files'] as $path) {
                        ProjectFile::create([
                            'project_folder_id' => $this->folder,
                            'name' => $data['names'][$path] ?? basename($path),
                            'path' => $path,
                            'mime' => $disk->mimeType($path) ?: null,
                            'size' => $disk->size($path),
                            'description' => $data['description'] ?? null,
                            'uploaded_by' => auth()->id(),
                        ]);
                    }
                    Notification::make()->title(count((array) $data['files']).' Datei(en) hochgeladen')->success()->send();
                }),
            Action::make('newFolder')
                ->label('Neuer Ordner')
                ->icon(Heroicon::OutlinedFolderPlus)
                ->color('gray')
                ->schema([TextInput::make('name')->label('Name')->required()->maxLength(100)])
                ->action(function (array $data) {
                    ProjectFolder::create(['parent_id' => $this->folder, 'name' => $data['name']]);
                }),
            ActionGroup::make([
                Action::make('renameFolder')
                    ->label('Umbenennen')
                    ->icon(Heroicon::OutlinedPencil)
                    ->color('gray')
                    ->visible(fn () => $this->folder !== null)
                    ->fillForm(fn () => ['name' => $this->currentFolder()?->name])
                    ->schema([TextInput::make('name')->label('Name')->required()->maxLength(100)])
                    ->action(fn (array $data) => $this->currentFolder()?->update(['name' => $data['name']])),
                Action::make('deleteFolder')
                    ->label('Löschen')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Nur leere Ordner lassen sich löschen.')
                    ->visible(fn () => $this->folder !== null)
                    ->action(function () {
                        $folder = $this->currentFolder();
                        if (! $folder) {
                            return;
                        }
                        if (! $folder->isEmpty()) {
                            Notification::make()->title('Der Ordner ist nicht leer.')->danger()->send();

                            return;
                        }
                        $parent = $folder->parent_id;
                        $folder->delete();
                        $this->openFolder($parent);
                    }),
            ])
                ->label('Ordner')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->button()
                ->color('gray')
                ->visible(fn () => $this->folder !== null),
        ];
    }
}
