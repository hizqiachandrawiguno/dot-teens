<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Data jemaat: kelas yang naik sendiri, kelengkapan, dan halaman pastoral. */
class DataJemaatTest extends TestCase
{
    use RefreshDatabase;

    private function anak(array $isi = []): Member
    {
        return Member::forceCreate($isi + [
            'name' => 'Maureen Contoh', 'nickname' => 'Maureen', 'phone_number' => '+6281200001111', 'birth_date' => '2011-05-02',
            'address' => 'Jl. Rahasia 9', 'district' => 'Sawangan', 'grade' => 9, 'grade_year' => 2026, 'school' => 'SMPN 1 Depok',
            'fire_cell' => 'Awesome', 'is_joined' => true, 'interests' => ['musik'],
            'parent_name' => 'Ibu Contoh', 'parent_phone' => '+6281200002222', 'consent_at' => now(),
        ]);
    }

    public function test_grade_goes_up_every_july(): void
    {
        $a = $this->anak();
        foreach (['2027-06-30' => 'Kelas 9', '2027-07-01' => 'Kelas 10', '2030-06-30' => 'Kelas 12', '2031-08-01' => 'Sudah lulus'] as $hari => $kelas) {
            $this->travelTo($hari);
            $this->assertSame($kelas, $a->fresh()->nama_kelas, $hari);
        }
        $this->assertSame(1, Member::kelas(13)->count());
        $this->travelTo('2027-07-01');
        $this->assertSame([0, 1, 0], [Member::kelas(9)->count(), Member::kelas(10)->count(), Member::kelas(13)->count()]);
        $this->assertSame('-', (new Member)->nama_kelas);
    }

    public function test_missing_answers_are_listed(): void
    {
        $this->assertSame([], $this->anak()->fresh()->kurang());
        $this->assertSame([], $this->anak(['grade' => 13, 'school' => null, 'fire_cell' => null, 'fire_cell_ragu' => false])->fresh()->kurang());
        $kurang = $this->anak(['address' => '', 'birth_date' => Member::TANGGAL_KOSONG, 'phone_number' => '-', 'fire_cell' => null, 'interests' => null, 'consent_at' => null])->fresh()->kurang();
        $this->assertSame(['phone_number', 'birth_date', 'address', 'fire_cell', 'interests', 'consent'], $kurang);
    }

    public function test_attendance_is_saved_once_and_reactivates(): void
    {
        $a = $this->anak(['inactive_at' => now()]);
        $this->assertSame(0, Member::aktif()->count());
        $this->assertTrue(Attendance::catat($a, '2027-01-03'));
        $this->assertFalse(Attendance::catat($a, '2027-01-03'));
        $this->assertSame(1, Attendance::count());
        $this->assertNull($a->fresh()->inactive_at);
    }

    public function test_columns_are_added_without_migration(): void
    {
        Schema::table('members', fn ($t) => $t->dropUnique(['device_token']));
        Schema::table('members', fn ($t) => $t->dropColumn(array_keys(Member::KOLOM_BARU)));
        Member::pastikanKolom();
        Member::pastikanKolom();
        $this->assertTrue(Schema::hasColumns('members', array_keys(Member::KOLOM_BARU)));
    }

    private function masuk(string $peran): void
    {
        $this->actingAs(User::factory()->create(['role' => $peran, 'status' => 'approved']));
    }

