<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Gallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_events_and_gallery_from_database_with_escaped_titles(): void
    {
        Event::create([
            'title' => 'Malam "Pujian" <b>', 'description' => 'Contoh', 'event_date' => now()->addWeek()->toDateString(),
            'event_waktu' => '18:00', 'event_time' => '18:00', 'location' => 'DOT Room', 'is_popup' => true,
        ]);
        foreach (['Satu', 'Dua', 'Tiga'] as $title) {
            Gallery::forceCreate(['title' => $title, 'image' => strtolower($title) . '.jpg']);
        }

        $this->get('/')->assertOk()
            ->assertSee('Malam "Pujian" <b>')
            ->assertDontSee('<b>', false)
            ->assertSee('id="kotakAcara"', false)
            ->assertSee('uploads/gallery/satu.jpg', false)
            ->assertSee('uploads/gallery/dua.jpg', false)
            ->assertSee('uploads/gallery/tiga.jpg', false)
            ->assertDontSee('images/cetak/lingkar.webp', false);
    }

    public function test_empty_database_still_has_photos_and_event_message(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('belum ada poster baru')
            ->assertSee('images/cetak/lingkar.webp', false)
            ->assertDontSee('id="kotakAcara"', false);
    }

    public function test_every_fire_cell_and_birth_year_is_listed(): void
    {
        $response = $this->get('/')->assertOk();
        foreach (require resource_path('data/firecell.php') as $cell) {
            $response->assertSee($cell['nama'])->assertSee('bareng ' . $cell['ketua']);
            foreach ($cell['tahun'] as $year) {
                $response->assertSee('data-tahun="' . $year . '"', false);
            }
        }
    }

    public function test_failed_registration_keeps_what_was_typed(): void
    {
        $this->from('/')->followingRedirects()
            ->post('/join-us', ['name' => 'Teman Baru', 'nickname' => 'Teman', 'phone_number' => '081234567890', 'birth_date' => '2010-05-01',
                'address' => 'Jl. Contoh 1', 'district' => 'Sawangan', 'grade' => '9', 'school' => 'SMPN 1'])
            ->assertSee('value="Teman Baru"', false)
            ->assertSee('value="SMPN 1"', false)
            ->assertSee('data-mulai="3"', false)
            ->assertSee('Centang persetujuan');
    }
}
