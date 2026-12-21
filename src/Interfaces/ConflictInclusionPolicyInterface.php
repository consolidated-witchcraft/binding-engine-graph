<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Graph\Interfaces;

use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetConflict;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetResolution;

interface ConflictInclusionPolicyInterface
{
    /**
     * Every conflict that mentions an occurrence must permit that occurrence.
     *
     * @param array{claimId: string, value: string} $candidate
     */
    public function includes(DatasetConflict $conflict, ?DatasetResolution $resolution, array $candidate): bool;
}
