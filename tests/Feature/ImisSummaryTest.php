<?php

namespace Tests\Feature;

use App\Enums\IssuanceCategory;
use App\Models\Issuance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ImisSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_feed_is_off_without_a_key_and_refuses_a_wrong_one(): void
    {
        config(['services.imis.feed_key' => null]);
        $this->getJson('/api/imis/summary')->assertNotFound();

        config(['services.imis.feed_key' => 'secret']);
        $this->getJson('/api/imis/summary', ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_the_feed_reports_totals_in_the_imis_format(): void
    {
        Carbon::setTestNow('2026-10-08 09:00:00');
        config(['services.imis.feed_key' => 'secret']);

        Issuance::factory()->in(IssuanceCategory::Orders)->create(['issued_on' => '2026-03-01']);
        Issuance::factory()->in(IssuanceCategory::Orders)->create(['issued_on' => '2026-06-15']);
        Issuance::factory()->in(IssuanceCategory::Memorandum)->create(['issued_on' => '2026-09-01']);
        // Last year: must not count toward this year's figures, but does toward the all-time total.
        Issuance::factory()->in(IssuanceCategory::Training)->create(['issued_on' => '2025-05-01']);

        $response = $this->getJson('/api/imis/summary', ['Authorization' => 'Bearer secret'])
            ->assertOk()
            ->assertJsonPath('version', 1);

        $metrics = collect($response->json('metrics'))->keyBy('key');

        $this->assertSame(4, $metrics['issuances.total']['value']);

        $this->assertSame(3, $metrics['issuances.issued_year']['value']);
        $this->assertSame('2026', $metrics['issuances.issued_year']['period']);
        $this->assertSame(
            [
                'Competency-Based Recruitment and Promotion Issuances' => 0,
                'Policies on Alternative Work Arrangements (AWA)' => 0,
                'Policies on Attendance and Leave Administration' => 0,
                'Regional Office Memorandum' => 1,
                'Regional Office Orders' => 2,
                'Training Related Issuances' => 0,
                "Welfare Fund and Employees' Benefits Related Issuances" => 0,
            ],
            collect($metrics['issuances.issued_year']['breakdown'])->pluck('value', 'label')->all(),
        );
    }
}
