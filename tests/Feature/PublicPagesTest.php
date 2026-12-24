<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Gallery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cells_page_lists_every_fire_cell_and_offers_it_in_the_form(): void
    {
        $response = $this->get('/cells')->assertOk();
        foreach (require resource_path('data/firecell.php') as $cell) {
            $response->assertSee('bareng ' . $cell['ketua'])
                ->assertSee('<option value="' . $cell['nama'] . '"', false);
        }
    }

    public function test_cells_form_confirms_registration_and_keeps_input_on_error(): void
    {
        $data = ['name' => 'Teman Baru', 'nickname' => 'Teman', 'phone_number' => '081234567890', 'birth_date' => '2010-05-01', 'fire_cell' => 'Awesome',
            'address' => 'Jl. Contoh 1', 'district' => 'Beji', 'grade' => '9', 'school' => 'SMPN 1', 'interests' => ['musik'], 'parent_name' => 'Ibu', 'parent_phone' => '081299990000'];

        $this->from('/cells')->followingRedirects()->post('/join-us', $data)
            ->assertSee('Centang persetujuan')
            ->assertSee('value="Teman Baru"', false)
            ->assertSee('<option value="Awesome" selected', false);

        $this->from('/cells')->followingRedirects()->post('/join-us', $data + ['consent' => '1'])
            ->assertSee('Pendaftaran berhasil');
        $this->assertDatabaseHas('members', ['name' => 'Teman Baru', 'fire_cell' => 'Awesome']);
    }

    public function test_gallery_shows_photos_with_album_links_or_an_empty_message(): void
    {
        $this->get('/gallery')->assertOk()->assertSee('Albumnya masih kosong');

        // drive_link tidak ada di migrasi, jadi fotonya tidak disimpan ke database
        $photo = (new Gallery)->forceFill(['title' => 'Retreat "2026" <b>', 'image' => 'a.jpg', 'drive_link' => 'https://drive.google.com/x', 'created_at' => now()]);
        $this->view('gallery', ['galleries' => collect([$photo])])
            ->assertSee('uploads/gallery/a.jpg', false)
            ->assertSee('data-album="https://drive.google.com/x"', false)
            ->assertDontSee('<b>', false)
            ->assertDontSee('Albumnya masih kosong');
    }

    public function test_ticket_page_shows_code_and_is_not_indexed(): void
    {
        $event = Event::create([
            'title' => 'Malam Pujian', 'description' => 'Contoh', 'event_date' => now()->addWeek()->toDateString(),
            'event_waktu' => '18:00', 'event_time' => '18:00', 'location' => 'DOT Room',
        ]);
        EventRegistration::create(['event_id' => $event->id, 'ticket_code' => 'DOT-TES-1', 'name' => 'Teman', 'phone' => '0812', 'category' => 'SMA', 'status' => 'registered']);

        $this->get(route('event.ticket', 'DOT-TES-1'))->assertOk()
            ->assertSee('DOT-TES-1')->assertSee('Malam Pujian')
            ->assertSee('content="noindex"', false);
    }

    public function test_unknown_page_shows_the_friendly_404(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('nggak ada di sini');
    }
}
