<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CellSchedule;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Member;
use App\Models\User;
use App\Support\MenuPengurus;
use App\Support\Wa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function masuk(string $role): User
    {
        $user = User::factory()->create(['role' => $role, 'status' => 'approved']);
        $this->actingAs($user);

        return $user;
    }

    private function anggota(array $isi = []): Member
    {
        return Member::create($isi + ['name' => 'Rara', 'phone_number' => '+6281234567890', 'birth_date' => '2009-05-01', 'is_joined' => false]);
    }

    public function test_each_role_only_reaches_its_own_pages(): void
    {
        $halaman = [
            '/admin/anggota' => ['div_cell'],
            '/admin/jadwal-cell' => ['div_cell'],
            '/admin/foto' => ['div_sosmed'],
            '/admin/statistik' => ['div_sosmed'],
            '/admin/pengurus' => [],
            '/admin/pastoral' => ['div_pastoral'],
            '/admin/pastoral/recap' => ['div_pastoral'],
            '/admin/pastoral/sapa' => ['div_pastoral'],
            '/admin/pastoral/jemaat' => ['div_pastoral'],
            '/admin/prayer' => ['div_prayer'],
            '/admin/prayer/download' => ['div_prayer'],
            '/admin/events/create' => ['div_acara'],
            '/admin/events' => ['div_acara'],
            '/admin/kas' => ['bendahara'],
            '/admin/kas/export-csv' => ['bendahara'],
            '/admin/kas/anak' => ['bendahara'],
            '/admin/kas/atur' => ['bendahara'],
            '/admin/aktivitas' => [],
            '/admin/tamu' => ['volunteer', 'div_pastoral', 'div_cell'],
            '/admin/pintu' => ['volunteer', 'div_pastoral'],
        ];
        foreach ($halaman as $url => $boleh) {
            auth()->logout();
            $this->get($url)->assertRedirect('/login');
        }
        foreach (array_keys(MenuPengurus::PERAN) as $role) {
            $this->masuk($role);
            foreach ($halaman as $url => $boleh) {
                $status = $this->get($url)->getStatusCode();
                $this->assertSame($role === 'super_admin' || in_array($role, $boleh) ? 200 : 403, $status, "$role $url");
            }
        }
    }

    public function test_every_menu_item_opens_for_the_role_that_sees_it(): void
    {
        Event::create(['title' => 'Malam Pujian', 'description' => 'x', 'event_date' => now()->addWeek()->toDateString(), 'location' => 'Aula']);
        foreach (array_keys(MenuPengurus::PERAN) as $role) {
            $user = $this->masuk($role);
            foreach (collect(MenuPengurus::untuk($user))->flatten(1) as $m) {
                $this->get($m['alamat'])->assertOk();
            }
            $this->followingRedirects()->get('/admin/dashboard')->assertOk();
        }
    }

    public function test_other_roles_cannot_use_actions_directly(): void
    {
        $m = $this->anggota();
        $g = Gallery::create(['title' => 'Foto', 'image' => 'tidak-ada.jpg']);
        $this->masuk('div_musik');
        $this->post("/admin/update-status/{$m->id}")->assertForbidden();
        $this->get("/admin/member/invite/{$m->id}")->assertForbidden();
        $this->post("/admin/gallery/delete/{$g->id}")->assertForbidden();
        $this->post('/admin/twibbon/reset')->assertForbidden();
        $this->post('/admin/cell-schedule/add', [])->assertForbidden();
        foreach (['events/1/toggle-popup', 'pastoral/recap/reset', 'pastoral/import', 'toggle-form', 'prayer/reset', 'kas/payment/store', 'kas/expense/delete/1', 'kas/settings'] as $aksi) {
            $this->post("/admin/{$aksi}")->assertForbidden();
        }
        $this->delete("/admin/pastoral/member/delete/{$m->id}")->assertForbidden();
        $this->assertModelExists($m);
        $this->assertModelExists($g);
    }

    public function test_home_lists_what_is_waiting(): void
    {
        $this->masuk('super_admin');
        $this->get('/admin/dashboard')->assertSee('Semua beres')->assertSee('Terakhir dikerjakan');

        $this->anggota()->forceFill(['created_at' => now()->subDays(6)])->save();
        User::factory()->create(['role' => 'div_cell', 'status' => 'pending']);
        $this->get('/admin/dashboard')->assertSee('Paling lama menunggu 6 hari')->assertSee('Pengurus minta dibukakan akun')->assertDontSee('Semua beres');

        $this->masuk('div_cell');
        $this->get('/admin/dashboard')->assertSee('Anggota baru belum diajak')->assertDontSee('dibukakan akun')->assertDontSee('Terakhir dikerjakan')->assertDontSee('/admin/kas');
    }

    public function test_new_member_flow(): void
    {
        $m = $this->anggota(['school' => 'SMPN 1']);
        $this->masuk('div_cell');
        $this->get('/admin/anggota')->assertSee('Cocok: The Lions')->assertSee('SMPN 1');
        $this->assertStringStartsWith('https://wa.me/6281234567890', $this->get("/admin/member/invite/{$m->id}")->headers->get('Location'));
        $this->get('/admin/anggota')->assertDontSee('Rara');
        $this->get('/admin/anggota?status=sudah')->assertSee('Rara');
        $this->post("/admin/update-status/{$m->id}");
        $this->get('/admin/anggota?status=masuk')->assertSee('Rara')->assertSee('Batalkan');
        $this->get('/admin/anggota?status[]=x')->assertOk();
    }

    public function test_member_without_birth_date_does_not_break_the_page(): void
    {
        Member::unguarded(fn () => $this->anggota(['birth_date' => '']));
        $this->masuk('div_cell');
        $this->get('/admin/anggota')->assertOk()->assertSee('Rara');
    }

    public function test_cell_schedule_add_edit_delete(): void
    {
        $this->masuk('div_cell');
        $isi = ['cell_group_name' => 'The Lions', 'meeting_date' => now()->addDays(3)->toDateString(), 'meeting_time' => '16:30', 'location' => 'Rumah Budi', 'leader_phone' => '81234567890'];
        $this->post('/admin/cell-schedule/add', $isi)->assertSessionHasNoErrors();
        $j = CellSchedule::first();
        $this->get('/admin/jadwal-cell')->assertSee('Rumah Budi')->assertSee('jam 16.30');
        $this->get('/cells')->assertSee('wa.me/6281234567890', false);

        $this->get("/admin/cell-schedule/edit/{$j->id}")->assertOk()->assertSee('value="16:30"', false);
        $this->post("/admin/cell-schedule/update/{$j->id}", ['location' => 'Aula'] + $isi)->assertRedirect('/admin/jadwal-cell');
        $this->assertSame('Aula', $j->fresh()->location);
        $this->post("/admin/cell-schedule/update/{$j->id}", ['meeting_date' => ''] + $isi)->assertSessionHasErrors('meeting_date');

        $this->post("/admin/cell-schedule/delete/{$j->id}");
        $this->assertModelMissing($j);
        $this->get('/admin/cell-schedule/edit/999')->assertNotFound();
    }

    public function test_gallery_upload_and_delete(): void
    {
        $this->masuk('div_sosmed');
        $this->post('/admin/gallery/add', ['title' => 'Ibadah Natal', 'image' => UploadedFile::fake()->image('a.jpg', 20, 20)])->assertRedirect()->assertSessionHasNoErrors();
        $g = Gallery::first();
        $berkas = public_path('uploads/gallery/' . $g->image);
        $this->assertFileExists($berkas);
        $this->get('/admin/foto')->assertSee('Ibadah Natal')->assertSee('1 foto');
        $this->post("/admin/gallery/delete/{$g->id}");
        $this->assertFileDoesNotExist($berkas);
    }

    public function test_accounts_can_be_approved_rejected_and_moved(): void
    {
        $saya = $this->masuk('super_admin');
        [$a, $b] = User::factory(2)->create(['role' => 'div_cell', 'status' => 'pending'])->all();
        $this->get('/admin/pengurus')->assertSee($a->email)->assertSee('(kamu)');
        $this->post("/admin/user/approve/{$a->id}");
        $this->post("/admin/user/reject/{$b->id}");
        $this->post("/admin/user/role/{$a->id}", ['role' => 'div_sosmed']);
        $this->assertSame(['approved', 'div_sosmed'], [$a->fresh()->status, $a->fresh()->role]);
        $this->assertModelMissing($b);
        $this->post("/admin/user/delete/{$saya->id}");
        $this->assertModelExists($saya);
        $this->get('/admin/aktivitas')->assertSee('ubah role pengurus');
        $this->get('/admin/aktivitas?cari=tidakada')->assertSee('Tidak ada yang cocok');
        $this->assertSame(1, ActivityLog::count());
    }

    public function test_whatsapp_numbers(): void
    {
        foreach (['081234567890', '81234567890', '+62 812-3456-7890', '6281234567890'] as $nomor) {
            $this->assertSame('6281234567890', Wa::nomor($nomor));
        }
    }
}
