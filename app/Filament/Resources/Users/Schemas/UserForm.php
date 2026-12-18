<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Zugang zur Verwaltung')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('email')
                            ->label('E-Mail')
                            ->email()
                            ->required()
                            ->live(onBlur: true)
                            ->helperText('Paare dürfen sich eine Adresse teilen – dann braucht das Konto einen Benutzernamen.'),
                        TextInput::make('username')
                            ->label('Benutzername')
                            ->maxLength(40)
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) {
                                if (filled($value) && ! preg_match(User::USERNAME_PATTERN, (string) User::normalizeUsername($value))) {
                                    $fail('3–40 Zeichen: Buchstaben, Ziffern, Punkt, Binde- oder Unterstrich (ohne @).');
                                }
                            })
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state) => User::normalizeUsername($state))
                            ->required(fn (Get $get, ?User $record) => filled($get('email')) && User::emailInUse((string) $get('email'), $record?->getKey()))
                            ->validationMessages([
                                'required' => 'Diese E-Mail-Adresse hat schon ein anderes Konto – bitte einen Benutzernamen angeben.',
                            ])
                            ->helperText('Zum Anmelden statt der E-Mail-Adresse. Pflicht, wenn sich mehrere Konten eine Adresse teilen.'),
                        CheckboxList::make('roles')
                            ->label('Rollen')
                            ->options(User::ROLES)
                            ->descriptions(User::ROLE_HINTS)
                            ->default(['redaktion'])
                            ->required()
                            ->minItems(1)
                            ->columnSpanFull()
                            // Eigenes Webadmin-Recht nicht versehentlich entfernen (sonst sperrt man sich aus).
                            ->rule(fn (?User $record) => function (string $attribute, mixed $value, \Closure $fail) use ($record) {
                                if ($record?->is(auth()->user()) && $record->isAdmin() && ! in_array('admin', (array) $value, true)) {
                                    $fail('Das eigene Webadmin-Recht kann man nicht selbst entfernen.');
                                }
                            }),
                        Toggle::make('is_active')
                            ->label('Aktiv')
                            ->helperText('Deaktivierte Konten können sich nicht mehr anmelden.')
                            ->default(true)
                            ->inline(false),
                        TextInput::make('password')
                            ->label(fn (string $operation) => $operation === 'create' ? 'Passwort' : 'Neues Passwort')
                            ->helperText(fn (string $operation) => $operation === 'edit' ? 'Leer lassen, um das Passwort nicht zu ändern.' : 'Mindestens 10 Zeichen.')
                            ->password()
                            ->revealable()
                            ->minLength(10)
                            ->required(fn (string $operation) => $operation === 'create')
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->dehydrateStateUsing(fn (string $state) => Hash::make($state))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
