<?php

namespace App\Services;

use App\Enums\Criticality;
use App\Enums\Profile;

class ProjectProfileSuggester
{
    /**
     * Suggest a delivery profile and explanation based on project attributes.
     *
     * Evaluation order (first match wins):
     * 1. Formal if external customer, signed contract, or high criticality.
     * 2. Lite if team size <= 3 and duration <= 6 weeks.
     * 3. Standard otherwise.
     *
     * @return array{profile: Profile, reason: string}
     */
    public function suggest(
        int $teamSize,
        int $durationWeeks,
        bool $externalCustomer,
        bool $hasSignedContract,
        Criticality $criticality,
    ): array {
        $formalTriggers = [];

        if ($externalCustomer) {
            $formalTriggers[] = 'External customer = yes';
        }

        if ($hasSignedContract) {
            $formalTriggers[] = 'Contract = yes';
        }

        if ($criticality === Criticality::High) {
            $formalTriggers[] = 'Criticality = high';
        }

        if ($formalTriggers !== []) {
            return [
                'profile' => Profile::Formal,
                'reason' => implode(' · ', $formalTriggers),
            ];
        }

        if ($teamSize <= 3 && $durationWeeks <= 6) {
            return [
                'profile' => Profile::Lite,
                'reason' => "Team {$teamSize} ≤ 3 and duration {$durationWeeks} ≤ 6 weeks",
            ];
        }

        $standardReasons = [];

        if ($teamSize > 3) {
            $standardReasons[] = "Team {$teamSize} > 3";
        }

        if ($durationWeeks > 6) {
            $standardReasons[] = "Duration {$durationWeeks} > 6 weeks";
        }

        return [
            'profile' => Profile::Standard,
            'reason' => implode(' and ', $standardReasons),
        ];
    }
}
