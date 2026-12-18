<?php

namespace Database\Seeders;

use App\Models\ProjectFolder;
use App\Models\ProjectMilestone;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\ProjectUnit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Startinhalte des Projektbereichs aus „Stand und Vorgehen“ (Dez. 2026):
 * Organigramm, Phasen, Entscheidpunkte, erste Aufgaben, Ordner.
 * Läuft nur, solange der Projektbereich noch ganz leer ist – danach nie wieder.
 */
class ProjectSeeder extends Seeder
{
    public const PHASES = [
        [1, 'Aufstellen', '2026-12-16', '2027-01-15', "Kernteam bilden, Rollen und Arbeitspakete verteilen\nPlan mit Terminen und Entscheidpunkten\nErste Gespräche mit Gemeinde und möglichen Partnern"],
        [2, 'Klären', '2027-01-16', '2027-02-28', "Betreibermodell klären (Verein, GmbH, Partner)\nMiete, Nebenkosten und Raumprogramm mit der Gemeinde\nAngebot, Öffnungszeiten und Freiwillige\nZahlen: Erfolgsrechnung und Szenarien"],
        [3, 'Festlegen', '2027-03-01', '2027-03-31', "Businessplan fertigstellen\nFinanzierung und Gesuche an Stiftungen\nVerträge vorbereiten"],
        [4, 'Entscheiden', '2027-04-01', '2027-04-30', "Vorlage für die Gemeindeversammlung\nInformation von Mitgliedern und Bevölkerung"],
    ];

    public const MILESTONES = [
        ['E1', 'Betreibermodell entschieden', '2027-01-31', 'Vorstand entscheidet, wer das Café betreibt.'],
        ['E2', 'Zahlen und Raumprogramm stehen', '2027-02-28', 'Erfolgsrechnung, Szenarien und Raumbedarf sind mit der Gemeinde abgestimmt.'],
        ['E3', 'Businessplan freigegeben', '2027-03-31', 'Vorstand gibt den Businessplan frei.'],
        [null, 'EGV: definitiver Entscheid', null, 'April 2027 – Termin mit der Gemeinde klären.'],
    ];

    public function run(): void
    {
        $tables = ['project_units', 'project_phases', 'project_milestones', 'project_tasks', 'project_folders'];
        foreach ($tables as $table) {
            if (! Schema::hasTable($table) || DB::table($table)->exists()) {
                return;
            }
        }

        foreach (self::PHASES as [$number, $name, $from, $to, $points]) {
            ProjectPhase::create(['number' => $number, 'name' => $name, 'starts_on' => $from, 'ends_on' => $to, 'description' => $points]);
        }

        foreach (self::MILESTONES as [$code, $name, $due, $description]) {
            ProjectMilestone::create(['code' => $code, 'name' => $name, 'due_on' => $due, 'description' => $description]);
        }

        $units = $this->units();
        $this->tasks($units);

        foreach (['Protokolle', 'Gemeinde', 'Betrieb', 'Finanzen', 'Recht und Verträge', 'Bau und Räume', 'Kommunikation'] as $folder) {
            ProjectFolder::create(['name' => $folder]);
        }
    }

    /** Organigramm: Vorstand → Projektleitung (+ Partner) → Arbeitspakete. */
    private function units(): array
    {
        $vorstand = ProjectUnit::create([
            'kind' => 'gremium', 'name' => 'Vorstand Trägerverein', 'sort' => 1,
            'description' => 'Auftraggeber, entscheidet an E1–E3',
        ]);
        $leitung = ProjectUnit::create([
            'parent_id' => $vorstand->id, 'kind' => 'leitung', 'name' => 'Projektleitung', 'sort' => 2, 'planned_size' => 1,
            'description' => 'Plan, Termine, Schnittstelle Gemeinde',
        ]);
        ProjectUnit::create([
            'parent_id' => $leitung->id, 'kind' => 'partner', 'name' => 'Partner', 'sort' => 3,
            'external_people' => "Gemeinde Bettingen\nPost\nStiftungen\nBetreiber",
        ]);

        $packages = [
            'AP1' => ['Betrieb', 2, 'Betreibermodell, Pflichtenheft, Freiwillige, Angebot, Öffnungszeiten, Post'],
            'AP2' => ['Finanzen', 1, 'Erfolgsrechnung, Szenarien, Liquidität, Treuhand'],
            'AP3' => ['Mittel und Kommunikation', 2, 'Stiftungen, Lotteriefonds, Mitglieder, Website, Bevölkerung'],
            'AP4' => ['Recht und Verträge', 1, 'Mietvertrag, Betreibervertrag, Bewilligungen, Mietende im Haus'],
            'AP5' => ['Bau und Räume', 2, 'Raumprogramm mit Gemeinde und Architekt (Lüftung, Küche, Lager, Lift), Abgrenzung Bau und Einrichtung'],
        ];

        $units = ['leitung' => $leitung];
        $sort = 10;
        foreach ($packages as $code => [$name, $size, $description]) {
            $units[$code] = ProjectUnit::create([
                'parent_id' => $leitung->id, 'kind' => 'arbeitspaket', 'code' => $code, 'name' => $name,
                'planned_size' => $size, 'description' => $description, 'sort' => $sort++,
            ]);
        }

        return $units;
    }

    /** Nächste Schritte aus den Folien – noch ohne verantwortliche Person. */
    private function tasks(array $units): void
    {
        $tasks = [
            ['leitung', 'Kickoff Kernteam: Rollen und Arbeitspakete verteilen', '2027-01-09'],
            ['AP4', 'Miete, Nebenkosten und EGV-Termin mit der Gemeinde klären', '2027-01-15'],
            ['AP1', 'Erste Gespräche mit BSB, Bürgerlichem Waisenhaus und Baslerhof', '2027-01-15'],
            ['AP1', 'Im Verein abfragen: Wer übernimmt Café-Schichten, wer macht in einer GmbH mit?', '2027-01-15'],
            ['AP1', 'Gespräch mit der Post über My Post Service, zusammen mit der Gemeinde', '2027-01-31'],
            ['AP5', 'Termin mit Gemeinde und Architekt: Raumbedarf Café und Stand Bauprojekt', '2027-01-31'],
            ['AP2', 'Treuhand-Offerte einholen, Zählung an der Haltestelle planen', '2027-01-31'],
        ];

        $phases = ProjectPhase::query()->orderBy('number')->get();

        foreach ($tasks as $i => [$unit, $title, $due]) {
            $phase = $phases->first(fn ($p) => $p->starts_on->toDateString() <= $due && $p->ends_on->toDateString() >= $due);
            ProjectTask::withoutEvents(fn () => ProjectTask::create([
                'title' => $title,
                'status' => 'offen',
                'project_unit_id' => $units[$unit]->id,
                'project_phase_id' => $phase?->id,
                'due_on' => $due,
                'sort' => $i,
            ]));
        }
    }
}
