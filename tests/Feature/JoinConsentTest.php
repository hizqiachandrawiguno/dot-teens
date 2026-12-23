<?php

namespace Tests\Feature;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JoinConsentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name'         => 'Teman Baru',
            'phone_number' => '81234567890',
            'birth_date'   => '2010-05-01',
            'address'      => 'Sawangan',
        ], $extra);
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
