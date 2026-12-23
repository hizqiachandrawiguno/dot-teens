<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_faq_and_structured_data_come_from_faq_file(): void
    {
        $faqs = require resource_path('data/faq.php');
        $html = $this->get('/')->assertOk()->getContent();

        foreach ($faqs as $faq) {
            $this->assertStringContainsString(e($faq['q']), $html);
            $this->assertStringContainsString(e($faq['a']), $html);
        }

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $graph = json_decode($m[1], true)['@graph'];
        $faqPage = collect($graph)->firstWhere('@type', 'FAQPage');

        $this->assertSame(
            array_column($faqs, 'q'),
            array_column($faqPage['mainEntity'], 'name')
        );
    }
}
