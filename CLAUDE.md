# Hinweise für Claude

Vereinswebsite **treffpunkt-bettingen.ch**. Der Betreuer (Frank) lässt die Website
über Claude pflegen; weitere Vereinsmitglieder bearbeiten Inhalte über `/admin`.

## Sprache und Ton
- Alles für Nutzer ist **Deutsch (Schweiz)**: „ss“ statt „ß“ (Fusszeile, gross).
- Code-Kommentare deutsch, kurz.

## Stack
- Laravel 12, Filament 4, Tailwind 4, PHP ≥ 8.2.
- Hosting: green.ch **Webhosting S** – nur PHP + MySQL, SSH ja, **kein Git, kein
  Node.js auf dem Server**, 4 Cronjobs. Deshalb lokal bauen und hochladen.
  Keine Queues/Worker voraussetzen (`QUEUE_CONNECTION=sync`).
- Deploy (Details: `docs/INSTALLATION.md`):
  - **Windows (Standard bei Frank, kein rsync):** `scripts/build-package.ps1`
    baut aus **HEAD** (nur Committetes!) `treffpunkt-bettingen-upload.zip` +
    `server-update.sh` neben dem Repo-Ordner; beides ins Home auf dem Server,
    dann `bash ~/server-update.sh` (DB-Sicherung, Wartungsmodus,
    Versionstausch nach `~/app-alt-DATUM`, migrate, `ContentSeeder`, Caches).
  - Alternativ `scripts/deploy.sh` (rsync, Zugangsdaten in `.deploy.env`).
  - Ältere `php` per SSH → `DEPLOY_PHP=php8.3`.
- Lokale Entwicklung unter Windows (PowerShell/Git Bash).
- Lokal SQLite, auf dem Server MySQL – Migrationen müssen auf beiden laufen.
- Scheduler (`routes/console.php`) läuft über einen Cronjob; aktuell nur
  Aufräumen des E-Mail-Protokolls (`model:prune` für `SentMail`, 12 Monate).

## Gestaltung (vom Plakat)
- Farben in `resources/css/app.css` (`@theme`): creme, beige, rost, senf, gruen,
  dunkel. Schriften: Fraunces 900 (Titel, Utility `display`), Inter (Text).
- Schriften lokal ausgeliefert (keine Google Fonts, kein ui-avatars.com –
  Datenschutz). Keine externen Dienste ohne Rückfrage einbinden.
- Neue Kachel-Symbole: Pfad in `resources/views/components/symbol.blade.php`
  und Eintrag in `App\Models\Offer::ICONS`.
- Blade-Komponente heisst `<x-symbol>` (nicht `x-icon`, das ist von blade-icons belegt).

## Inhalte
- Inhalte gehören in die Datenbank (editierbar in `/admin`), nicht hart in Views.
- Seiten bestehen aus Bausteinen (`Page.blocks`, Filament Builder). Neuer
  Baustein: Block in `PageBlocks.php` + Vorlage `resources/views/blocks/<typ>.blade.php`.
- Startseite = Seite mit Slug `startseite` (Route `/`).
- Hochgeladene Dateien liegen auf der Disk `public` (`bilder/`, `dokumente/`),
  Ausgabe über `App\Support\Ui::file()`.
- Mitgliedschaftsarten und Altersgrenzen: `App\Support\MembershipType`;
  Beiträge in den Einstellungen. Gesuche (Personendaten) nur für Admins.
- E-Mail-Versand nie blockierend: Fehler loggen, Gesuch trotzdem speichern.
- Jede versandte Mail landet über `App\Listeners\LogSentMail` im
  E-Mail-Protokoll (`SentMail`), sichtbar in `/admin` und im Backoffice
  (gemeinsame Teile in `App\Filament\Shared\SentMails`).
