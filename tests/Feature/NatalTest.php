<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NatalTest extends TestCase
{
    use RefreshDatabase;

    public function test_christmas_accents_appear_and_disappear_by_date(): void
    {
        // Batas dihitung dengan waktu Jakarta
        foreach (['2026-12-14 23:59' => false, '2026-12-15 00:00' => true, '2026-12-25 12:00' => true, '2027-01-06 23:59' => true, '2027-01-07 00:00' => false, '2027-07-01 12:00' => false] as $time => $shown) {
            $this->travelTo(Carbon::parse($time, 'Asia/Jakarta'));
            $home = $this->get('/')->assertOk();
            $about = $this->get('/about')->assertOk();
            $shown ? $home->assertSee('class="untai-awal"', false)->assertSee('audio/jingle-bells-jazz.mp3')->assertSee('Lukas 2:11') : $home->assertDontSee('class="untai-awal"', false)->assertDontSee('jingle-bells-jazz')->assertDontSee('Lukas 2:11');
            $shown ? $about->assertSee('natal-gantung.svg') : $about->assertDontSee('natal-');
        }
    }
}
