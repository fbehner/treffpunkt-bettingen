<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Invitations\InvitationResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\MembershipPerson;
use App\Support\Invitations;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->inviteMembersAction(),
            Action::make('invite')
                ->label('Person einladen')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->url(InvitationResource::getUrl('create')),
            CreateAction::make()->label('Konto direkt anlegen')->color('gray'),
        ];
    }

    /**
     * Vereinsmitglieder aus dem Backoffice einladen. Zeigt Personendaten –
     * deshalb nur mit der Rolle Mitgliederverwaltung.
     */
    private function inviteMembersAction(): Action
    {
        return Action::make('inviteMembers')
            ->label('Vereinsmitglied einladen')
            ->icon(Heroicon::OutlinedUserPlus)
            ->visible(fn () => auth()->user()?->canManageMembers() ?? false)
            ->modalHeading('Vereinsmitglieder einladen')
            ->modalDescription('Die Personen bekommen den üblichen Einladungslink per E-Mail, legen ihr Konto an und erscheinen danach hier. Die Rollen vergebt ihr wie gewohnt nach der Registrierung.')
            ->modalSubmitActionLabel('Einladen')
            ->schema([
                Select::make('people')
                    ->label('Personen')
                    ->multiple()
                    ->searchable()
                    ->required()
                    ->live()
                    ->options(fn () => MembershipPerson::invitable()->mapWithKeys(fn (MembershipPerson $p) => [
                        $p->id => $p->fullName().' – '.$p->accountEmail().' ('.(MembershipPerson::RELATIONS[$p->relation] ?? $p->relation).', Nr. '.$p->membership->number.')',
                    ]))
                    ->afterStateUpdated(function (?array $state, Get $get, Set $set) {
                        // Adressen vorschlagen, schon Eingetipptes behalten
                        $current = (array) $get('emails');
                        $emails = [];
                        foreach (MembershipPerson::with('membership')->whereKey($state ?? [])->get() as $p) {
                            $emails[$p->id] = filled($current[$p->id] ?? null) ? $current[$p->id] : $p->accountEmail();
                        }
                        $set('emails', $emails);
                    })
                    ->helperText('Aus aktiven Mitgliedschaften, noch ohne Konto oder offene Einladung. Bei Paaren könnt ihr beide wählen – auch mit gemeinsamer Adresse.'),
                Section::make('E-Mail-Adressen')
                    ->description('Jede Person bekommt ihre eigene, persönlich adressierte Einladung. Teilt sich ein Paar eine Adresse, wählt bei der Registrierung jede Person einen eigenen Benutzernamen und meldet sich damit an. Eine hier geänderte eigene Adresse wird auch im Backoffice gespeichert.')
                    ->visible(fn (Get $get) => filled($get('people')))
                    ->schema(fn (Get $get) => MembershipPerson::query()
                        ->with('membership.people')
                        ->whereKey((array) $get('people'))
                        ->get()
                        ->map(fn (MembershipPerson $p) => TextInput::make('emails.'.$p->id)
                            ->label($p->fullName())
                            ->email()
                            ->required()
                            ->maxLength(160)
                            ->validationAttribute('E-Mail für '.$p->fullName())
                            ->helperText($p->sharesEmail() ? 'Gemeinsame Adresse – wer sich als zweite Person registriert, wählt einen Benutzernamen.' : null))
                        ->all()),
            ])->action(function (array $data) {
                abort_unless(auth()->user()?->canManageMembers(), 403);

                $invitable = MembershipPerson::invitable()->keyBy('id');
                $sent = [];
                $failed = [];
                foreach ((array) $data['people'] as $id) {
                    $person = $invitable->get((int) $id);
                    $email = trim((string) ($data['emails'][$id] ?? ''));
                    if (! $person || $email === '') {
                        continue;
                    }

                    // Neue eigene Adresse auch im Backoffice festhalten
                    if (blank($person->email) && mb_strtolower($email) !== mb_strtolower((string) $person->membership->email)) {
                        $person->update(['email' => $email]);
                    }

                    $invitation = Invitations::invite($email, $person->fullName(), $person->id);
                    $invitation->sent_at ? $sent[] = $person->fullName() : $failed[] = $person->fullName();
                }

                if ($sent) {
                    Notification::make()->title('Eingeladen: '.implode(', ', $sent))->success()->send();
                }
                if ($failed) {
                    Notification::make()
                        ->title('E-Mail nicht gesendet: '.implode(', ', $failed))
                        ->body('Die Einladungen sind gespeichert. Bitte die E-Mail-Einstellungen prüfen und unter „Einladungen“ erneut senden.')
                        ->danger()->persistent()->send();
                }
            });
    }
}
