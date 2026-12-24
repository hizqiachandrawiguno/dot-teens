<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Models\Visitor;
use App\Support\Kalender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VisitorTest extends TestCase
{
    use RefreshDatabase;

    private array $isian = ['name' => 'Rara', 'phone' => '0812-3456-7890', 'birth_year' => '2011', 'consent' => '1'];

    private function pengurus(string $role): User
    {
        return User::factory()->create(['role' => $role, 'status' => 'approved']);
    }

    public function test_next_service_date_uses_jakarta_time(): void
    {
        foreach ([
            '2026-12-24 10:00' => '2026-12-27',
            '2026-12-26 23:59' => '2026-12-27',
            '2026-12-27 00:01' => '2026-12-27',
            '2026-12-27 12:59' => '2026-12-27',
            '2026-12-27 13:00' => '2027-01-03',
        ] as $kini => $minggu) {
            $this->travelTo(Carbon::parse($kini, 'Asia/Jakarta'));
            $this->assertSame("$minggu 12:00", Kalender::mingguIni()->format('Y-m-d H:i'), $kini);
        }
    }

    public function test_visitor_is_saved_once_even_when_sent_twice(): void
    {
        $this->travelTo(Carbon::parse('2026-12-24 10:00', 'Asia/Jakarta'));
        $this->get('/datang')->assertOk()->assertSee('Minggu, 27 Desember');
        $this->post('/datang', $this->isian)->assertRedirect('/datang')->assertSessionHas('tamu', 'Rara');
        $this->post('/datang', ['phone' => '+62 812 3456 7890'] + $this->isian)->assertRedirect('/datang');
        $this->get('/datang')->assertSee('Sampai')->assertSee('wa.me/6285173280626', false);

        $this->assertSame(1, Visitor::count());
        $tamu = Visitor::first();
        $this->assertSame(['6281234567890', 2011, '2026-12-27'], [$tamu->phone, (int) $tamu->birth_year, $tamu->visit_date->toDateString()]);
        $this->assertNotNull($tamu->consent_at);
    }

    public function test_invalid_input_is_rejected(): void
    {
        foreach (['name' => '', 'phone' => '12345', 'birth_year' => '11', 'consent' => null] as $kolom => $isi) {
            $this->post('/datang', [$kolom => $isi] + $this->isian)->assertSessionHasErrors($kolom);
        }
        $this->post('/datang', ['phone' => ['x']] + $this->isian)->assertSessionHasErrors('phone');
        $this->assertSame(0, Visitor::count());
    }

    public function test_works_before_migration_has_run(): void
    {
        Schema::drop('visitors');
        $this->post('/datang', $this->isian)->assertRedirect('/datang');
        $this->assertSame(1, Visitor::count());
    }

    public function test_only_greeters_can_open_the_list(): void
    {
        $this->post('/datang', $this->isian);
        $id = Visitor::first()->id;
        $this->get('/admin/tamu')->assertRedirect('/login');
        foreach (['super_admin', 'volunteer', 'div_pastoral', 'div_cell'] as $role) {
            $this->actingAs($this->pengurus($role))->get('/admin/tamu')->assertOk()->assertSee('Rara')->assertSee('Posteros Shine');
        }
        foreach (['bendahara', 'div_sosmed', 'div_prayer'] as $role) {
            $this->actingAs($this->pengurus($role))->get('/admin/tamu')->assertForbidden();
            $this->post("/admin/tamu/$id/datang")->assertForbidden();
        }
    }

    public function test_mark_arrived_and_delete(): void
    {
        $this->post('/datang', $this->isian);
        $tamu = Visitor::first();
        $this->actingAs($this->pengurus('volunteer'));
        $this->post("/admin/tamu/{$tamu->id}/datang");
        $this->assertNotNull($tamu->fresh()->arrived_at);
        $this->post("/admin/tamu/{$tamu->id}/datang");
        $this->assertNull($tamu->fresh()->arrived_at);
        $this->delete("/admin/tamu/{$tamu->id}")->assertForbidden();
        $this->actingAs($this->pengurus('super_admin'))->delete("/admin/tamu/{$tamu->id}")->assertRedirect();
        $this->assertSame(0, Visitor::count());
    }

    public function test_links_appear_on_admin_pages(): void
    {
        Event::create(['title' => 'Uji', 'description' => 'x', 'event_date' => now()->addWeek()->toDateString(), 'location' => 'Aula']);
        foreach (['super_admin' => '/admin/dashboard', 'div_pastoral' => '/admin/pastoral', 'volunteer' => '/scanner'] as $role => $url) {
            $this->actingAs($this->pengurus($role))->get($url)->assertOk()->assertSee('/admin/tamu');
        }
    }

    public function test_volunteer_without_any_event_lands_on_guest_list(): void
    {
        $this->actingAs($this->pengurus('volunteer'))->followingRedirects()->get('/admin/dashboard')->assertOk()->assertSee('Tamu baru');
    }

    public function test_calendar_files(): void
    {
        $this->travelTo(Carbon::parse('2026-12-24 10:00', 'Asia/Jakarta'));
        $ics = $this->get('/kalender/ibadah')->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')->getContent();
        $this->assertStringContainsString("DTSTART:20261227T050000Z\r\n", $ics);
        $this->assertStringContainsString("RRULE:FREQ=WEEKLY;BYDAY=SU\r\n", $ics);

        $event = Event::create(['title' => 'Malam Doa; Pujian, Bareng 🎉 ' . str_repeat('ramé ', 20), 'description' => 'x', 'event_date' => '2027-01-16', 'event_waktu' => '17:30', 'location' => "Aula\nLantai 2"]);
        $ics = $this->get("/kalender/acara/{$event->id}")->assertOk()->getContent();
        foreach (explode("\r\n", $ics) as $baris) {
            $this->assertLessThanOrEqual(75, strlen($baris));
            $this->assertTrue(mb_check_encoding($baris, 'UTF-8'));
        }
        $utuh = str_replace("\r\n ", '', $ics);
        $this->assertStringContainsString('DTSTART:20270116T103000Z', $utuh);
        $this->assertStringContainsString('SUMMARY:Malam Doa\; Pujian\, Bareng 🎉 ramé', $utuh);
        $this->assertStringContainsString('LOCATION:Aula\nLantai 2', $utuh);
        $this->assertStringNotContainsString('RRULE', $utuh);

        $this->assertStringContainsString('dates=20270116T173000%2F20270116T193000', Kalender::google(Kalender::acara($event)));
        $this->get('/')->assertOk()->assertSee("/kalender/acara/{$event->id}", false)->assertSee('/kalender/ibadah', false);
        $this->get('/kalender/acara/999')->assertNotFound();
    }
}
