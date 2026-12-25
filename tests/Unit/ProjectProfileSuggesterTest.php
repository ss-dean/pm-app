<?php

namespace Tests\Unit;

use App\Enums\Criticality;
use App\Enums\Profile;
use App\Services\ProjectProfileSuggester;
use PHPUnit\Framework\TestCase;

class ProjectProfileSuggesterTest extends TestCase
{
    private ProjectProfileSuggester $suggester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->suggester = new ProjectProfileSuggester;
    }

    public function test_formal_external_only(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 2,
            durationWeeks: 4,
            externalCustomer: true,
            hasSignedContract: false,
            criticality: Criticality::Low,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('External customer = yes', $result['reason']);
    }

    public function test_formal_contract_only(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 2,
            durationWeeks: 4,
            externalCustomer: false,
            hasSignedContract: true,
            criticality: Criticality::Low,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('Contract = yes', $result['reason']);
    }

    public function test_formal_high_criticality_only(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 2,
            durationWeeks: 4,
            externalCustomer: false,
            hasSignedContract: false,
            criticality: Criticality::High,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('Criticality = high', $result['reason']);
    }

    public function test_formal_external_and_contract(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 3,
            durationWeeks: 6,
            externalCustomer: true,
            hasSignedContract: true,
            criticality: Criticality::Medium,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('External customer = yes · Contract = yes', $result['reason']);
    }

    public function test_formal_external_and_high_criticality(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 3,
            durationWeeks: 6,
            externalCustomer: true,
            hasSignedContract: false,
            criticality: Criticality::High,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('External customer = yes · Criticality = high', $result['reason']);
    }

    public function test_formal_contract_and_high_criticality(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 3,
            durationWeeks: 6,
            externalCustomer: false,
            hasSignedContract: true,
            criticality: Criticality::High,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('Contract = yes · Criticality = high', $result['reason']);
    }

    public function test_formal_all_three_triggers(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 10,
            durationWeeks: 14,
            externalCustomer: true,
            hasSignedContract: true,
            criticality: Criticality::High,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('External customer = yes · Contract = yes · Criticality = high', $result['reason']);
    }

    public function test_non_formal_small_short_is_lite(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 3,
            durationWeeks: 6,
            externalCustomer: false,
            hasSignedContract: false,
            criticality: Criticality::Low,
        );

        $this->assertSame(Profile::Lite, $result['profile']);
        $this->assertSame('Team 3 ≤ 3 and duration 6 ≤ 6 weeks', $result['reason']);
    }

    public function test_standard_when_team_exceeds_three(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 4,
            durationWeeks: 6,
            externalCustomer: false,
            hasSignedContract: false,
            criticality: Criticality::Medium,
        );

        $this->assertSame(Profile::Standard, $result['profile']);
        $this->assertSame('Team 4 > 3', $result['reason']);
    }

    public function test_standard_when_duration_exceeds_six(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 3,
            durationWeeks: 7,
            externalCustomer: false,
            hasSignedContract: false,
            criticality: Criticality::Low,
        );

        $this->assertSame(Profile::Standard, $result['profile']);
        $this->assertSame('Duration 7 > 6 weeks', $result['reason']);
    }

    public function test_standard_when_team_and_duration_exceed_thresholds(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 5,
            durationWeeks: 10,
            externalCustomer: false,
            hasSignedContract: false,
            criticality: Criticality::Low,
        );

        $this->assertSame(Profile::Standard, $result['profile']);
        $this->assertSame('Team 5 > 3 and Duration 10 > 6 weeks', $result['reason']);
    }

    public function test_formal_takes_precedence_over_lite_dimensions(): void
    {
        $result = $this->suggester->suggest(
            teamSize: 2,
            durationWeeks: 3,
            externalCustomer: true,
            hasSignedContract: false,
            criticality: Criticality::Low,
        );

        $this->assertSame(Profile::Formal, $result['profile']);
        $this->assertSame('External customer = yes', $result['reason']);
    }

    public function test_lite_and_standard_profiles_and_badges_are_distinct(): void
    {
        $this->assertNotSame(Profile::Lite, Profile::Standard);
        $this->assertTrue(Profile::Lite->hidesSprints());
        $this->assertFalse(Profile::Standard->hidesSprints());
        $this->assertFalse(Profile::Formal->hidesSprints());
        $this->assertNotSame(Profile::Lite->badgeClasses(), Profile::Standard->badgeClasses());
    }
}
