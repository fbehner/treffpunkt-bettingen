<?php

use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Inhalte nach der Einwohnergemeindeversammlung vom 8.12.2026 nachführen:
 * Ja zum Grundsatzentscheid, Dorfladen aus dem Konzept gestrichen.
 *
 * Geändert wird nur, was noch exakt dem ursprünglichen Starttext entspricht.
 * In /admin Bearbeitetes bleibt unberührt und wird im Log gemeldet.
 */
return new class extends Migration
{
    /** Ursprünglicher Text => neuer Text (nur ganze Werte, keine Teilstrings). */
    private const TEXTS = [
        // Startseite
        'Dorfladen & Café · Hauptstrasse 85 · in Planung' => 'Café & Treffpunkt · Hauptstrasse 85 · in Planung',
        'In Bettingen fehlt ein Dorftreffpunkt. An der Hauptstrasse 85 soll er entstehen: ein Dorfladen mit Café, tagsüber belebt – und am Abend offen für Vereine, Gruppen und alle, die etwas vorhaben.' => 'In Bettingen fehlt ein Dorftreffpunkt. An der Hauptstrasse 85 soll er entstehen: ein Café, tagsüber belebt – und am Abend offen für Vereine, Gruppen und alle, die etwas vorhaben.',
        'Laden & Café offen' => 'Café offen',
        'Die Betreiberin führt Dorfladen und Café. Spontane Begegnungen für alle.' => 'Die Betreiberin führt das Café. Spontane Begegnungen für alle.',
        '/das-haus#cafe' => '/das-haus#eg',

        // Das Haus
        'Die Liegenschaft gehört der Gemeinde und wird teilsaniert. Im Erdgeschoss sollen Dorfladen und Café einziehen, im Untergeschoss Räume für Familien, Gruppen und die Jugend. Ein neuer Lift macht beide Geschosse hindernisfrei zugänglich.' => 'Die Liegenschaft gehört der Gemeinde und wird teilsaniert. Im Erdgeschoss soll ein Café einziehen, im Untergeschoss Räume für Familien, Gruppen und die Jugend. Ein neuer Lift macht beide Geschosse hindernisfrei zugänglich.',
        'Dorfladen und Café im Erdgeschoss, Räume für Familien, Jugend und Gruppen im Untergeschoss: so soll das Haus an der Hauptstrasse 85 werden.' => 'Café im Erdgeschoss, Räume für Familien, Jugend und Gruppen im Untergeschoss: so soll das Haus an der Hauptstrasse 85 werden.',
        '<p>Tagsüber Treffpunkt für Znüni, Mittag und Kaffee. Abends Raum für Kurse, Sitzungen und Veranstaltungen – reservierbar über den Verein.</p><ul><li>Kaffee-Bar mit Frischtheke</li><li>Café- und Bistrotische, rund 42 Plätze</li><li>Regale mit Hofprodukten und Brot</li><li>Klimatisiert – ein kühler Ort an heissen Tagen</li></ul>' => '<p>Tagsüber Treffpunkt für Znüni, Zvieri und Kaffee – kein Restaurant, sondern eine Ergänzung zum Gastronomie-Angebot im Dorf. Abends Raum für Kurse, Sitzungen und Veranstaltungen – reservierbar über den Verein.</p><ul><li>Kaffee-Bar mit Frischtheke</li><li>Café- und Bistrotische, rund 42 Plätze</li><li>Regale mit Hofprodukten und Brot</li><li>Klimatisiert – ein kühler Ort an heissen Tagen</li><li>Geprüft wird zudem eine Poststelle im Café</li></ul>',
        'Laden und Café sollen klimatisiert werden. Ältere und hitzeempfindliche Menschen finden an heissen Tagen einen angenehm temperierten Ort.' => 'Das Café soll klimatisiert werden. Ältere und hitzeempfindliche Menschen finden an heissen Tagen einen angenehm temperierten Ort.',
        'Entwurf, Version 4 vom 15. Oktober 2026. Die Visualisierungen sind Stimmungsbilder der Kerngruppe und keine Bauplanung – die definitive Gestaltung folgt mit dem Bauprojekt.' => 'Entwurf, Version 4 vom 15. Oktober 2026 – noch mit dem Dorfladen, der inzwischen nicht mehr Teil des Konzepts ist. Die Visualisierungen sind Stimmungsbilder der Kerngruppe und keine Bauplanung – die definitive Gestaltung folgt mit dem Bauprojekt.',

        // Projekt
        'Einkaufen, einkehren, begegnen.' => 'Einkehren, begegnen, mitmachen.',
        'Das Herzstück: ein offener, heimeliger Treffpunkt für Znüni, Mittag oder einen Kaffee zwischendurch.' => 'Das Herzstück: ein offener, heimeliger Treffpunkt für Znüni, Zvieri oder einen Kaffee zwischendurch. Geprüft wird zudem eine Poststelle im Café.',
        'Mehr als ein Dorfladen.' => 'Ergänzen statt konkurrieren.',
        '<p>Ein reiner Dorfladen, getragen von einzelnen Betreibern, hat es in einem kleinen Dorf schwer. Unser Konzept setzt deshalb breiter an. Laden und Café bilden die sichtbare, täglich nutzbare Basis. Dazu kommen Begegnungs-, Kurs- und Veranstaltungsangebote, die aus der Bevölkerung selbst entstehen.</p><blockquote>Der Laden bringt Leute ins Haus, das Café hält sie dort, und der Verein macht aus dem Haus einen Ort, der dem ganzen Dorf gehört.</blockquote>' => '<p>Ursprünglich war im Erdgeschoss auch ein Dorfladen vorgesehen. Wir gehen aber nicht mehr davon aus, eine Betreiberin oder einen Betreiber zu finden, der einen Laden in einem kleinen Dorf so idealistisch führt – deshalb haben wir ihn aus dem Konzept genommen. Das Café bildet die sichtbare, täglich nutzbare Basis. Es ist kein Restaurant und ergänzt das Gastronomie-Angebot im Dorf, gerade den Baslerhof, statt mit ihm zu konkurrieren. Dazu kommen Begegnungs-, Kurs- und Veranstaltungsangebote, die aus der Bevölkerung selbst entstehen.</p><blockquote>Das Café bringt Leute ins Haus, und der Verein macht aus dem Haus einen Ort, der dem ganzen Dorf gehört.</blockquote>',
        'Führt Dorfladen und Café professionell und wirtschaftlich verantwortet. Sie finanziert die Einrichtung – getrennt vom Sanierungskredit der Gemeinde.' => 'Führt das Café professionell und wirtschaftlich verantwortet. Sie finanziert die Einrichtung – getrennt vom Sanierungskredit der Gemeinde.',
        '8. Dezember 2026' => 'Bis Frühling 2027',
        'Worüber die Gemeindeversammlung entscheidet.' => 'Was jetzt geklärt wird.',

        // Impressum
        '<h2>Verantwortlich für den Inhalt</h2><p>Verein Treffpunkt Bettingen<br>c/o [NAME, STRASSE NR.]<br>4126 Bettingen<br>Schweiz</p><p>E-Mail: <a href="mailto:info@treffpunkt-bettingen.ch">info@treffpunkt-bettingen.ch</a></p><p>Vertreten durch das Co-Präsidium: Gabriella Ess Dahinden und Frank Behner</p><h2>Bilder</h2><p>Die Visualisierungen von Laden, Café und Untergeschoss sind Stimmungsbilder der Kerngruppe und keine Bauplanung.</p>' => '<h2>Verantwortlich für den Inhalt</h2><p>Verein Treffpunkt Bettingen<br>c/o [NAME, STRASSE NR.]<br>4126 Bettingen<br>Schweiz</p><p>E-Mail: <a href="mailto:info@treffpunkt-bettingen.ch">info@treffpunkt-bettingen.ch</a></p><p>Vertreten durch das Co-Präsidium: Gabriella Ess Dahinden und Frank Behner</p><h2>Bilder</h2><p>Die Visualisierungen von Café und Untergeschoss sind Stimmungsbilder der Kerngruppe und keine Bauplanung.</p>',
    ];

    /** Längere Texte, deren neue Fassung im Seeder steht: [Seite, Überschrift des Bausteins, ursprünglicher Text]. */
    private const BODIES_FROM_SEEDER = [
        ['projekt', 'Weshalb ein Verein – und weshalb eine GmbH.', '<h3>Der Verein</h3><ul><li><strong>Verankerung:</strong> Der Verein stützt das Projekt in der Bevölkerung ab und trägt es über die Aufbauphase hinaus.</li><li><strong>Fördergelder:</strong> Gesuche an Lotteriefonds und Stiftungen setzen eine klar geregelte Trägerschaft voraus.</li><li><strong>Spenden:</strong> Beiträge von Gönnerinnen und Gönnern werden steuerlich abzugsfähig, wenn eine anerkannte Organisation sie bestätigt.</li></ul><h3>Die Betreiber-GmbH</h3><p>Laden und Café brauchen einen professionellen, wirtschaftlich verantworteten Betrieb. So muss der Verein keine unternehmerischen Risiken tragen, und die GmbH muss keine Gemeinwohlaufgaben allein finanzieren. Für die GmbH haben sich bereits Betreiber gefunden, die bereit sind, die Startinvestition zu tragen und mit einem Team aus Angestellten und Freiwilligen den Betrieb sicherzustellen.</p><h3>Idee vor Gewinn</h3><p>Das Konzept ist über Monate ehrenamtlich entstanden. Ziel ist ein lebendiger, dauerhafter Treffpunkt, keine möglichst hohe Rendite. Ein allfälliger Gewinn dient zuerst dazu, die Investition über mehrere Jahre zu amortisieren.</p>'],
        ['projekt', 'Was jetzt geklärt wird.', '<p>Um eine Grundsatzfrage: <strong>Soll das hier vorgestellte Konzept der Kerngruppe weiterverfolgt werden?</strong></p><h3>Bis zum Frühling zu tun</h3><ol><li><strong>Bau und Kosten.</strong> Massnahmen priorisieren, belastbare Offerten einholen, Hindernisfreiheit einplanen. Allfällige Mehrkosten kommen im Frühling als Nachtragskredit vor die Versammlung.</li><li><strong>Verträge.</strong> Mietvertrag zwischen Gemeinde und Trägerverein, Betriebsauftrag zwischen Trägerverein und Betreiberin von Laden und Café.</li><li><strong>Trägerschaft.</strong> Trägerverein aufbauen, Betreiber-GmbH gründen und Finanzierung sichern.</li><li><strong>Partner.</strong> Gespräche mit den örtlichen Vereinen und den bestehenden Anbietern im Dorf, damit das Angebot ergänzt statt konkurriert.</li></ol><h3>Erste Kostenschätzung Sanierung und Umbau: CHF 1,25 Millionen</h3><p>Dies sind bestmögliche Planwerte, keine finalisierten Kosten. Wir setzen alles daran, die Differenz zum bestehenden Kredit so gering wie möglich zu halten und die Gemeindekasse nicht zusätzlich zu belasten.</p>'],
    ];

    private const SETTINGS = [
        'meta_description' => ['Dorfladen & Café an der Hauptstrasse 85: ein Treffpunkt für ganz Bettingen. Verein Treffpunkt Bettingen.', 'Café und Treffpunkt an der Hauptstrasse 85: ein Ort für ganz Bettingen. Verein Treffpunkt Bettingen.'],
        'membership_note' => ['Der Mitgliederbeitrag wird jeweils per 1. Januar fällig, erstmals im Januar 2027 – falls das Projekt an der Gemeindeversammlung vom 8. Dezember 2026 bewilligt wird. Andernfalls fällt das Gesuch ohne Kostenfolge dahin.', 'Der erste Mitgliederbeitrag wird erst fällig, wenn die Gemeindeversammlung das Projekt im Frühling 2027 definitiv bewilligt hat, danach jeweils per 1. Januar. Andernfalls fällt das Gesuch ohne Kostenfolge dahin.'],
    ];

    private const BANNER_OLD = 'Einwohnergemeindeversammlung am 8. Dezember 2026 – Grundsatzentscheid zum Konzept';

    private const INFOVERANSTALTUNG_OLD = '<p>Am 14. November 2026 hat die Kerngruppe das Konzept für den Treffpunkt an der Hauptstrasse 85 öffentlich in der Baslerhof-Scheune vorgestellt.</p><p>Die Unterlagen zur Gemeindeversammlung vom 8. Dezember findet ihr auf der Seite <a href="/projekt">Projekt</a>.</p>';

    private const BEILAGE_FILE = 'dokumente/beilage-egv-8-dezember-2026-entwurf.pdf';

    private array $definitions = [];

    public function up(): void
    {
        $this->definitions = (new ContentSeeder)->pageDefinitions();

        $this->settings();
        $this->posts();

        foreach (DB::table('pages')->whereIn('slug', ['startseite', 'das-haus', 'projekt', 'impressum'])->get() as $page) {
            $this->page($page);
        }
    }

    public function down(): void
    {
        // Bewusst leer: Inhalte werden in /admin gepflegt.
    }

    private function settings(): void
    {
        $stored = DB::table('settings')->pluck('value', 'key')->map(fn ($v) => json_decode($v, true));

        foreach (self::SETTINGS as $key => [$old, $new]) {
            if (($stored[$key] ?? null) === $old) {
                DB::table('settings')->where('key', $key)->update(['value' => json_encode($new)]);
            }
        }

        // Hinweisband: nur ersetzen, wenn es noch die Ankündigung der EGV zeigt.
        if (($stored['banner_text'] ?? null) === self::BANNER_OLD) {
            foreach (['banner_label' => 'Neu', 'banner_text' => 'Ja an der Gemeindeversammlung – bis Frühling 2027 klären wir die offenen Punkte.', 'banner_link' => '/aktuelles/'.ContentSeeder::POST_JA_SLUG] as $key => $value) {
                DB::table('settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_at' => now()]);
            }
        }

        cache()->forget('settings.all');
    }

    private function posts(): void
    {
        if (! DB::table('posts')->where('slug', ContentSeeder::POST_JA_SLUG)->exists() && DB::table('pages')->exists()) {
            DB::table('posts')->insert(['slug' => ContentSeeder::POST_JA_SLUG] + ContentSeeder::POST_JA + ['created_at' => now(), 'updated_at' => now()]);
        }

        DB::table('posts')->where('slug', 'infoveranstaltung-14-november-2026')
            ->where('body', self::INFOVERANSTALTUNG_OLD)
            ->update(['body' => ContentSeeder::INFOVERANSTALTUNG_BODY]);
    }

    private function page(object $page): void
    {
        $columns = [];
        foreach (['lead', 'meta_description', 'body'] as $column) {
            if (is_string($page->{$column}) && isset(self::TEXTS[$page->{$column}])) {
                $columns[$column] = self::TEXTS[$page->{$column}];
            }
        }

        $original = json_decode($page->blocks ?? 'null', true);
        $blocks = $original ?? [];
        $blocks = $this->restructure($page->slug, $blocks);
        $blocks = $this->replaceTexts($blocks);
        $blocks = $this->bodiesFromSeeder($page->slug, $blocks);
        if ($blocks !== ($original ?? [])) {
            $columns['blocks'] = json_encode($blocks);
        }

        if ($columns) {
            DB::table('pages')->where('id', $page->id)->update($columns);
        }

        // Bearbeitete Stellen mit alten Formulierungen melden
        $text = json_encode([$columns['lead'] ?? $page->lead, $columns['body'] ?? $page->body, $blocks], JSON_UNESCAPED_UNICODE);
        foreach (self::OLD_PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                Log::warning("EGV-Nachführung: Seite „{$page->slug}“ enthält noch „{$phrase}“ – bitte in /admin prüfen.");
            }
        }
    }

    private const OLD_PHRASES = ['Laden und Café', 'Laden & Café', 'Dorfladen und Café', 'Dorfladen mit Café', 'Einkaufen', 'bilder/dorfladen.jpg', 'Worüber die Gemeindeversammlung', 'Grundsatzentscheid zum Konzept'];

    /** Bausteine entfernen oder ersetzen. */
    private function restructure(string $slug, array $blocks): array
    {
        $out = [];
        $removedLadenBlock = false;

        foreach ($blocks as $block) {
            $type = $block['type'] ?? null;
            $data = $block['data'] ?? [];
            $items = $data['items'] ?? null;

            // Startseite: Karten „Einkaufen und einkehren“ → Bild mit Text zum Café
            if ($slug === 'startseite' && $type === 'cards' && ($data['heading'] ?? null) === 'Einkaufen und einkehren.'
                && collect($items)->contains(fn ($i) => ($i['title'] ?? null) === 'Dorfladen')) {
                $out[] = $this->seederBlock('startseite', 'media', 'Einkehren und begegnen.');
                continue;
            }

            // Das Haus: Abschnitt Dorfladen entfernen
            if ($slug === 'das-haus' && $type === 'media' && ($data['heading'] ?? null) === 'Dorfladen' && ($data['image'] ?? null) === 'bilder/dorfladen.jpg') {
                $removedLadenBlock = true;
                continue;
            }

            // Projekt: Beilage zur EGV entfernen
            if ($type === 'download' && ($data['file'] ?? null) === self::BEILAGE_FILE) {
                continue;
            }

            // Dorfladen aus Fakten und Feldern entfernen
            if (is_array($items) && in_array($type, ['facts', 'columns'], true)) {
                $data['items'] = array_values(array_filter($items, fn ($i) => ! (
                    ($type === 'facts' && ($i['label'] ?? null) === 'Dorfladen' && ($i['value'] ?? null) === '45.8 m²')
                    || ($type === 'columns' && ($i['title'] ?? null) === 'Dorfladen' && ($i['label'] ?? null) === 'Einkaufen')
                )));
            }

            // Zeitstrahl nachführen
            if ($type === 'steps' && is_array($items)) {
                $data['items'] = array_map(fn ($i) => $this->milestone($i), $items);
            }

            $block['data'] = $data;
            $out[] = $block;
        }

        // Das Haus: Café übernimmt die Sprungmarke „Erdgeschoss“ des Ladens
        if ($removedLadenBlock) {
            foreach ($out as &$block) {
                if (($block['type'] ?? null) === 'media' && ($block['data']['anchor'] ?? null) === 'cafe') {
                    $block['data']['anchor'] = 'eg';
                    $block['data']['anchor_label'] = filled($block['data']['anchor_label'] ?? null) ? $block['data']['anchor_label'] : 'Erdgeschoss';
                    $block['data']['image_side'] = 'left';
                }
            }
            unset($block);
        }

        return $out;
    }

    private function milestone(array $item): array
    {
        foreach (ContentSeeder::MILESTONES_AFTER_EGV as $step) {
            [$oldDate, $oldTitle] = $step['old'];
            if (($item['date'] ?? null) === $oldDate && ($item['title'] ?? null) === $oldTitle) {
                [$date, $title, $text, $state] = $step['new'];

                // Kurzfassung (Startseite) bleibt ohne Beschreibung
                return ['date' => $date, 'title' => $title, 'text' => blank($item['text'] ?? null) ? '' : $text, 'state' => $state] + $item;
            }
        }

        return $item;
    }

    /** Ganze Textwerte ersetzen, rekursiv in allen Bausteinen. */
    private function replaceTexts(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->replaceTexts($item);
            } elseif (is_string($item) && isset(self::TEXTS[$item])) {
                $value[$key] = self::TEXTS[$item];
            }
        }

        return $value;
    }

    private function bodiesFromSeeder(string $slug, array $blocks): array
    {
        foreach (self::BODIES_FROM_SEEDER as [$page, $heading, $old]) {
            if ($page !== $slug) {
                continue;
            }
            foreach ($blocks as &$block) {
                if (($block['data']['heading'] ?? null) === $heading && ($block['data']['body'] ?? null) === $old) {
                    $block['data']['body'] = $this->seederBlock($slug, $block['type'], $heading)['data']['body'];
                }
            }
            unset($block);
        }

        return $blocks;
    }

    /** Baustein aus den Startinhalten des Seeders (neue Fassung). */
    private function seederBlock(string $slug, string $type, string $heading): array
    {
        foreach ($this->definitions[$slug]['blocks'] ?? [] as $block) {
            if ($block['type'] === $type && ($block['data']['heading'] ?? null) === $heading) {
                return $block;
            }
        }

        throw new RuntimeException("Baustein {$type} „{$heading}“ fehlt im ContentSeeder ({$slug}).");
    }
};
