<?php

namespace Tests\Feature;

use App\Filament\Projekt\Pages\Files;
use App\Filament\Projekt\Pages\TaskBoard;
use App\Mail\ProjectTaskAssigned;
use App\Models\ProjectFile;
use App\Models\ProjectMilestone;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\ProjectUnit;
use App\Models\SentMail;
use App\Models\User;
use Database\Seeders\ProjectSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectAreaTest extends TestCase
{
    use RefreshDatabase;

    private function team(): User
    {
        return User::factory()->create(['roles' => ['projektteam']]);
    }

    private function lead(): User
    {
        return User::factory()->create(['roles' => ['projektleitung']]);
    }

    public function test_projektbereich_nur_mit_rolle(): void
    {
        $this->get('/projektteam')->assertRedirect('/projektteam/login');

        foreach ([['admin'], ['redaktion'], ['mitglieder', 'reservationen']] as $roles) {
            $this->actingAs(User::factory()->create(['roles' => $roles]))->get('/projektteam')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['roles' => ['projektteam'], 'is_active' => false]))->get('/projektteam')->assertForbidden();

        // Projektrollen kommen nicht in die anderen Bereiche
        $team = $this->team();
        $this->actingAs($team)->get('/admin')->assertForbidden();
        $this->actingAs($team)->get('/backoffice')->assertForbidden();
    }

    public function test_alle_seiten_laufen_mit_startinhalten(): void
    {
        $this->seed(ProjectSeeder::class);
        $team = $this->team();

        foreach (['', '/aufgaben-board', '/aufgaben', '/aufgaben/create', '/zeitplan', '/organigramm', '/dateien'] as $path) {
            $this->actingAs($team)->get('/projektteam'.$path)->assertOk();
        }

        $this->actingAs($team)->get('/projektteam/organigramm')
            ->assertSee('Vorstand Trägerverein')->assertSee('Mittel und Kommunikation')->assertSee('Gemeinde Bettingen');
        $this->actingAs($team)->get('/projektteam/zeitplan')
            ->assertSee('Aufstellen')->assertSee('E1')->assertSee('EGV: definitiver Entscheid');
        $this->actingAs($team)->get('/projektteam/aufgaben-board')
            ->assertSee('Treuhand-Offerte einholen');
    }

    public function test_struktur_aendert_nur_die_projektleitung(): void
    {
        $this->seed(ProjectSeeder::class);
        $unit = ProjectUnit::where('code', 'AP1')->first();

        foreach (['/organigramm-einheiten', '/phasen', '/meilensteine', '/organigramm-einheiten/'.$unit->id.'/edit'] as $path) {
            $this->actingAs($this->team())->get('/projektteam'.$path)->assertForbidden();
            $this->actingAs($this->lead())->get('/projektteam'.$path)->assertOk();
        }

        // Projektleitung allein darf auch Aufgaben und Dateien
        $this->actingAs($this->lead())->get('/projektteam/aufgaben-board')->assertOk();
    }

    public function test_startinhalte_nur_einmal(): void
    {
        $this->seed(ProjectSeeder::class);
        ProjectTask::first()->delete();
        $this->seed(ProjectSeeder::class);

        $this->assertSame(8, ProjectUnit::count());
        $this->assertSame(4, ProjectPhase::count());
        $this->assertSame(4, ProjectMilestone::count());
        $this->assertSame(6, ProjectTask::count());
        $this->assertSame('2027-01-31', ProjectMilestone::where('code', 'E1')->first()->due_on->toDateString());
        $this->assertNull(ProjectMilestone::whereNull('code')->first()->due_on);
        // Phase aus dem Termin abgeleitet
        $this->assertSame(2, ProjectTask::whereDate('due_on', '2027-01-31')->first()->phase->number);
    }

    public function test_karte_verschieben_setzt_status_und_erledigt_datum(): void
    {
        $this->actingAs($this->team());
        Filament::setCurrentPanel(Filament::getPanel('projekt'));
        $task = ProjectTask::create(['title' => 'Offerte einholen']);

        Livewire::test(TaskBoard::class)->call('moveTask', $task->id, 'erledigt');
        $this->assertSame('erledigt', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);

        Livewire::test(TaskBoard::class)->call('moveTask', $task->id, 'in_arbeit');
        $this->assertNull($task->fresh()->completed_at);

        Livewire::test(TaskBoard::class)->call('moveTask', $task->id, 'quatsch')->assertStatus(422);
    }

    public function test_aufgabe_im_board_erfassen_und_bearbeiten(): void
    {
        Mail::fake();
        $me = $this->team();
        $other = $this->team();
        $this->actingAs($me);
        Filament::setCurrentPanel(Filament::getPanel('projekt'));

        Livewire::test(TaskBoard::class)
            ->callAction('createTask', ['title' => 'Flyer gestalten', 'status' => 'offen', 'due_on' => '15.02.2027', 'assignee_id' => $other->id])
            ->assertHasNoActionErrors();

        $task = ProjectTask::where('title', 'Flyer gestalten')->first();
        $this->assertSame('2027-02-15', $task->due_on->toDateString());
        $this->assertSame($me->id, $task->created_by);
        Mail::assertSent(ProjectTaskAssigned::class, fn ($mail) => $mail->hasTo($other->email) && $mail->assignedBy?->is($me));

        Livewire::test(TaskBoard::class)
            ->callAction(TestAction::make('editTask')->arguments(['task' => $task->id]), ['title' => 'Flyer drucken', 'status' => 'blockiert'])
            ->assertHasNoActionErrors();
        $this->assertSame('Flyer drucken', $task->fresh()->title);
        $this->assertSame('blockiert', $task->fresh()->status);
    }

    public function test_mail_bei_zuweisung_aber_nicht_an_sich_selbst(): void
    {
        $me = $this->team();
        $other = $this->team();
        $this->actingAs($me);

        $task = ProjectTask::create(['title' => 'Eigene Aufgabe', 'assignee_id' => $me->id]);
        $this->assertSame(0, SentMail::count());

        $task->update(['assignee_id' => $other->id]);
        $this->assertSame(1, SentMail::count());
        $this->assertStringContainsString('Eigene Aufgabe', SentMail::first()->subject);

        // Andere Felder ändern: keine neue Mail
        $task->update(['status' => 'in_arbeit']);
        $this->assertSame(1, SentMail::count());
    }

    public function test_dateien_hochladen_und_nur_im_team_herunterladen(): void
    {
        Storage::fake(ProjectFile::DISK);
        $team = $this->team();
        $this->actingAs($team);
        Filament::setCurrentPanel(Filament::getPanel('projekt'));

        Livewire::test(Files::class)
            ->callAction('upload', ['files' => [UploadedFile::fake()->create('Offerte Treuhand.pdf', 120, 'application/pdf')]])
            ->assertHasNoActionErrors();

        $file = ProjectFile::first();
        $this->assertSame('Offerte Treuhand.pdf', $file->name);
        $this->assertSame($team->id, $file->uploaded_by);
        Storage::disk(ProjectFile::DISK)->assertExists($file->path);

        $url = route('filament.projekt.dateien.download', $file);
        $this->actingAs($team)->get($url)->assertOk()->assertDownload('Offerte Treuhand.pdf');
        $this->actingAs(User::factory()->create(['roles' => ['admin']]))->get($url)->assertForbidden();
        auth()->logout();
        $this->get($url)->assertRedirect();

        // Nicht öffentlich erreichbar
        $this->assertStringNotContainsString('/storage/', $url);

        // Löschen entfernt auch die Datei
        $file->delete();
        Storage::disk(ProjectFile::DISK)->assertMissing($file->path);
    }

    public function test_datei_loeschen_nur_eigene_oder_projektleitung(): void
    {
        $owner = $this->team();
        $file = ProjectFile::create(['name' => 'a.pdf', 'path' => 'x/a.pdf', 'size' => 1, 'uploaded_by' => $owner->id]);

        $this->actingAs($owner);
        $this->assertTrue(Files::canDeleteFile($file));
        $this->actingAs($this->team());
        $this->assertFalse(Files::canDeleteFile($file));
        $this->actingAs($this->lead());
        $this->assertTrue(Files::canDeleteFile($file));
    }
}
