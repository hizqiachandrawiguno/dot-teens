<?php

namespace Tests\Feature;

use App\Http\Controllers\CashController;
use App\Models\ActivityLog;
use App\Models\CashExpense;
use App\Models\CashInflow;
use App\Models\CashPayment;
use App\Models\CashPeriod;
use App\Models\CashSetting;
use App\Models\CashVolunteer;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Member;
use App\Models\User;
use App\Support\Uang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Kas dan scan tiket. */
class KasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'bendahara', 'status' => 'approved', 'name' => 'Bu Bendahara']));
        CashController::ensureTablesExist();
        CashVolunteer::query()->delete();
        CashPeriod::query()->delete();
        CashPeriod::create(['name' => 'Kas Oktober 2026', 'weeks_count' => 4, 'amount' => 20000, 'is_active' => true]);
        CashPeriod::create(['name' => 'Kas November 2026', 'weeks_count' => 5, 'amount' => 25000, 'is_active' => true]);
    }

    private function anak(string $nama = 'Ani', string $nomor = '081299990000'): CashVolunteer
    {
        return CashVolunteer::create(['name' => $nama, 'phone' => $nomor, 'division' => 'The Lions', 'is_active' => true]);
    }

    private function bayar(CashVolunteer $a, string $jumlah, array $isi = [])
    {
        return $this->post('/admin/kas/payment/store', $isi + ['cash_volunteer_id' => $a->id, 'amount' => $jumlah, 'paid_at' => now()->toDateString(), 'payment_method' => 'cash']);
    }

    private function terbayar(CashVolunteer $a): array
    {
        return CashPayment::where('cash_volunteer_id', $a->id)->orderBy('cash_period_id')->pluck('amount_paid')->all();
    }

    public function test_opening_the_page_never_deletes_september(): void
    {
        $p = CashPeriod::create(['name' => 'Kas September 2027', 'weeks_count' => 4, 'amount' => 20000, 'is_active' => true]);
        CashPayment::create(['cash_volunteer_id' => $this->anak()->id, 'cash_period_id' => $p->id, 'amount_paid' => 20000, 'paid_at' => now()]);
        foreach (['', '/anak', '/atur'] as $h) $this->get("/admin/kas{$h}")->assertOk();
        $this->assertModelExists($p);
        $this->assertSame(1, CashPayment::count());
    }

    public function test_payment_fills_the_oldest_month_first(): void
    {
        $a = $this->anak();
        $this->bayar($a, '5.000')->assertSessionHas('success');
        $this->assertSame([5000], $this->terbayar($a));
        $this->bayar($a, 'Rp 20.000', ['notes' => 'titip Rio']);
        $this->assertSame([20000, 5000], $this->terbayar($a));
        $this->assertStringContainsString('Rp 5.000; ', CashPayment::first()->notes);
        $this->assertStringContainsString('Rp 15.000 (titip Rio)', CashPayment::first()->notes);

        // Kelebihan tidak boleh hilang diam-diam
        $this->bayar($a, '20.001')->assertSessionHas('error');
        $this->assertSame([20000, 5000], $this->terbayar($a));
        $this->bayar($a, '20.000');
        $this->bayar($a, '5.000')->assertSessionHas('error', fn ($p) => str_contains($p, 'sudah lunas'));
        $this->assertSame([20000, 25000], $this->terbayar($a));

        $b = $this->anak('Budi');
        $this->bayar($b, '10000', ['period_id' => CashPeriod::latest('id')->first()->id]);
        $this->assertSame([10000], $this->terbayar($b));
        $this->assertSame('Kas November 2026', CashPayment::latest('id')->first()->period->name);
        foreach (['', '0', 'abc'] as $salah) $this->bayar($b, $salah)->assertSessionHasErrors('amount');
        $this->bayar($b, '5000', ['paid_at' => now()->addDay()->toDateString()])->assertSessionHasErrors('paid_at');
        $this->get('/admin/kas/anak?status=lunas')->assertViewHas('orang', fn ($o) => $o->pluck('name')->all() === ['Ani']);
        $this->get('/admin/kas/anak')->assertSee('1 dari 2 orang sudah lunas. Belum dibayar Rp 35.000.');
    }

    public function test_ledger_balance_filters_and_csv(): void
    {
        $a = $this->anak();
        $hari = fn ($n) => now()->subDays($n)->toDateString();
        $this->post('/admin/kas/inflow/store', ['title' => 'Jualan risol', 'category' => 'dana_usaha', 'amount' => '100.000', 'received_date' => $hari(9), 'payment_method' => 'cash', 'payer_name' => '=1+1'])->assertSessionHas('success');
        $this->post('/admin/kas/expense/store', ['title' => 'Nasi kotak', 'category' => 'Konsumsi', 'amount' => '150.000', 'expense_date' => $hari(5)])->assertSessionHas('success');
        $this->bayar($a, '20.000', ['paid_at' => $hari(2)]);

        $this->get('/admin/kas')->assertViewHas('saldo', -30000)->assertSee('-Rp 30.000')
            ->assertViewHas('baris', fn ($b) => collect($b->items())->pluck('saldo')->all() === [-30000, -50000, 100000]);
        $this->get('/admin/kas?jenis=keluar')->assertSee('Nasi kotak')->assertDontSee('Jualan risol, ');
        foreach (['jenis=kas' => 1, 'jenis=keluar%3AKonsumsi' => 1, 'jenis=masuk' => 2, 'cari=RISOL' => 1, 'bulan=2020-01' => 0, 'cari[]=x' => 3] as $q => $n) {
            $this->get("/admin/kas?{$q}")->assertOk()->assertViewHas('baris', fn ($b) => $b->total() === $n);
        }

        $csv = $this->get('/admin/kas/export-cashflow')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString(',-30000', $csv);
        $this->assertStringContainsString('Ani,"The Lions",081299990000,Sebagian,25000,20000,0', $this->get('/admin/kas/export-csv')->streamedContent());

        $this->post('/admin/kas/expense/delete/' . CashExpense::first()->id);
        $this->get('/admin/kas')->assertViewHas('saldo', 120000);
        $this->assertStringContainsString('Rp 150.000', ActivityLog::where('action', 'like', 'HAPUS%')->first()->description);
        $this->assertSame('-Rp 5.000', Uang::rp(-5000));
    }

    public function test_receipt_photo_is_saved_and_removed(): void
    {
        $this->post('/admin/kas/inflow/store', ['title' => 'Donasi', 'category' => 'donatur', 'amount' => '1000', 'received_date' => now()->toDateString(), 'payment_method' => 'transfer', 'proof_image' => UploadedFile::fake()->image('bukti.jpg')]);
        $m = CashInflow::first();
        $this->assertFileExists(public_path($m->proof_image));
        $this->get('/admin/kas')->assertSee('Lihat bukti');
        $this->post("/admin/kas/inflow/delete/{$m->id}");
        $this->assertFileDoesNotExist(public_path($m->proof_image));

        // Satu foto untuk dua bulan baru dihapus setelah dua-duanya dihapus
        $this->bayar($this->anak(), '45.000', ['proof_image' => UploadedFile::fake()->image('bukti.png')]);
        [$x, $y] = CashPayment::all();
        $this->post("/admin/kas/payment/delete/{$x->id}");
        $this->assertFileExists(public_path($y->proof_image));
        $this->post("/admin/kas/payment/delete/{$y->id}");
        $this->assertFileDoesNotExist(public_path($y->proof_image));

        $this->post('/admin/kas/expense/store', ['title' => 'x', 'category' => 'Lainnya', 'amount' => '1', 'expense_date' => now()->toDateString(), 'receipt_image' => UploadedFile::fake()->create('jahat.php', 5)])->assertSessionHasErrors('receipt_image');
        $this->assertSame(0, CashExpense::count());
    }

    public function test_people_months_and_bank_account(): void
    {
        $a = $this->anak();
        $this->bayar($a, '5000');
        $this->post("/admin/kas/volunteer/delete/{$a->id}")->assertSessionHas('error');
        $this->assertModelExists($a);
        $this->post("/admin/kas/volunteer/update/{$a->id}", ['name' => 'Ani', 'phone' => '', 'division' => 'Jireh', 'is_active' => '0'])->assertSessionHas('success');
        $this->get('/admin/kas/anak')->assertViewHas('orang', fn ($o) => $o->isEmpty());
        $this->get('/admin/kas/anak?status=nonaktif')->assertSee('Jireh, tidak aktif');
        $this->post('/admin/kas/volunteer/store', ['name' => 'Caca', 'division' => 'Jireh']);
        $this->post('/admin/kas/volunteer/delete/' . CashVolunteer::firstWhere('name', 'Caca')->id)->assertSessionHas('success');

        [$okt, $nov] = CashPeriod::orderBy('id')->get();
        $this->post("/admin/kas/period/delete/{$okt->id}")->assertSessionHas('error');
        $this->post("/admin/kas/period/delete/{$nov->id}")->assertSessionHas('success');
        $this->post('/admin/kas/period/store', ['name' => 'Kas Januari 2027', 'weeks_count' => 5])->assertSessionHas('success');
        $this->post('/admin/kas/period/store', ['name' => 'Kas Januari 2027', 'weeks_count' => 5])->assertSessionHasErrors('name');
        $this->assertSame(25000, CashPeriod::firstWhere('name', 'Kas Januari 2027')->amount);

        $this->post('/admin/kas/settings', ['bank_info' => 'BCA 111 a.n Contoh']);
        $this->assertSame('BCA 111 a.n Contoh', CashSetting::rekening());
        $this->get('/admin/kas/atur')->assertSee('mengganti rekening kas');
    }

    public function test_reminder_never_goes_to_the_placeholder_number(): void
    {
        $palsu = $this->anak('Veli', '08123456789');
        $this->get("/admin/kas/send-wa/{$palsu->id}")->assertRedirect('/admin/kas/anak')->assertSessionHas('error');
        $this->get('/admin/kas/anak')->assertDontSee("send-wa/{$palsu->id}")->assertDontSee('08123456789');
        $url = $this->get("/admin/kas/send-wa/{$this->anak()->id}")->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/6281299990000?text=', $url);
        $this->assertStringContainsString('Rp 45.000', urldecode($url));
    }

    public function test_sync_from_members(): void
    {
        $this->anak('Veli', '08123456789');
        foreach (['Veli' => '0811', 'Kembar' => '-'] as $n => $wa) Member::create(['name' => $n, 'phone_number' => $wa . ($wa === '-' ? '' : '2223333'), 'birth_date' => '2010-01-01']);
        Member::create(['name' => 'Kembar', 'phone_number' => '08127778888', 'birth_date' => '2011-01-01']);
        $this->post('/admin/kas/sync-members')->assertSessionHas('success', '2 nama dari data jemaat sudah masuk.');
        $this->assertSame('08112223333', CashVolunteer::firstWhere('name', 'Veli')->phone);
        $this->post('/admin/kas/sync-members');
        $this->assertSame(3, CashVolunteer::count());
    }

    public function test_scanning_tickets(): void
    {
        [$ini, $lain] = collect(['Natal', 'Camp'])->map(fn ($t) => Event::create(['title' => $t, 'description' => 'x', 'event_date' => now()->toDateString(), 'location' => 'Aula']))->all();
        $daftar = fn ($e, $kode, $nama) => EventRegistration::create(['event_id' => $e->id, 'ticket_code' => $kode, 'name' => $nama, 'phone' => '0812', 'category' => 'SMP', 'status' => 'registered']);
        $a = $daftar($ini, 'DRN-AAA11', '<img src=x onerror=alert(1)>');
        $daftar($lain, 'DRN-BBB22', 'Budi');
        $scan = fn ($kode) => $this->postJson('/admin/events/scan-process', ['ticket_code' => $kode, 'event_id' => $ini->id]);

        $scan('https://dotsawangan.com/event/ticket/DRN-AAA11')->assertOk()->assertJson(['success' => true, 'status' => 'success']);
        $this->assertSame(['attended', 'Bu Bendahara'], [$a->refresh()->status, $a->scanned_by]);
        $scan('drn-aaa11')->assertJson(['success' => false, 'status' => 'already_attended']);
        $scan('DRN-BBB22')->assertNotFound()->assertJson(['status' => 'wrong_event', 'message' => 'Tiket Budi untuk acara lain: Camp.']);
        $scan('NGAWUR')->assertNotFound()->assertJson(['status' => 'not_found']);
        $this->assertSame(1, ActivityLog::where('action', 'SCAN KEHADIRAN')->count());
        $this->get("/admin/events/scan/{$ini->id}")->assertOk()->assertDontSee('<img src=x', false);
    }
}
