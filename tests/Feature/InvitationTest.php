<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Filament\Resources\Invitations\Pages\CreateInvitation;
use App\Filament\Resources\Invitations\Pages\ListInvitations;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Mail\AccessGranted;
use App\Mail\NewUserRegistered;
use App\Mail\UserInvitation;
use App\Models\Invitation;
use App\Models\Membership;
use App\Models\MembershipPerson;
use App\Models\User;
use App\Notifications\ResetPassword;
use Database\Seeders\ContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Mail::fake();
        $this->seed(ContentSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->admin = User::factory()->create(['name' => 'Frank', 'roles' => ['admin']]);
    }

    /** Einladung über die Verwaltung anlegen und den Link aus der E-Mail holen. */
    private function invite(string $email = 'neu@example.test'): string
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateInvitation::class)
            ->fillForm(['email' => $email, 'name' => 'Nina'])
            ->call('create')
            ->assertHasNoFormErrors();

        $link = null;
        Mail::assertSent(UserInvitation::class, function (UserInvitation $mail) use ($email, &$link) {
            $link = $mail->link;

            return $mail->hasTo($email);
        });
        auth()->logout();

        return parse_url($link, PHP_URL_PATH);
    }

    public function test_ganzer_ablauf_einladen_registrieren_freischalten(): void
    {
        $path = $this->invite();

        $this->get($path)->assertOk()->assertSee('neu@example.test')->assertSee('Konto anlegen');

        $this->post($path, [
            'name' => 'Nina Neu',
            'password' => 'ein-sicheres-passwort',
            'password_confirmation' => 'ein-sicheres-passwort',
        ])->assertRedirect(route('invitation.done'));

        $user = User::where('email', 'neu@example.test')->firstOrFail();
        $this->assertSame([], $user->roles);
        $this->assertNotNull(Invitation::sole()->accepted_at);
        Mail::assertSent(NewUserRegistered::class, fn ($m) => $m->hasTo($this->admin->email));

        // Ohne Rolle kein Zugang.
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/backoffice')->assertForbidden();

        // Webadmin weist Rollen zu → Person wird informiert.
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);
        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm(['roles' => ['mitglieder']])
            ->call('save')
            ->assertHasNoFormErrors();

        Mail::assertSent(AccessGranted::class, fn ($m) => $m->hasTo('neu@example.test'));
        $this->actingAs($user->fresh())->get('/backoffice')->assertOk();
    }

    public function test_link_funktioniert_nur_einmal(): void
    {
        $path = $this->invite();
        $data = ['name' => 'Nina', 'password' => 'ein-sicheres-passwort', 'password_confirmation' => 'ein-sicheres-passwort'];

        $this->post($path, $data)->assertRedirect();
        $this->get($path)->assertOk()->assertSee('schon genutzt');
        $this->post($path, $data)->assertOk()->assertSee('schon genutzt');

        $this->assertSame(1, User::where('email', 'neu@example.test')->count());
    }

    public function test_abgelaufener_oder_falscher_link(): void
    {
        $path = $this->invite();
        $this->travel(Invitation::VALID_DAYS + 1)->days();

        $this->get($path)->assertOk()->assertSee('nicht mehr gültig');
        $this->get('/einladung/falsches-token')->assertOk()->assertSee('nicht mehr gültig');
    }

    public function test_passwort_wird_geprueft(): void
    {
        $path = $this->invite();

        $this->post($path, ['name' => 'Nina', 'password' => 'kurz', 'password_confirmation' => 'kurz'])
            ->assertSessionHasErrors('password');
        $this->post($path, ['name' => 'Nina', 'password' => 'ein-sicheres-passwort', 'password_confirmation' => 'anders-passwort'])
            ->assertSessionHasErrors('password');

        $this->assertSame(0, User::where('email', 'neu@example.test')->count());
    }

    public function test_keine_doppelten_einladungen_oder_konten(): void
    {
        $this->invite('neu@example.test');
        $this->actingAs($this->admin);

        Livewire::test(CreateInvitation::class)
            ->fillForm(['email' => 'neu@example.test'])
            ->call('create')
            ->assertHasFormErrors(['email']);

        Livewire::test(CreateInvitation::class)
            ->fillForm(['email' => $this->admin->email])
            ->call('create')
            ->assertHasFormErrors(['email']);
    }

    public function test_nur_webadmins_duerfen_einladen(): void
    {
        $redaktion = User::factory()->create(['roles' => ['redaktion']]);

        $this->actingAs($redaktion)->get('/admin/invitations')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/invitations')->assertOk();
        $this->actingAs($this->admin)->get('/admin/invitations/create')->assertOk();
    }

    public function test_token_wird_nicht_im_klartext_gespeichert(): void
    {
        $path = $this->invite();
        $token = basename($path);

        $this->assertNotSame($token, Invitation::sole()->token_hash);
        $this->assertSame(hash('sha256', $token), Invitation::sole()->token_hash);
    }

    public function test_erneut_senden_macht_abgelaufene_einladung_wieder_gueltig(): void
    {
        $this->invite();
        $this->travel(Invitation::VALID_DAYS + 1)->days();
        $invitation = Invitation::sole();
        $this->assertSame('abgelaufen', $invitation->status());

        $this->actingAs($this->admin);
        Livewire::test(ListInvitations::class)
            ->callTableAction('resend', $invitation)
            ->assertHasNoTableActionErrors()
            ->assertSee('offen');

        $this->assertSame('offen', $invitation->fresh()->status());
        Mail::assertSent(UserInvitation::class, 2);
    }

    public function test_vereinsmitglieder_einladen(): void
    {
        $this->admin->update(['roles' => ['admin', 'mitglieder']]);
        $this->actingAs($this->admin);

        $active = Membership::create(['number' => 1, 'type' => 'familie', 'fee' => 80, 'email' => 'Familie@Example.test', 'joined_at' => '2026-01-01']);
        $haupt = $active->people()->create(['relation' => 'haupt', 'first_name' => 'Anna', 'last_name' => 'Muster']);
        $kind = $active->people()->create(['relation' => 'kind', 'first_name' => 'Tim', 'last_name' => 'Muster']);
        $partner = $active->people()->create(['relation' => 'partner', 'first_name' => 'Beat', 'last_name' => 'Muster', 'email' => 'beat@example.test']);
        $left = Membership::create(['number' => 2, 'type' => 'einzel', 'fee' => 50, 'email' => 'weg@example.test', 'joined_at' => '2025-01-01', 'left_at' => '2026-06-30']);
        $left->people()->create(['relation' => 'haupt', 'first_name' => 'Weg', 'last_name' => 'Gezogen']);
        $hasAccount = Membership::create(['number' => 3, 'type' => 'einzel', 'fee' => 50, 'email' => $this->admin->email, 'joined_at' => '2025-01-01']);
        $hasAccount->people()->create(['relation' => 'haupt', 'first_name' => 'Frank', 'last_name' => 'Admin']);

        // Auswahl: aktive Mitglieder mit eigener Adresse, ohne Konto; Kind ohne Adresse nicht
        $this->assertEqualsCanonicalizing([$haupt->id, $partner->id], MembershipPerson::invitable()->pluck('id')->all());
        $this->assertSame('familie@example.test', strtolower($haupt->accountEmail()));
        $this->assertNull($kind->accountEmail());

        Livewire::test(ListUsers::class)
            ->callAction('inviteMembers', [
                'people' => [$haupt->id, $partner->id],
                'emails' => [$haupt->id => 'Familie@Example.test', $partner->id => 'beat@example.test'],
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(2, Invitation::count());
        $this->assertSame('Anna Muster', Invitation::where('email', 'familie@example.test')->first()->name);
        Mail::assertSent(UserInvitation::class, 2);

        // Danach nicht mehr in der Auswahl
        $this->assertCount(0, MembershipPerson::invitable());
    }

    public function test_paar_mit_gemeinsamer_adresse_beide_einladen(): void
    {
        $this->admin->update(['roles' => ['admin', 'mitglieder']]);
        $this->actingAs($this->admin);

        $paar = Membership::create(['number' => 5, 'type' => 'paar', 'fee' => 80, 'email' => 'Paar@example.test', 'joined_at' => '2026-01-01']);
        $partner = $paar->people()->create(['relation' => 'partner', 'first_name' => 'Andrea', 'last_name' => 'Beispiel']);
        $haupt = $paar->people()->create(['relation' => 'haupt', 'first_name' => 'Bruno', 'last_name' => 'Beispiel']);

        // Beide erscheinen mit der gemeinsamen Adresse
        $this->assertEqualsCanonicalizing([$haupt->id, $partner->id], MembershipPerson::invitable()->pluck('id')->all());
        $this->assertSame('Paar@example.test', $partner->accountEmail());
        $this->assertTrue($partner->fresh()->sharesEmail());

        Livewire::test(ListUsers::class)
            ->callAction('inviteMembers', [
                'people' => [$haupt->id, $partner->id],
                'emails' => [$haupt->id => 'Paar@example.test', $partner->id => 'Paar@example.test'],
            ])
            ->assertHasNoActionErrors();

        // Zwei persönliche Einladungen an dieselbe Adresse, Person gemerkt
        $this->assertSame(2, Invitation::where('email', 'paar@example.test')->count());
        $this->assertSame($partner->id, Invitation::where('name', 'Andrea Beispiel')->first()->membership_person_id);
        $this->assertNull($partner->fresh()->email, 'Gemeinsame Adresse nicht als eigene Adresse speichern');
        $this->assertCount(0, MembershipPerson::invitable());

        $links = [];
        Mail::assertSent(UserInvitation::class, function (UserInvitation $mail) use (&$links) {
            $links[$mail->invitation->name] = parse_url($mail->link, PHP_URL_PATH);
            $mail->assertSeeInHtml('persönlich für '.$mail->invitation->name);

            return str_contains($mail->envelope()->subject, 'für '.$mail->invitation->name);
        });
        auth()->logout();

        // Bruno registriert zuerst – ohne Benutzernamen
        $this->post($links['Bruno Beispiel'], ['name' => 'Bruno Beispiel', 'password' => 'bruno-passwort-1', 'password_confirmation' => 'bruno-passwort-1'])
            ->assertRedirect(route('invitation.done'));

        // Andrea: Adresse ist jetzt vergeben → Benutzername Pflicht und eindeutig
        $this->get($links['Andrea Beispiel'])->assertOk()->assertSee('Benutzername')->assertSee('Pflicht');
        $this->post($links['Andrea Beispiel'], ['name' => 'Andrea Beispiel', 'password' => 'andrea-passwort-1', 'password_confirmation' => 'andrea-passwort-1'])
            ->assertSessionHasErrors('username');
        $this->post($links['Andrea Beispiel'], ['name' => 'Andrea Beispiel', 'username' => 'mit@zeichen', 'password' => 'andrea-passwort-1', 'password_confirmation' => 'andrea-passwort-1'])
            ->assertSessionHasErrors('username');
        $this->post($links['Andrea Beispiel'], ['name' => 'Andrea Beispiel', 'username' => ' Andrea.B ', 'password' => 'andrea-passwort-1', 'password_confirmation' => 'andrea-passwort-1'])
            ->assertRedirect(route('invitation.done'));

        $andrea = User::where('username', 'andrea.b')->firstOrFail();
        $bruno = User::where('name', 'Bruno Beispiel')->firstOrFail();
        $this->assertSame($andrea->email, $bruno->email);
        $this->assertNull($bruno->username);

        // Danach weiterhin niemand doppelt einladbar
        $this->assertCount(0, MembershipPerson::invitable());
    }

    public function test_anmelden_mit_benutzername_oder_gemeinsamer_adresse(): void
    {
        $bruno = User::factory()->create(['email' => 'paar@example.test', 'password' => 'bruno-passwort-1', 'roles' => ['redaktion']]);
        $andrea = User::factory()->create(['email' => 'paar@example.test', 'username' => 'andrea.b', 'password' => 'andrea-passwort-1', 'roles' => ['redaktion']]);
        $provider = auth()->getProvider();

        // Benutzername
        $this->assertTrue($andrea->is($provider->retrieveByCredentials(['email' => 'Andrea.B', 'password' => 'andrea-passwort-1'])));
        // Gemeinsame Adresse: das Passwort entscheidet
        $this->assertTrue($andrea->is($provider->retrieveByCredentials(['email' => 'PAAR@example.test', 'password' => 'andrea-passwort-1'])));
        $this->assertTrue($bruno->is($provider->retrieveByCredentials(['email' => 'paar@example.test', 'password' => 'bruno-passwort-1'])));
        $this->assertFalse(auth()->validate(['email' => 'paar@example.test', 'password' => 'falsch-falsch']));

        // Über die Anmeldeseite
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(Login::class)
            ->fillForm(['email' => 'andrea.b', 'password' => 'andrea-passwort-1'])
            ->call('authenticate')
            ->assertHasNoFormErrors();
        $this->assertTrue($andrea->is(auth()->user()));
    }

    public function test_passwort_vergessen_bei_gemeinsamer_adresse(): void
    {
        Notification::fake();
        $bruno = User::factory()->create(['name' => 'Bruno', 'email' => 'paar@example.test', 'roles' => ['redaktion']]);
        $andrea = User::factory()->create(['name' => 'Andrea', 'email' => 'paar@example.test', 'username' => 'andrea.b', 'roles' => ['redaktion']]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Mit der gemeinsamen Adresse: beide bekommen ihren eigenen Link
        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => 'paar@example.test'])
            ->call('request');

        $sent = [];
        foreach ([$bruno, $andrea] as $user) {
            Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user, &$sent) {
                $sent[$user->name] = $n;
                $mail = $n->toMail($user);
                $this->assertSame('Hallo '.$user->name, $mail->greeting);

                return true;
            });
        }
        $this->assertStringContainsString('andrea.b', implode(' ', $sent['Andrea']->toMail($andrea)->outroLines));

        // Andreas Link (über den Benutzernamen) setzt nur ihr Passwort
        parse_str(parse_url($sent['Andrea']->url, PHP_URL_QUERY), $query);
        $this->assertSame('andrea.b', $query['email']);
        Livewire::test(\App\Filament\Auth\ResetPassword::class, ['email' => $query['email'], 'token' => $query['token']])
            ->fillForm(['password' => 'neues-passwort-andrea', 'passwordConfirmation' => 'neues-passwort-andrea'])
            ->call('resetPassword')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('neues-passwort-andrea', $andrea->fresh()->password));
        $this->assertFalse(Hash::check('neues-passwort-andrea', $bruno->fresh()->password));

        // Brunos Link (über die Adresse) trifft Bruno
        parse_str(parse_url($sent['Bruno']->url, PHP_URL_QUERY), $query);
        Livewire::test(\App\Filament\Auth\ResetPassword::class, ['email' => $query['email'], 'token' => $query['token']])
            ->fillForm(['password' => 'neues-passwort-bruno', 'passwordConfirmation' => 'neues-passwort-bruno'])
            ->call('resetPassword');
        $this->assertTrue(Hash::check('neues-passwort-bruno', $bruno->fresh()->password));
    }

    public function test_benutzerformular_gemeinsame_adresse_nur_mit_benutzername(): void
    {
        User::factory()->create(['email' => 'paar@example.test']);
        $this->actingAs($this->admin);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Andrea', 'email' => 'paar@example.test', 'roles' => ['redaktion'], 'password' => 'ein-langes-passwort'])
            ->call('create')
            ->assertHasFormErrors(['username' => 'required']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Andrea', 'email' => 'paar@example.test', 'username' => 'Andrea.B', 'roles' => ['redaktion'], 'password' => 'ein-langes-passwort'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('andrea.b', User::where('name', 'Andrea')->first()->username);
    }

    public function test_vereinsmitglied_einladen_nur_mit_mitgliederverwaltung(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListUsers::class)->assertActionHidden('inviteMembers');
    }
}
