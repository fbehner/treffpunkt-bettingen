<?php

use Database\Seeders\ContentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hinweis beim Info-Film: Er zeigt noch das ursprüngliche Konzept mit Laden.
 * Nur bei Video-Bausteinen mit diesem Film, die noch keinen Hinweis haben.
 */
return new class extends Migration
{
    public function up(): void
    {
        $id = \App\Support\Ui::youtubeId(ContentSeeder::INFO_FILM['url']);

        foreach (DB::table('pages')->whereNotNull('blocks')->get() as $page) {
            $blocks = json_decode($page->blocks, true) ?: [];
            $changed = false;

            foreach ($blocks as &$block) {
                if (($block['type'] ?? null) === 'video'
                    && \App\Support\Ui::youtubeId($block['data']['url'] ?? null) === $id
                    && blank($block['data']['note'] ?? null)) {
                    $block['data']['note'] = ContentSeeder::INFO_FILM_NOTE;
                    $changed = true;
                }
            }
            unset($block);

            if ($changed) {
                DB::table('pages')->where('id', $page->id)->update(['blocks' => json_encode($blocks)]);
            }
        }
    }

    public function down(): void
    {
        // Bewusst leer: Inhalte werden in /admin gepflegt.
    }
};
