<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Support\Ui;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoBlockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(ContentSeeder::class);
    }

    public function test_youtube_kennung_aus_verschiedenen_links(): void
    {
        foreach ([
            'https://youtu.be/Y9he93Z2FY8',
            'https://youtu.be/Y9he93Z2FY8?si=abc',
            'https://www.youtube.com/watch?v=Y9he93Z2FY8',
            'https://www.youtube.com/watch?feature=share&v=Y9he93Z2FY8',
            'https://www.youtube.com/embed/Y9he93Z2FY8',
            'https://youtube.com/shorts/Y9he93Z2FY8',
        ] as $url) {
            $this->assertSame('Y9he93Z2FY8', Ui::youtubeId($url), $url);
        }

        $this->assertNull(Ui::youtubeId('https://vimeo.com/123'));
        $this->assertNull(Ui::youtubeId('https://evil.example/?v=Y9he93Z2FY8'));
        $this->assertNull(Ui::youtubeId(null));
    }

    public function test_startseite_zeigt_info_film_ohne_youtube_zu_laden(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Das Projekt in bewegten Bildern.')
            ->assertSee('https://youtu.be/Y9he93Z2FY8', false)
            ->assertDontSee('<iframe', false)
            ->assertDontSee('youtube-nocookie', false);
    }

    public function test_info_film_hat_hinweis_auf_ursprungskonzept(): void
    {
        $this->get('/')->assertOk()->assertSee('Der Film zeigt noch das ursprüngliche Konzept mit Dorfladen und Café.');
    }

    public function test_migration_setzt_hinweis_nur_wenn_er_fehlt(): void
    {
        $home = Page::where('slug', 'startseite')->first();
        $blocks = $home->blocks;
        $video = collect($blocks)->search(fn ($b) => $b['type'] === 'video');
        unset($blocks[$video]['data']['note']);
        $blocks[] = ['type' => 'video', 'data' => ['url' => 'https://youtu.be/Y9he93Z2FY8', 'note' => 'Eigener Hinweis']];
        $home->update(['blocks' => $blocks]);

        (require database_path('migrations/2026_12_09_130000_add_note_to_info_film.php'))->up();

        $blocks = Page::where('slug', 'startseite')->first()->blocks;
        $this->assertSame(ContentSeeder::INFO_FILM_NOTE, $blocks[$video]['data']['note']);
        $this->assertSame('Eigener Hinweis', end($blocks)['data']['note']);
    }

    public function test_eingebettet_erst_nach_klick(): void
    {
        $this->pageWithVideo(['url' => 'https://youtu.be/Y9he93Z2FY8', 'embed' => true]);

        $this->get('/film')->assertOk()
            ->assertSee('data-video="Y9he93Z2FY8"', false)
            ->assertSee('data-video-play', false)
            ->assertDontSee('<iframe', false);
    }

    public function test_ungueltiger_link_zeigt_nichts(): void
    {
        $this->pageWithVideo(['heading' => 'Kein Film', 'url' => 'https://example.com']);

        $this->get('/film')->assertOk()->assertDontSee('Kein Film');
    }

    public function test_migration_fuegt_film_einmal_unter_dem_titelbereich_ein(): void
    {
        $home = Page::where('slug', 'startseite')->first();
        $home->update(['blocks' => collect($home->blocks)->reject(fn ($b) => $b['type'] === 'video')->values()->all()]);

        $migration = require database_path('migrations/2026_12_06_120000_add_info_film_to_home.php');
        $migration->up();
        $migration->up();

        $types = collect(Page::where('slug', 'startseite')->first()->blocks)->pluck('type');
        $this->assertSame(['hero', 'video'], $types->take(2)->all());
        $this->assertSame(1, $types->filter(fn ($t) => $t === 'video')->count());
    }

    private function pageWithVideo(array $data): void
    {
        Page::create([
            'title' => 'Film',
            'slug' => 'film',
            'blocks' => [['type' => 'video', 'data' => $data]],
            'is_published' => true,
        ]);
    }
}
