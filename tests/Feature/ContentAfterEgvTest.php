<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Nachführung nach der EGV vom 8.12.2026: Ja zum Konzept, Dorfladen gestrichen. */
class ContentAfterEgvTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(ContentSeeder::class);
    }

    private function migrate(): void
    {
        (require database_path('migrations/2026_12_09_120000_update_content_after_egv.php'))->up();
    }

    public function test_seiten_ohne_laden_und_ohne_ankuendigung(): void
    {
        $this->get('/das-haus')->assertOk()->assertSee('Café')->assertDontSee('Dorfladen</h2>', false)->assertDontSee('45.8 m²');
        $this->get('/projekt')->assertOk()
            ->assertSee('Ergänzen statt konkurrieren.')
            ->assertSee('Ja zum Grundsatzentscheid')
            ->assertDontSee('Worüber die Gemeindeversammlung entscheidet.')
            ->assertDontSee('beilage-egv');
        $this->get('/aktuelles/ja-zum-konzept')->assertOk()->assertSee('Poststelle');
    }

    public function test_migration_aendert_neue_inhalte_nicht(): void
    {
        $before = Page::orderBy('id')->get()->toArray();
        $this->migrate();

        $this->assertEquals($before, Page::orderBy('id')->get()->toArray());
        $this->assertSame(1, Post::where('slug', ContentSeeder::POST_JA_SLUG)->count());
    }

    public function test_migration_fuehrt_alte_starttexte_nach_und_laesst_bearbeitetes_stehen(): void
    {
        $home = Page::where('slug', 'startseite')->first();
        $blocks = $home->blocks;
        $blocks[0]['data']['kicker'] = 'Dorfladen & Café · Hauptstrasse 85 · in Planung';
        $blocks[0]['data']['lead'] = 'Eigener Text mit Dorfladen';
        $home->update(['blocks' => $blocks]);

        Setting::putMany([
            'banner_text' => 'Einwohnergemeindeversammlung am 8. Dezember 2026 – Grundsatzentscheid zum Konzept',
            'banner_label' => 'Nächster Schritt',
            'membership_note' => 'Eigener Hinweis',
        ]);
        Post::where('slug', ContentSeeder::POST_JA_SLUG)->delete();

        $this->migrate();

        $hero = Page::where('slug', 'startseite')->first()->blocks[0]['data'];
        $this->assertSame('Café & Treffpunkt · Hauptstrasse 85 · in Planung', $hero['kicker']);
        $this->assertSame('Eigener Text mit Dorfladen', $hero['lead']);

        $this->assertSame('Neu', Setting::get('banner_label'));
        $this->assertSame('/aktuelles/ja-zum-konzept', Setting::get('banner_link'));
        $this->assertSame('Eigener Hinweis', Setting::get('membership_note'));
        $this->assertTrue(Post::where('slug', ContentSeeder::POST_JA_SLUG)->exists());
    }
}
