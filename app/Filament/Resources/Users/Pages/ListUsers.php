<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Invitations\InvitationResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\MembershipPerson;
use App\Support\Invitations;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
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
                    ->options(fn () => MembershipPerson::invitable()
                        ->mapWithKeys(fn (MembershipPerson $p) => [$p->id => $p->fullName().' – '.$p->accountEmail()]))
                    ->helperText('Aus aktiven Mitgliedschaften, mit E-Mail-Adresse, noch ohne Konto oder offene Einladung.'),
            ])
            ->action(function (array $data) {
                abort_unless(auth()->user()?->canManageMembers(), 403);

                $invitable = MembershipPerson::invitable()->keyBy('id');
                $sent = [];
                $failed = [];
                foreach ((array) $data['people'] as $id) {
                    $person = $invitable->get((int) $id);
                    if (! $person) {
                        continue;
                    }
                    $invitation = Invitations::invite($person->accountEmail(), $person->fullName());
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
