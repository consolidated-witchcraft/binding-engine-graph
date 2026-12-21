<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Graph;

use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\ConflictResolutionDecisionEnum;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetConflict;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetResolution;
use ConsolidatedWitchcraft\BindingEngine\Graph\Enums\UnresolvedConflictModeEnum;
use ConsolidatedWitchcraft\BindingEngine\Graph\Interfaces\ConflictInclusionPolicyInterface;

final readonly class RecordedResolutionPolicy implements ConflictInclusionPolicyInterface
{
    public function __construct(private UnresolvedConflictModeEnum $unresolved)
    {
    }

    /**
     * @param array{claimId: string, value: string} $candidate
     */
    public function includes(DatasetConflict $conflict, ?DatasetResolution $resolution, array $candidate): bool
    {
        if ($resolution?->decision === ConflictResolutionDecisionEnum::AcceptedCandidate) {
            return $candidate['value'] === $resolution->selectedCandidateValue;
        }

        return $this->unresolved === UnresolvedConflictModeEnum::Include;
    }
}
