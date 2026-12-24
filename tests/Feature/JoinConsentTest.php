<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JoinConsentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return $extra + [
            'name' => 'Teman Baru', 'nickname' => 'Teman', 'phone_number' => '81234567890', 'birth_date' => '2010-05-01',
            'address' => 'Jl. Contoh 1', 'district' => 'Sawangan', 'grade' => '10', 'school' => 'SMAN 1',
            'fire_cell' => 'belum', 'interests' => ['belum'], 'parent_name' => 'Ibu Contoh', 'parent_phone' => '081299990000',
        ];
    }

    public function test_join_without_consent_is_rejected(): void
    {
        $this->from('/')->post('/join-us', $this->payload())
            ->assertRedirect('/')
            ->assertSessionHasErrors('consent');

        $this->assertSame(0, Member::count());
    }

    public function test_join_with_consent_saves_member_and_consent_time(): void
    {
        $this->from('/')->post('/join-us', $this->payload(['consent' => '1']))
            ->assertRedirect('/')
            ->assertSessionHas('join_success');

        $member = Member::sole();
        $this->assertSame('+6281234567890', $member->phone_number);
        $this->assertNotNull($member->consent_at);
        $this->assertSame([[], 'Kelas 10', false], [$member->kurang(), $member->nama_kelas, $member->is_joined]);
        $this->assertSame(0, Attendance::count());
    }

    public function test_joining_twice_keeps_one_person_and_reveals_nothing(): void
    {
        $kirim = fn (array $ubah = []) => $this->from('/')->post('/join-us', $this->payload($ubah + ['consent' => '1']));
        $pesan = $kirim()->baseResponse->getSession()->get('join_success');
        $kirim(['name' => 'teman  baru', 'address' => 'Alamat orang iseng'])->assertSessionHas('join_success', $pesan)->assertSessionHasNoErrors();
        $this->assertSame('Jl. Contoh 1', Member::sole()->address);
        // Saudara kembar memakai nomor yang sama
        $kirim(['name' => 'Saudara Baru'])->assertSessionHas('join_success', $pesan);
        $this->assertSame(2, Member::count());
    }

    public function test_closed_form_refuses(): void
    {
        $path = storage_path('app/form_status.txt');
        $lama = is_file($path) ? file_get_contents($path) : null;
        try {
            file_put_contents($path, '0');
            $this->from('/')->post('/join-us', $this->payload(['consent' => '1']))->assertSessionHas('error');
        } finally {
            $lama === null ? unlink($path) : file_put_contents($path, $lama);
        }
        $this->assertSame(0, Member::count());
    }

    public function test_privacy_page_names_the_new_data(): void
    {
        $this->get('/privasi')->assertSee('kecamatan')->assertSee('kelas')->assertSee('minat pelayanan')->assertSee('QR');
    }

    public function test_both_join_forms_show_consent_checkbox_and_privacy_link(): void
    {
        foreach (['/', '/cells'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringContainsString('name="consent"', $html, $page);
            $this->assertStringContainsString('href="/privasi"', $html, $page);
        }
    }
}
