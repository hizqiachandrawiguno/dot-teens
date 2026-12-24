<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\CashVolunteer;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Mengosongkan data jemaat lama. Tidak bisa dibatalkan, jadi dijaga berlapis. */
class KosongkanTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/pastoral/kosongkan';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-05 10:00');
        $m = Member::create(['name' => 'Ani Satu', 'phone_number' => '+6281200001111', 'birth_date' => '2011-05-02', 'address' => "Jl. Lama 1, \"Blok A\"", 'fire_cell' => 'Awesome', 'school' => 'SMPN 1', 'parent_name' => 'Ibu', 'parent_phone' => '+6281200002222']);
        Member::create(['name' => 'Budi Pergi', 'phone_number' => '-', 'birth_date' => Member::TANGGAL_KOSONG, 'inactive_at' => now()]);
        Attendance::catat($m, '2027-01-03');
    }

    private function masuk(string $peran = 'super_admin'): void
    {
        $this->actingAs(User::factory()->create(['role' => $peran, 'status' => 'approved']));
    }

    private function cadangkan(): array
    {
        return array_map(fn ($j) => $this->get("/admin/pastoral/cadangan/{$j}")->assertOk()->streamedContent(), ['jemaat', 'absen']);
    }

    private function hapus(string $kata = 'HAPUS SEMUA')
    {
        return $this->from(self::URL)->delete(self::URL, ['kata' => $kata, 'periksa' => '1']);
    }

    public function test_only_super_admin(): void
    {
        $this->masuk('div_pastoral');
        $this->get(self::URL)->assertForbidden();
        $this->get('/admin/pastoral/cadangan/jemaat')->assertForbidden();
        $this->hapus()->assertForbidden();
        $this->assertSame(2, Member::count());
    }

    public function test_needs_fresh_backups_and_the_exact_words(): void
    {
        $this->masuk();
        $this->get(self::URL)->assertOk()->assertSee('2 jemaat')->assertSee('1 catatan absen');
        $this->hapus()->assertSessionHas('error');
        $this->get('/admin/pastoral/cadangan/jemaat');
        $this->hapus()->assertSessionHas('error');
        $this->cadangkan();
        $this->hapus('hapus')->assertSessionHasErrors('kata');
        $this->from(self::URL)->delete(self::URL, ['kata' => 'HAPUS SEMUA'])->assertSessionHasErrors('periksa');
        $this->travel(61)->minutes();
        $this->hapus()->assertSessionHas('error');
        // Ada yang mendaftar setelah cadangan dibuat: cadangannya sudah tidak lengkap
        $this->cadangkan();
        $this->travel(5)->minutes();
        Member::create(['name' => 'Cici Baru', 'phone_number' => '-', 'birth_date' => '2012-01-01']);
        $this->hapus()->assertSessionHas('error');
        $this->assertSame([3, 1], [Member::count(), Attendance::count()]);
        $this->get('/admin/pastoral/cadangan/ngawur')->assertNotFound();
    }

    public function test_empties_only_members_and_attendance_and_backup_restores(): void
    {
        $this->masuk();
        $isi = fn () => collect(Schema::getTableListing(schemaQualified: false))->diff(['members', 'attendances', 'activity_logs', 'sqlite_sequence', 'sessions', 'cache'])->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
        DB::table('prayer_requests')->insert(['name' => 'A', 'topic' => 'Doa', 'created_at' => now(), 'updated_at' => now()]);
        $kas = CashVolunteer::create(['member_id' => Member::first()->id, 'name' => 'Ani Satu', 'phone' => '-', 'division' => 'DOT', 'monthly_due' => 1, 'is_active' => true]);
        $sebelum = $isi();
        [$jemaat, $absen] = $this->cadangkan();
        $this->assertStringContainsString('Budi Pergi', $jemaat);
        $this->assertStringContainsString('2027-01-03,"Ani Satu"', $absen);

        $this->hapus()->assertSessionHas('success');
        $this->assertSame([0, 0], [Member::count(), Attendance::count()]);
        $this->assertSame($sebelum, $isi());
        $this->assertSame('Ani Satu', $kas->fresh()->name);
        $this->assertStringContainsString('2 jemaat', ActivityLog::where('action', 'KOSONGKAN JEMAAT')->sole()->description);
        $this->hapus()->assertSessionHas('error'); // cadangan lama tidak bisa dipakai dua kali

        $this->post('/admin/pastoral/import', ['csv_file' => UploadedFile::fake()->createWithContent('jemaat.csv', $jemaat)])->assertSessionHas('success');
        $ani = Member::where('name', 'Ani Satu')->sole();
        $this->assertSame(['+6281200001111', 'Jl. Lama 1, "Blok A"', '2011-05-02', 'Awesome', '+6281200002222'], [$ani->phone_number, $ani->address, $ani->tanggal_lahir->format('Y-m-d'), $ani->fire_cell, $ani->parent_phone]);
        $this->assertNull(Member::where('name', 'Budi Pergi')->sole()->tanggal_lahir);
    }
}
