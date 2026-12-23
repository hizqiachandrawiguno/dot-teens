<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Gallery;
use App\Services\IndexNow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BingIndexNowTest extends TestCase
{
    use RefreshDatabase;

    private function makeEvent(): Event
    {
        return Event::create([
            'title' => 'Tes', 'description' => 'x', 'event_date' => '2030-01-01',
            'event_waktu' => '17:00', 'location' => 'DOT Room',
        ]);
    }

    public function test_disabled_without_key(): void
    {
        config(['services.indexnow.key' => null]);
        Http::fake();
        $this->withoutDefer();

        $this->makeEvent();

        Http::assertNothingSent();
        $this->get('/indexnow-key.txt')->assertNotFound();
    }

    public function test_key_file_is_served(): void
    {
        config(['services.indexnow.key' => 'abc123-test-key']);
        $this->get('/indexnow-key.txt')->assertOk()->assertSeeText('abc123-test-key');
    }

    public function test_content_change_pings_indexnow_with_affected_pages(): void
    {
        config(['services.indexnow.key' => 'abc123-test-key']);
        Http::fake();
        $this->withoutDefer();

        Gallery::create(['title' => 'Foto', 'image' => 'a.jpg']);

        Http::assertSent(function (Request $r) {
            return $r->url() === IndexNow::ENDPOINT
                && $r['host'] === 'dotsawangan.com'
                && $r['key'] === 'abc123-test-key'
                && $r['keyLocation'] === 'https://dotsawangan.com/indexnow-key.txt'
                && $r['urlList'] === ['https://dotsawangan.com/', 'https://dotsawangan.com/gallery'];
        });
    }

    public function test_bing_verification_meta_only_when_configured(): void
    {
        config(['services.bing.site_verification' => null]);
        $this->get('/about')->assertDontSee('msvalidate.01', false);

        config(['services.bing.site_verification' => 'ABC123']);
        $this->get('/about')->assertSee('<meta name="msvalidate.01" content="ABC123">', false);
    }
}
