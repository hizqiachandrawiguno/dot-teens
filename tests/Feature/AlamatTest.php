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
        foreach (['/', '/datang', '/orang-tua'] as $url) {
            $this->get($url)->assertOk()->assertSee(Alamat::PETA)->assertSee('Jl. Raya Muchtar No.73')->assertDontSee('maps.app.goo.gl/QpW5g');
        }
    }
}
