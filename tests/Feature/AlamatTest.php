<?php

namespace Tests\Feature;

use App\Support\Alamat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlamatTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_map_link_uses_the_full_address(): void
    {
        $this->assertStringContainsString('No.73', urldecode(Alamat::peta()));
        foreach (['/', '/datang', '/orang-tua'] as $url) {
            $this->get($url)->assertOk()->assertSee(Alamat::peta())->assertSee('Jl. Raya Muchtar No.73')->assertDontSee('maps.app.goo.gl');
        }
    }
}
