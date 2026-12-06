<?php

use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Info-Film einmalig auf der bestehenden Startseite einfügen (unter dem Titelbereich).
 * Hat die Startseite schon einen Video-Baustein, bleibt sie unverändert.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'startseite')->first();
        if (! $page) {
            return; // Neue Installation: ContentSeeder legt die Startseite mit Film an.
        }

        $blocks = json_decode($page->blocks ?? '[]', true) ?: [];
        if (collect($blocks)->contains(fn ($b) => ($b['type'] ?? null) === 'video')) {
            return;
        }

        $position = ($blocks[0]['type'] ?? null) === 'hero' ? 1 : 0;
        array_splice($blocks, $position, 0, [['type' => 'video', 'data' => ContentSeeder::INFO_FILM]]);

        DB::table('pages')->where('id', $page->id)->update(['blocks' => json_encode($blocks)]);
    }

    public function down(): void
    {
        // Bewusst leer: Inhalte werden in /admin gepflegt.
    }
};
