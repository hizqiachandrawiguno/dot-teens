<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use App\Models\PrayerRequest;
use App\Models\User;
use App\Support\Csv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Absen dan jemaat, pokok doa, acara dan peserta. */
class DivisiTest extends TestCase
{
    use RefreshDatabase;

    private function masuk(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'approved']));
    }

    private function jemaat(string $nama, array $isi = []): Member
    {
        return Member::create($isi + ['name' => $nama, 'phone_number' => '081234567890', 'birth_date' => '2010-05-01', 'is_joined' => true]);
    }

    private function hadir(string $tanggal): array
    {
        return Attendance::whereDate('attendance_date', $tanggal)->orderBy('member_id')->pluck('member_id')->all();
    }

    public function test_saving_attendance_twice_keeps_earlier_people(): void
    {
        $this->masuk('div_pastoral');
        [$a, $b, $c] = [$this->jemaat('Ani'), $this->jemaat('Budi'), $this->jemaat('Caca')];
        $hari = now()->toDateString();

        // Dua orang membuka halaman kosong bersamaan, lalu menyimpan bergantian
        $this->post('/admin/pastoral/attendance', ['tanggal' => $hari, 'hadir' => [$a->id]])->assertSessionHas('success');
        $this->post('/admin/pastoral/attendance', ['tanggal' => $hari, 'hadir' => [$b->id, $a->id]]);
        $this->assertSame([$a->id, $b->id], $this->hadir($hari));

        // Membatalkan satu orang tidak mengubah yang lain
        $this->post('/admin/pastoral/attendance', ['tanggal' => $hari, 'semula' => [$a->id], 'hadir' => [$c->id]]);
        $this->assertSame([$b->id, $c->id], $this->hadir($hari));
        $this->get('/admin/pastoral')->assertSee('2 hadir');

        // Browser mengirim nomor sebagai teks, beberapa orang sekaligus
        $orang = collect(range(1, 12))->map(fn ($i) => (string) $this->jemaat("Anak $i")->id)->all();
        $this->post('/admin/pastoral/attendance', ['tanggal' => $hari, 'semula' => [(string) $b->id, (string) $c->id], 'hadir' => $orang]);
        $this->assertSame(array_map(fn ($id) => (int) $id, $orang), $this->hadir($hari));

        $this->post('/admin/pastoral/attendance', ['tanggal' => $hari])->assertSessionHas('error');
        $this->post('/admin/pastoral/attendance', ['tanggal' => now()->addDay()->toDateString(), 'hadir' => [$a->id]])->assertSessionHasErrors('tanggal');
    }

    public function test_attendance_for_an_earlier_sunday_and_recap(): void
    {
        $this->masuk('div_pastoral');
        $a = $this->jemaat('Ani');
        $lalu = now()->subDays(3)->toDateString();
        $this->post('/admin/pastoral/attendance', ['tanggal' => $lalu, 'hadir' => [$a->id, 9999]]);
        $this->assertSame([$a->id], $this->hadir($lalu));
        $this->get('/admin/pastoral/recap')->assertSee('1 orang hadir')->assertSee('Ani');
        $this->get('/admin/pastoral/recap?filter_date=ngawur')->assertOk();
        $this->get('/admin/pastoral?tanggal[]=x')->assertOk();
        $this->post('/admin/pastoral/recap/reset', ['reset_date' => $lalu]);
        $this->assertSame([], $this->hadir($lalu));
        $this->assertSame('HAPUS ABSENSI', ActivityLog::first()->action);
    }

    public function test_who_needs_a_greeting(): void
    {
        $this->masuk('div_pastoral');
        $this->travelTo('2026-12-28 10:00');
        $lama = $this->jemaat('Lama Hilang');
        $rajin = $this->jemaat('Si Rajin');
        $this->jemaat('Anak Baru');
        $this->jemaat('Pas Hari Ini', ['birth_date' => '2010-12-28']);
        $this->jemaat('Tahun Depan', ['birth_date' => '2011-01-02']);
        $this->jemaat('Tanpa Tanggal', ['birth_date' => Member::TANGGAL_KOSONG]);
        foreach ([[$lama, '2026-10-04'], [$lama, '2026-11-01'], [$rajin, '2026-10-04'], [$rajin, '2026-12-27']] as [$m, $t]) {
            Attendance::create(['member_id' => $m->id, 'attendance_date' => $t]);
        }

        $this->get('/admin/pastoral/sapa')->assertOk()
            ->assertViewHas('ulangTahun', fn ($u) => $u->map(fn ($x) => [$x['orang']->name, $x['umur']])->all() === [['Pas Hari Ini', 16], ['Tahun Depan', 16]])
            ->assertViewHas('lama', fn ($l) => $l->pluck('name')->all() === ['Lama Hilang'])
            ->assertViewHas('belumPernah', fn ($b) => $b->count() === 4)
            ->assertSee('Terakhir datang 1 November 2026');
    }

    public function test_csv_import_keeps_existing_data(): void
    {
        $this->masuk('div_pastoral');
        $ani = $this->jemaat('Ani', ['school' => 'SMPN 1', 'fire_cell' => 'The Lions']);
        $csv = "Nama Lengkap;WhatsApp;Tanggal Lahir\nAni;0899;\nBudi;0812;31/12/2009\nCaca;;ngawur\n;;\n";
        $this->post('/admin/pastoral/import', ['csv_file' => UploadedFile::fake()->createWithContent('data.csv', $csv)])
            ->assertSessionHas('success', '3 data jemaat masuk. 2 baris tanpa tanggal lahir yang benar.');

        $ani->refresh();
        $this->assertSame(['0899', 'SMPN 1', 'The Lions', '2010-05-01', 1], [$ani->phone_number, $ani->school, $ani->fire_cell, substr($ani->birth_date, 0, 10), (int) $ani->is_joined]);
        $this->assertSame('2009-12-31', Member::firstWhere('name', 'Budi')->tanggal_lahir->toDateString());
        $this->assertNull(Member::firstWhere('name', 'Caca')->tanggal_lahir);
        $this->get('/admin/pastoral/jemaat?cari=ani')->assertSee('1 orang yang cocok');
    }

    public function test_member_is_not_deleted_by_opening_a_link(): void
    {
        $this->masuk('div_pastoral');
        $a = $this->jemaat('Ani');
        $this->get("/admin/pastoral/member/delete/{$a->id}")->assertStatus(405);
        $this->assertModelExists($a);
        $this->delete("/admin/pastoral/member/delete/{$a->id}")->assertRedirect();
        $this->assertModelMissing($a);
    }

    public function test_prayer_flow(): void
    {
        $this->masuk('div_prayer');
        $d = PrayerRequest::create(['name' => '=HYPERLINK("x")', 'topic' => "Ujian\nminggu depan", 'status' => 'menunggu']);
        $this->get('/admin/prayer')->assertSee('minggu depan')->assertSee('Belum didoakan (1)');
        $this->get("/admin/prayer/status/{$d->id}/didoakan")->assertStatus(405);
        $this->post("/admin/prayer/status/{$d->id}/ngawur")->assertNotFound();
        $this->post("/admin/prayer/status/{$d->id}/didoakan")->assertRedirect();
        $this->get('/admin/prayer?status=didoakan')->assertSee('minggu depan')->assertSee('Sudah terjawab');
        $this->get('/admin/prayer?status=didoakan&end_date=2020-01-01')->assertDontSee('minggu depan');

        $unduhan = $this->get('/admin/prayer/download')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $unduhan);
        $this->post('/admin/prayer/reset')->assertRedirect();
        $this->assertSame(0, PrayerRequest::count());
    }

    public function test_csv_keeps_phone_numbers_readable(): void
    {
        $this->assertSame(['+628123', '-', "'+1+cmd", "'@x", 'Ani', ''], array_map(Csv::aman(...), ['+628123', '-', '+1+cmd', '@x', 'Ani', null]));
    }

    public function test_event_add_edit_popup_delete(): void
    {
        $this->masuk('div_acara');
        $isi = ['title' => 'Malam Pujian', 'description' => 'Seru', 'event_date' => now()->addWeek()->toDateString(), 'event_waktu' => '17:30', 'location' => 'Aula'];
        $this->get('/admin/events/create')->assertOk();
        $this->post('/admin/events', $isi + ['is_popup' => 1])->assertRedirect('/admin/events');
        $e = Event::first();
        $this->get('/admin/events')->assertSee('Sekarang menampilkan')->assertSee('jam 17.30');
        $this->get("/admin/events/{$e->id}/edit")->assertOk()->assertSee('value="17:30"', false);
        $this->put("/admin/events/{$e->id}", ['title' => 'Malam Doa'] + $isi)->assertRedirect('/admin/events');
        $this->assertSame(['Malam Doa', false], [$e->fresh()->title, $e->fresh()->is_popup]);
        $this->delete("/admin/events/{$e->id}");
        $this->assertModelMissing($e);
    }

    public function test_participants_page_and_actions(): void
    {
        $e = Event::create(['title' => 'Malam Pujian', 'description' => 'x', 'event_date' => now()->toDateString(), 'location' => 'Aula']);
        $this->masuk('volunteer');
        $this->post("/admin/events/{$e->id}/participants/manual", ['name' => 'Dodi', 'status' => 'attended', 'category' => 'SMA'])->assertSessionHasNoErrors();
        $p = EventRegistration::first();
        $this->get("/admin/events/{$e->id}/participants")->assertOk()->assertSee('Dodi')->assertDontSee('08123456789')->assertDontSee('Hapus Dodi')->assertDontSee('Masukkan ke absen');
        $this->delete("/admin/events/participants/{$p->id}")->assertForbidden();
        $this->post("/admin/events/{$e->id}/participants/sync-pastoral")->assertForbidden();

        $this->masuk('div_acara');
        $this->post("/admin/events/{$e->id}/participants/sync-pastoral")->assertSessionHas('success');
        $dodi = Member::firstWhere('name', 'Dodi');
        $this->assertNull($dodi->tanggal_lahir);
        $this->assertSame([$dodi->id], $this->hadir($e->event_date));
        $this->assertStringContainsString('Dodi', $this->get("/admin/events/{$e->id}/export")->streamedContent());
        $this->get("/admin/events/{$e->id}/participants?search=zzz")->assertSee('Tidak ada peserta yang cocok');
        $this->delete("/admin/events/participants/{$p->id}")->assertRedirect();
        $this->assertModelMissing($p);
    }

    public function test_participant_filter_survives_next_page(): void
    {
        $e = Event::create(['title' => 'Malam Pujian', 'description' => 'x', 'event_date' => now()->toDateString(), 'location' => 'Aula']);
        foreach (range(1, 31) as $i) EventRegistration::create(['event_id' => $e->id, 'ticket_code' => "T$i", 'name' => "Anak $i", 'phone' => '0812', 'category' => 'SMP', 'status' => 'registered']);
        $this->masuk('div_acara');
        $this->get("/admin/events/{$e->id}/participants?category=SMP")->assertSee('Halaman 1 dari 2')->assertSee('category=SMP&amp;page=2', false);
    }
}
