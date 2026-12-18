<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(['name', 'username'])
                    ->weight('bold')
                    ->description(fn (User $record) => $record->username ? 'Benutzername: '.$record->username : null),
                TextColumn::make('email')
                    ->label('E-Mail')
                    ->searchable(),
                TextColumn::make('roles')
                    ->label('Rollen')
                    ->placeholder('wartet auf Freigabe')
                    ->formatStateUsing(fn (string $state) => User::ROLES[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'admin' => 'danger',
                        'mitglieder' => 'success',
                        'reservationen' => 'info',
                        default => 'gray',
                    }),
                IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
