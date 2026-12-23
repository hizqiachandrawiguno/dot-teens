<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_and_parents_pages_render_and_are_in_sitemap(): void
    {
        $this->get('/privasi')->assertOk()->assertSee('Kebijakan Privasi')->assertSee('0851-7328-0626');
        $this->get('/orang-tua')->assertOk()->assertSee('Untuk Orang Tua')->assertSee('Fire Cell');

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('https://dotsawangan.com/privasi', false)
            ->assertSee('https://dotsawangan.com/orang-tua', false);
    }

    public function test_safeguarding_draft_is_hidden_from_public_but_visible_to_logged_in_staff(): void
    {
        $this->get('/orang-tua')->assertDontSee('Komitmen keamanan anak');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/orang-tua')
            ->assertSee('Komitmen keamanan anak')
            ->assertSee('DRAF');
    }

    public function test_public_pages_share_the_same_navigation(): void
    {
        foreach (['/', '/about', '/cells', '/gallery', '/privasi', '/orang-tua', '/twibbon'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            foreach (['Beranda', 'Tentang', 'Acara', 'Fire Cell', 'Galeri', 'FAQ', 'Orang Tua', 'Gabung Sekarang'] as $label) {
                $this->assertStringContainsString('>'.$label.'<', $html, "$page: $label");
            }
        }
    }
}
