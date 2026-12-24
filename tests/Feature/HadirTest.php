<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\User;
use App\Models\Visitor;
use App\Support\Hadir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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

    private function isian(array $ubah = []): array
    {
        return $ubah + [
            'name' => 'Maureen Contoh', 'nickname' => 'Maureen', 'phone_number' => '0812-0000-1111', 'birth_date' => '2011-05-02', 'instagram' => '',
            'address' => 'Jl. Rahasia No. 9', 'district' => 'Sawangan', 'grade' => '9', 'school' => 'SMPN 1 Depok',
            'fire_cell' => 'Awesome', 'interests' => ['musik', 'doa'],
            'parent_name' => 'Ibu Contoh', 'parent_phone' => '081200002222', 'consent' => '1',
        ];
    }

    private function alamat(string $akhir = ''): string
    {
        return '/hadir/' . Hadir::kode() . $akhir;
    }

    /** Buka seperti HP lain: tanpa sesi dan cookie sebelumnya. */
    private function hpLain(): static
    {
        $this->flushSession();
        $this->defaultCookies = $this->unencryptedCookies = [];

        return $this;
    }

    private function ingatHp($jawaban): string
    {
        $kue = $jawaban->getCookie('hadir_hp');
        $this->assertNotNull($kue);
        $this->hpLain()->withCookie('hadir_hp', $kue->getValue());

        return $kue->getValue();
    }

    public function test_first_scan_requires_every_answer(): void
    {
        $this->get($this->alamat())->assertOk()->assertSee('Baru pertama absen');
        $this->assertStringContainsString('no-store', $this->get($this->alamat('/isi'))->assertOk()->assertSee('Nama panggilan')->headers->get('Cache-Control'));
        foreach (array_keys($this->isian()) as $nama) {
            if ($nama === 'instagram') continue;
            $this->post($this->alamat('/isi'), $this->isian([$nama => $nama === 'interests' ? [] : '']))->assertSessionHasErrors($nama);
        }
        foreach (['phone_number' => '123', 'grade' => '6', 'fire_cell' => 'Karangan', 'interests' => ['ngawur'], 'district' => 'Mars', 'birth_date' => '2027-05-01', 'name' => ['x']] as $nama => $salah) {
            $this->post($this->alamat('/isi'), $this->isian([$nama => $salah]))->assertSessionHasErrors();
        }
        $this->assertSame([0, 0], [Member::count(), Attendance::count()]);
    }

    public function test_parent_number_must_differ(): void
    {
        $this->post($this->alamat('/isi'), $this->isian(['parent_phone' => '+62 81200001111']))->assertSessionHasErrors('parent_phone');
    }

    public function test_first_scan_saves_and_marks_present(): void
    {
        Visitor::ensureTableExists();
        $tamu = Visitor::create(['name' => 'Mo', 'phone' => '6281200001111', 'birth_year' => 2011, 'visit_date' => '2027-01-03']);
        $this->post($this->alamat('/isi'), $this->isian())->assertRedirect($this->alamat('/sudah'));
        $this->get($this->alamat('/sudah'))->assertOk()->assertSee('Sudah hadir')->assertSee('Maureen')->assertSee('11.40')->assertDontSee('Rahasia');

        $m = Member::sole();
        $this->assertSame([[], '+6281200001111', 'Kelas 9', true, ['musik', 'doa']], [$m->kurang(), $m->phone_number, $m->nama_kelas, $m->is_joined, $m->interests]);
        $this->assertSame('2027-01-03', substr(Attendance::sole()->attendance_date, 0, 10));
        $this->assertNotNull($tamu->fresh()->arrived_at);
    }

    public function test_next_week_is_one_tap(): void
    {
        $this->ingatHp($this->post($this->alamat('/isi'), $this->isian()));
        $this->travelTo('2027-01-10 11:00');
        $html = $this->get($this->alamat())->assertOk()->assertSee('Hai Maureen')->assertSee('Saya hadir')->getContent();
        foreach (['Rahasia', '1200001111', '1200002222', 'Ibu Contoh'] as $rahasia) $this->assertStringNotContainsString($rahasia, $html);
        $id = Member::sole()->id;
        $this->post($this->alamat('/saya'), ['id' => $id])->assertRedirect($this->alamat('/sudah'));
        $this->post($this->alamat('/saya'), ['id' => $id])->assertRedirect($this->alamat('/sudah'));
        $this->assertSame(2, Attendance::count());

        // HP lain tidak bisa mengabsenkan dengan menebak nomor urut
        $this->hpLain()->post($this->alamat('/saya'), ['id' => $id])->assertRedirect($this->alamat());
        Member::sole()->forceFill(['device_token' => null])->save();
        $this->get($this->alamat())->assertSee('Baru pertama absen');
    }

    public function test_incomplete_member_must_finish_first(): void
    {
        $this->ingatHp($this->post($this->alamat('/isi'), $this->isian()));
        $m = Member::sole();
        $m->update(['address' => null, 'consent_at' => null]);
        $this->travelTo('2027-01-10 11:00');
        $this->post($this->alamat('/saya'), ['id' => $m->id])->assertRedirect($this->alamat('/isi?lengkapi=' . $m->id));
        $this->get($this->alamat('/isi?lengkapi=' . $m->id))->assertSee('name="address"', false)->assertSee('name="consent"', false)->assertDontSee('name="phone_number"', false);
        $this->post($this->alamat('/isi'), ['lengkapi' => $m->id, 'address' => ''])->assertSessionHasErrors(['address', 'consent']);
        $this->assertSame(1, Attendance::count());
        $this->post($this->alamat('/isi'), ['lengkapi' => $m->id, 'address' => 'Jl. Baru 1', 'consent' => '1', 'name' => 'Diganti'])->assertRedirect($this->alamat('/sudah'));
        $this->assertSame([2, 'Jl. Baru 1', 'Maureen Contoh'], [Attendance::count(), $m->fresh()->address, $m->fresh()->name]);
        $this->hpLain()->post($this->alamat('/isi'), ['lengkapi' => $m->id, 'address' => 'Jl. Orang Lain'])->assertRedirect($this->alamat());
        $this->assertSame('Jl. Baru 1', $m->fresh()->address);
    }

    public function test_double_submit_is_one_attendance(): void
    {
        foreach ([1, 2] as $_) $this->post($this->alamat('/isi'), $this->isian())->assertRedirect($this->alamat('/sudah'));
        $this->assertSame([1, 1], [Member::count(), Attendance::count()]);
    }

    public function test_duplicate_is_sent_to_lookup(): void
    {
        $this->post($this->alamat('/isi'), $this->isian());
        $this->hpLain()->post($this->alamat('/isi'), $this->isian(['name' => 'maureen  contoh', 'phone_number' => '081299998888']))
            ->assertRedirect($this->alamat('/cari'))->assertSessionHas('error');
        $this->assertSame(1, Member::count());
    }

    public function test_twins_can_both_register(): void
    {
        $this->post($this->alamat('/isi'), $this->isian());
        $kembar = ['name' => 'Marcel Contoh', 'nickname' => 'Marcel'];
        $this->hpLain()->from($this->alamat('/isi'))->post($this->alamat('/isi'), $this->isian($kembar))->assertSessionHasErrors('saudara');
        $this->get($this->alamat('/isi'))->assertSee('name="saudara"', false);
        $this->post($this->alamat('/isi'), $this->isian($kembar + ['saudara' => '1']))->assertRedirect($this->alamat('/sudah'));
        $this->assertSame([2, 2], [Member::count(), Attendance::count()]);
        // Ganti HP: dua-duanya cocok, jadi memilih nama
        $this->hpLain()->post($this->alamat('/cari'), ['phone_number' => '081200001111', 'birth_date' => '2011-05-02'])->assertOk()->assertSee('Maureen')->assertSee('Marcel');
    }

    public function test_borrowed_phone_is_not_remembered(): void
    {
        $this->post($this->alamat('/isi'), $this->isian(['pinjam' => '1']))->assertRedirect($this->alamat('/sudah'))->assertCookieMissing('hadir_hp');
        $this->get($this->alamat('/sudah'))->assertSee('Anak berikutnya');
        $this->get($this->alamat())->assertDontSee('Maureen');
        $this->hpLain()->post($this->alamat('/cari'), ['phone_number' => '081200001111', 'birth_date' => '2011-05-02', 'pinjam' => '1']);
        $this->post($this->alamat('/saya'), ['id' => Member::sole()->id, 'pinjam' => '1'])->assertRedirect($this->alamat('/sudah'))->assertCookieMissing('hadir_hp');
    }

    public function test_late_submit_has_grace(): void
    {
        $this->travelTo('2027-01-03 14:03');
        $this->get($this->alamat())->assertSee('Absen sudah ditutup');
        $this->post($this->alamat('/isi'), $this->isian())->assertRedirect($this->alamat('/sudah'));
        $this->get($this->alamat('/sudah'))->assertSee('Sudah hadir');
        $this->travelTo('2027-01-03 14:16');
        $this->post($this->alamat('/isi'), $this->isian(['name' => 'Telat', 'phone_number' => '081277776666']))->assertRedirect($this->alamat());
        $this->assertSame(1, Attendance::count());
        $this->get('/hadir/kodelama')->assertSee('QR ini sudah tidak berlaku');
        $this->get('/hadir')->assertSee('Scan QR');
    }

    public function test_fire_cell_answers_and_graduates(): void
    {
        $this->post($this->alamat('/isi'), $this->isian(['fire_cell' => 'belum']));
        $this->post($this->alamat('/isi'), $this->isian(['name' => 'Rio', 'phone_number' => '081277776666', 'fire_cell' => 'tidak-tahu', 'grade' => '13', 'school' => '']));
        [$a, $b] = Member::orderBy('id')->get();
        $this->assertSame([null, false, false], [$a->fire_cell, $a->is_joined, $a->fire_cell_ragu]);
        $this->assertSame([null, false, true, 'Sudah lulus', []], [$b->fire_cell, $b->is_joined, $b->fire_cell_ragu, $b->nama_kelas, $b->kurang()]);
    }

    public function test_lookup_reveals_little_and_is_limited_per_number(): void
    {
        $this->post($this->alamat('/isi'), $this->isian());
        $cari = fn ($wa, $lahir) => $this->hpLain()->from($this->alamat('/cari'))->post($this->alamat('/cari'), ['phone_number' => $wa, 'birth_date' => $lahir]);
        $cari('+62 812 0000 1111', '2011-05-02')->assertOk()->assertSee('Maureen')->assertDontSee('Rahasia')->assertDontSee('Ibu Contoh');
        $this->ingatHp($this->post($this->alamat('/saya'), ['id' => Member::sole()->id]));

        $cari('081200001111', '2011-05-03')->assertRedirect(); $salahTanggal = session('error');
        $cari('081255554444', '2011-05-02')->assertRedirect(); $salahNomor = session('error');
        $this->assertSame($salahTanggal, $salahNomor);

        for ($i = 0; $i < 3; $i++) $cari('081200001111', '2011-05-03');
        $cari('081200001111', '2011-05-02')->assertRedirect();
        $this->assertStringContainsString('Tunggu', session('error'));
        // Satu WiFi gereja: 60 anak dengan nomor berbeda tetap dilayani
        for ($i = 100; $i < 160; $i++) {
            $cari("08129999{$i}0", '2011-05-02')->assertRedirect();
            $this->assertStringNotContainsString('Tunggu', session('error'));
        }
    }

    public function test_works_on_server_without_older_migrations_or_cache_tables(): void
    {
        config(['cache.default' => 'database']);
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
        Schema::table('members', fn ($t) => $t->dropColumn('consent_at'));
        $this->post($this->alamat('/isi'), $this->isian())->assertRedirect($this->alamat('/sudah'));
        $this->hpLain()->post($this->alamat('/cari'), ['phone_number' => '081200001111', 'birth_date' => '2011-05-02'])->assertOk()->assertSee('Maureen');
        $this->from('/')->post('/join-us', $this->isian(['name' => 'Rio', 'phone_number' => '081277776666']))->assertSessionHas('join_success');
        $this->assertSame(2, Member::whereNotNull('consent_at')->count());
    }

    public function test_qr_library_is_deployed(): void
    {
        $this->assertStringContainsString('public/js/qrcode.js', file_get_contents(base_path('.cpanel.yml')));
    }

    public function test_borrowed_phone_stays_borrowed_when_sent_to_lookup(): void
    {
        $this->post($this->alamat('/isi'), $this->isian());
        $this->hpLain()->post($this->alamat('/isi'), $this->isian(['phone_number' => '081299998888', 'pinjam' => '1']))->assertRedirect($this->alamat('/cari?pinjam=1'));
    }

    public function test_old_member_fills_only_once(): void
    {
        $lama = ['name' => 'Maureen Contoh', 'phone_number' => '081200001111', 'birth_date' => '2011-05-02', 'school' => 'Sekolah lama', 'is_joined' => false];
        $m = Member::create($lama);
        $this->post($this->alamat('/isi'), $this->isian())->assertRedirect($this->alamat('/sudah'));
        $this->assertSame([[], 'Sekolah lama', 'Awesome', true, 9, 1], [$m->fresh()->kurang(), $m->fresh()->school, $m->fresh()->fire_cell, $m->fresh()->is_joined, $m->fresh()->kelas_kini, Attendance::count()]);

        $b = Member::create(['name' => 'Rio Lama', 'phone_number' => '081277776666'] + $lama);
        $this->from('/')->post('/join-us', $this->isian(['name' => 'Rio Lama', 'phone_number' => '081277776666']))->assertSessionHas('join_success');
        $this->assertSame([], $b->fresh()->kurang());
        $this->assertSame(2, Member::count());
    }

    public function test_unknown_birth_date_is_matched_but_never_searchable(): void
    {
        $m = Member::create(['name' => 'Maureen Contoh', 'phone_number' => '+6281200001111', 'birth_date' => Member::TANGGAL_KOSONG, 'is_joined' => false]);
        $this->from($this->alamat('/cari'))->post($this->alamat('/cari'), ['phone_number' => '081200001111', 'birth_date' => Member::TANGGAL_KOSONG])->assertRedirect()->assertSessionHas('error');
        $this->post($this->alamat('/isi'), $this->isian())->assertRedirect($this->alamat('/sudah'));
        $this->assertSame([1, '2011-05-02'], [Member::count(), $m->fresh()->tanggal_lahir?->format('Y-m-d')]);
    }

    public function test_double_tap_on_borrowed_phone_still_shows_green(): void
    {
        $this->post($this->alamat('/isi'), $this->isian());
        $id = Member::sole()->id;
        $this->hpLain()->post($this->alamat('/cari'), ['phone_number' => '081200001111', 'birth_date' => '2011-05-02', 'pinjam' => '1']);
        foreach ([1, 2] as $_) $this->post($this->alamat('/saya'), ['id' => $id, 'pinjam' => '1'])->assertRedirect($this->alamat('/sudah'));
        $this->post($this->alamat('/isi'), ['lengkapi' => $id, 'pinjam' => '1'])->assertRedirect($this->alamat('/sudah'));
        $this->travelTo('2027-01-10 11:00');
        $this->followingRedirects()->post($this->alamat('/saya'), ['id' => $id])->assertSee('Baru pertama absen')->assertDontSee('Sudah hadir');
        $this->assertSame(1, Attendance::count());
    }
}
