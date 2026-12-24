<?php

namespace Tests\Feature;

use App\Models\Kunjungan;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AjakDanStatistikTest extends TestCase
{
    use RefreshDatabase;

    private const HP = 'Mozilla/5.0 (Linux; Android 14) Chrome/120 Mobile';

    private array $isian = ['name' => 'Rara', 'phone' => '081234567890', 'birth_year' => '2011', 'consent' => '1'];

    private function buka(string $url, string $ua = self::HP, array $header = [])
    {
        return $this->withHeaders(['User-Agent' => $ua] + $header)->get($url);
    }

    public function test_invitation_is_shown_and_saved(): void
    {
        $this->get('/ajak?nama=Budi')->assertOk()->assertSee('value="Budi"', false);
        $this->get('/datang?ajak=Budi')->assertSee('diajak Budi ya?')->assertSee('name="ajak" value="Budi"', false);
        $this->post('/datang', $this->isian + ['ajak' => 'Budi']);
        $this->post('/datang', $this->isian); // Kirim ulang tanpa link tidak menghapus nama pengajak
        $this->assertSame(['Budi'], Visitor::pluck('invited_by')->all());

        $this->post('/datang', ['name' => 'Dina', 'ajak' => 'budi'] + $this->isian);
        $this->actingAs(User::factory()->create(['role' => 'volunteer', 'status' => 'approved']))
            ->get('/admin/tamu')->assertSee('Diajak Budi')->assertSee('mengajak 2, sudah datang 0');
    }

    public function test_strange_inviter_names_are_ignored(): void
    {
        foreach (['<script>', 'cek promo.com/abc', '0812345', str_repeat('a', 31)] as $nama) {
            $this->get('/datang?ajak=' . urlencode($nama))->assertOk()->assertDontSee('name="ajak"', false);
        }
        $this->get('/datang?ajak[]=x')->assertOk();
        $this->post('/datang', $this->isian + ['ajak' => ['x']])->assertRedirect('/datang');
        $this->assertNull(Visitor::first()->invited_by);
    }

    public function test_existing_guest_table_gets_the_new_column(): void
    {
        Schema::table('visitors', fn ($t) => $t->dropColumn('invited_by'));
        $this->post('/datang', $this->isian + ['ajak' => 'Budi'])->assertRedirect('/datang');
        $this->assertSame('Budi', Visitor::first()->invited_by);
    }

    public function test_visits_are_counted_once_per_day_with_first_source(): void
    {
        Schema::drop('page_visits'); // Tetap jalan sebelum migrasi
        $this->buka('/?dari=ig');
        $this->buka('/');
        $this->buka('/datang');
        $this->assertSame([3, 1], [(int) Kunjungan::sum('views'), (int) Kunjungan::sum('visits')]);
        $this->assertSame(['Instagram'], Kunjungan::distinct()->pluck('source')->all());

        $this->travel(1)->days();
        $this->buka('/', self::HP, ['Referer' => 'https://www.google.com/']);
        $this->assertSame(1, (int) Kunjungan::where('source', 'Mesin pencari')->sum('visits'));
    }

    public function test_sources(): void
    {
        foreach ([
            ['/', self::HP, [], 'Langsung'],
            ['/', self::HP . ' Instagram 300.0', [], 'Instagram'],
            ['/datang?ajak=Budi', self::HP, [], 'Ajakan teman'],
            ['/?dari=poster', self::HP, [], 'Poster'],
            ['/?dari=ngawur', self::HP, ['Referer' => 'https://contoh.org/x'], 'Website lain'],
        ] as [$url, $ua, $header, $asal]) {
            Kunjungan::query()->delete();
            $this->flushSession();
            $this->flushHeaders();
            $this->buka($url, $ua, $header);
            $this->assertSame([$asal], Kunjungan::pluck('source')->all(), $url);
        }
    }

    public function test_bots_admins_and_background_requests_are_not_counted(): void
    {
        $this->buka('/', 'Mozilla/5.0 (compatible; Googlebot/2.1)');
        $this->buka('/', 'curl/8.0');
        $this->buka('/login');
        $this->buka('/datang', self::HP, ['Sec-Fetch-Mode' => 'cors']);
        $this->flushHeaders();
        $this->actingAs(User::factory()->create(['role' => 'super_admin', 'status' => 'approved']));
        $this->buka('/');
        $this->assertSame(0, Kunjungan::count());
    }

    public function test_statistics_page_access_and_numbers(): void
    {
        $this->get('/admin/statistik')->assertRedirect('/login');
        Kunjungan::catat(now('Asia/Jakarta')->toDateString(), 'datang', 'Instagram', true);
        Kunjungan::catat(now('Asia/Jakarta')->subDays(10)->toDateString(), '/', 'Poster', true);

        $this->actingAs(User::factory()->create(['role' => 'div_sosmed', 'status' => 'approved']));
        $this->get('/admin/dashboard')->assertSee('/admin/statistik');
        $minggu = $this->get('/admin/statistik')->assertOk()->assertSee('Instagram');
        $this->assertSame([1, 1], [$minggu->viewData('kunjungan'), $minggu->viewData('harian')->sum()]);
        $bulan = $this->get('/admin/statistik?hari=30')->assertOk();
        $this->assertSame([2, 2, 30], [$bulan->viewData('kunjungan'), $bulan->viewData('harian')->sum(), $bulan->viewData('harian')->count()]);

        $this->actingAs(User::factory()->create(['role' => 'volunteer', 'status' => 'approved']))->get('/admin/statistik')->assertForbidden();
    }
}