    public function test_pastoral_can_filter(): void
    {
        $this->travelTo('2027-01-05');
        $this->masuk('div_pastoral');
        $this->anak();
        $this->anak(['name' => 'Budi Lain', 'nickname' => 'Budi', 'grade' => 12, 'school' => 'SMAN 2', 'district' => 'Beji', 'fire_cell' => null, 'fire_cell_ragu' => false, 'interests' => ['doa'], 'address' => null]);
        $this->anak(['name' => 'Cici Pindah', 'inactive_at' => now()]);
        $lihat = fn ($q) => collect($this->get("/admin/pastoral/jemaat?{$q}")->assertOk()->viewData('jemaat')->items())->pluck('name')->all();
        $this->assertSame(['Budi Lain', 'Maureen Contoh'], $lihat(''));
        foreach (['kelas=9' => 'Maureen Contoh', 'kelas=12' => 'Budi Lain', 'sekolah=SMAN+2' => 'Budi Lain', 'kecamatan=Sawangan' => 'Maureen Contoh', 'cell=Awesome' => 'Maureen Contoh',
            'cell=belum' => 'Budi Lain', 'minat=doa' => 'Budi Lain', 'status=kurang' => 'Budi Lain', 'status=nonaktif' => 'Cici Pindah', 'cari=maureen' => 'Maureen Contoh'] as $q => $nama) {
            $this->assertSame([$nama], $lihat($q), $q);
        }
        $this->assertSame([], $lihat('kelas=7'));
        $this->assertCount(2, $lihat('kelas[]=9&cari[]=x'));

        $csv = $this->get('/admin/pastoral/jemaat/unduh?kelas=9')->assertOk()->streamedContent();
        foreach (['Maureen Contoh', 'Kelas 9', 'Musik dan pujian', 'Jl. Rahasia 9', '+6281200002222'] as $isi) $this->assertStringContainsString($isi, $csv);
        $this->assertStringNotContainsString('Budi Lain', $csv);
    }

    public function test_pastoral_can_edit_deactivate_and_unlink_phone(): void
    {
        $this->masuk('div_pastoral');
        $a = $this->anak();
        $a->forceFill(['device_token' => 'rahasia'])->save();
        Attendance::catat($a, '2027-01-03');
        $alamat = "/admin/pastoral/jemaat/{$a->id}";
        $this->get($alamat)->assertOk()->assertSee('value="Maureen Contoh"', false)->assertSee('Jl. Rahasia 9');
        // Pengurus boleh menyimpan walau ada yang belum diketahui
        $this->put($alamat, ['name' => 'Maureen Baru', 'nickname' => 'Mo', 'phone_number' => '', 'birth_date' => '', 'grade' => '10', 'fire_cell' => ''])->assertRedirect()->assertSessionHas('success');
        $a->refresh();
        $this->assertSame(['Maureen Baru', 10, 'Awesome', '-', null], [$a->name, $a->kelas_kini, $a->fire_cell, $a->phone_number, $a->tanggal_lahir]);
        $this->put($alamat, ['name' => '', 'phone_number' => '12'])->assertSessionHasErrors(['name', 'phone_number']);

        $this->post("{$alamat}/aksi", ['aksi' => 'putuskan']);
        $this->assertNull($a->fresh()->device_token);
        $this->post("{$alamat}/aksi", ['aksi' => 'nonaktif']);
        $this->get($alamat)->assertSee('ditandai tidak aktif'); // pesan suksesnya memuat nama, jadi dihabiskan dulu
        foreach (['/admin/pastoral?tanggal=2026-12-01', '/admin/pastoral/sapa'] as $h) $this->get($h)->assertOk()->assertDontSee('Maureen Baru');
        $this->get('/admin/pastoral/recap?filter_date=2027-01-03')->assertSee('Maureen Baru');
        $this->post("{$alamat}/aksi", ['aksi' => 'aktif']);
        $this->assertNull($a->fresh()->inactive_at);
        $this->post("{$alamat}/aksi", ['aksi' => 'ngawur'])->assertSessionHasErrors();
    }

    public function test_cell_division_assigns_without_seeing_family_data(): void
    {
        $this->masuk('div_cell');
        $a = $this->anak(['fire_cell' => null, 'is_joined' => false, 'fire_cell_ragu' => true]);
        $this->get('/admin/anggota')->assertOk()->assertSee('Maureen Contoh')->assertSee('Tidak tahu Fire Cell-nya')
            ->assertDontSee('Jl. Rahasia 9')->assertDontSee('+6281200002222')->assertDontSee('Ibu Contoh');
        $this->post("/admin/anggota/{$a->id}/cell", ['fire_cell' => 'Karangan'])->assertSessionHasErrors('fire_cell');
        $this->post("/admin/anggota/{$a->id}/cell", ['fire_cell' => 'Awesome'])->assertSessionHas('success');
        $this->assertSame(['Awesome', true, false], [$a->fresh()->fire_cell, $a->fresh()->is_joined, $a->fresh()->fire_cell_ragu]);
        $this->get("/admin/pastoral/jemaat/{$a->id}")->assertForbidden();
        $this->get('/admin/pastoral/jemaat/unduh')->assertForbidden();
    }
}