- Benutzerkonten entstehen nur über Einladungen (`App\Support\Invitations`):
  Einladen → Registrieren per Link (ohne Rollen) → Webadmin vergibt Rollen.
  Einladungslinks bleiben nach dem Senden gültig. Vereinsmitglieder lassen sich
  in der Benutzerliste direkt einladen („Vereinsmitglied einladen“,
  `MembershipPerson::invitable()`) – nur mit Rolle `mitglieder` sichtbar.
  Paare dürfen sich eine E-Mail-Adresse teilen: `users.email` ist nicht eindeutig,
  dafür gibt es `users.username` (Pflicht, sobald die Adresse schon ein Konto hat).
  Anmeldung mit E-Mail oder Benutzername über `App\Auth\LoginUserProvider`
  (bei gemeinsamer Adresse entscheidet das Passwort); eigene Login-/Passwort-Seiten
  in `App\Filament\Auth`, Passwort-Mail `App\Notifications\ResetPassword`
  (Schlüssel = Benutzername, falls vorhanden). Einladungen merken sich die Person
  (`invitations.membership_person_id`) und sprechen sie mit Namen an.
- Beitrittsgesuche: mögliche Duplikate erkennen
  (`MembershipApplication::possibleDuplicates()`), still als Duplikat erledigen.
- Ton der Website: „ihr/euch“ (wie auf dem Plakat). E-Mails an
  Erziehungsberechtigte: „Sie“.
- `ContentSeeder` legt nur fehlende Startinhalte an und überschreibt nie
  Bearbeitetes – er läuft bei jedem Deploy.
- Rollen (`users.roles`, mehrere möglich): `admin` = Webadmin (Benutzer,
  Einstellungen, Inhalte), `redaktion` = Inhalte, `mitglieder` = Backoffice
  Mitglieder, `reservationen` = Backoffice Reservationen, `projektteam` /
  `projektleitung` = Projektbereich.
  Zugriff je Bereich: `User::PANEL_ROLES`; jede Backoffice-Resource/-Widget prüft
  zusätzlich ihre Rolle (`canManageMembers()` / `canManageReservations()`).
  Webadmin sieht ohne `mitglieder` keine Personendaten – so lassen.
- Raumreservation: Pakete in `App\Support\RoomPackage`, Regeln in
  `App\Support\ReservationRules`, Mails über `App\Support\ReservationMails`.
  Nur Status `bestaetigt` belegt einen Raum.
- Projektbereich für das Aufbauprojekt: eigenes Panel `projekt` unter
  **`/projektteam`** (nicht `/projekt` – das ist die öffentliche Seite), Code unter
  `app/Filament/Projekt/`, Ansichten `resources/views/filament/projekt/`, eigenes
  Theme `resources/css/filament/projekt/theme.css` (in `vite.config.js`).
  Aufgaben-Board (Kanban), Aufgabenliste, Zeitplan (Gantt, serverseitig
  gezeichnet), Organigramm, Dateiablage. Alle im Team bearbeiten Aufgaben und
  Dateien (`isProjectMember()`); Phasen, Meilensteine und Organigramm nur
  `projektleitung` (`isProjectLead()`). Löschen: Projektleitung oder wer es erfasst hat.
  Zuweisen einer Aufgabe schickt eine Mail (`App\Support\ProjectMails`, nie an
  sich selbst). Dateien auf der privaten Disk `projekt`
  (`storage/app/private/projekt`), Download nur über die geschützte Route
  `filament.projekt.dateien.download`. Upload-Grenze 40 MB (`config/livewire.php`,
  PHP-Grenzen des Hostings gelten zusätzlich). Startinhalte aus den Folien legt
  `ProjectSeeder` an – nur solange der Bereich ganz leer ist.
- Produktiv-DB ist **MySQL 5.7**: keine JSON-Spalten mit Default, keine
  Funktions-Defaults in Migrationen.
- Datum/Zeit aus `attributesToArray()` kommen als UTC-ISO – vor dem Anzeigen in
  `config('app.timezone')` umrechnen.
- Backoffice-Code unter `app/Filament/Backoffice/`. Mitgliedschaft entsteht nur
  über „Aufnehmen“ (`MembershipApplication::accept()`) oder direkte Erfassung.
  Bei der Aufnahme geht eine Willkommens-E-Mail raus (`App\Support\MembershipMails`).
- Datumsfelder im Backoffice zum Eintippen (TT.MM.JJJJ):
  `App\Filament\Backoffice\Forms\SwissDate::make()` statt DatePicker.
- Deutsche Fehlermeldungen/Übersetzungen in `lang/de` bzw. `lang/de.json`.
- Speichern/Abbrechen bleiben bei langen Formularen am Bildschirmrand sichtbar
  (`BasePage::stickyFormActions()` im `AppServiceProvider`).

## Vor jedem Commit
```bash
php artisan test
npm run build
```
