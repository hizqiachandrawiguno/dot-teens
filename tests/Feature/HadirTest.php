<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Hadir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Absen lewat QR di pintu. */
class HadirTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-03 11:40:00');
    }

    private function masuk(string $peran): User
    {
        $this->actingAs($user = User::factory()->create(['role' => $peran, 'status' => 'approved']));

        return $user;
    }

    public function test_open_only_around_sunday_service(): void
    {
        $kode = Hadir::kode();
        foreach (['2027-01-03 10:29' => 'belum', '2027-01-03 10:30' => 'buka', '2027-01-03 14:00' => 'buka', '2027-01-03 14:01' => 'selesai', '2027-01-04 12:00' => 'belum'] as $jam => $hasil) {
            $this->travelTo($jam);
            $this->assertSame($hasil, Hadir::cek($kode), $jam);
        }
        $this->travelTo('2027-01-03 14:15');
        $this->assertSame('buka', Hadir::cek($kode, true));
        $this->travelTo('2027-01-03 14:16');
        $this->assertSame('selesai', Hadir::cek($kode, true));
        $this->assertSame('2027-01-10', Hadir::hari()->toDateString());
        $this->travelTo('2027-01-03 09:00');
        $this->assertSame('2027-01-03', Hadir::hari()->toDateString());
    }

    public function test_printed_qr_stays_valid_until_replaced(): void
    {
        $kode = Hadir::kode();
        foreach (['2027-01-10 12:00', '2028-01-02 12:00'] as $jam) {
            $this->travelTo($jam);
            $this->assertSame([$kode, 'buka'], [Hadir::kode(), Hadir::cek($kode)]);
        }
        $this->assertSame('diganti', Hadir::cek('ngawur'));

        $this->masuk('volunteer');
        $this->get('/admin/pintu/qr')->assertOk()->assertSee(route('hadir', $kode))->assertDontSee('cdn')->assertDontSee('Ganti QR');
        $this->post('/admin/pintu/qr/ganti')->assertForbidden();
        $this->masuk('super_admin');
        $this->get('/admin/pintu/qr')->assertSee('Ganti QR');
        $this->post('/admin/pintu/qr/ganti')->assertSessionHas('success');
        $this->assertNotSame($kode, Hadir::kode());
        $this->assertSame('diganti', Hadir::cek($kode));
        $this->assertSame(1, ActivityLog::where('action', 'GANTI QR ABSEN')->count());
    }
}
