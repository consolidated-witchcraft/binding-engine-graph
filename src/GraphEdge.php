<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Graph;

use ConsolidatedWitchcraft\BindingEngine\Dataset\Claim;

final readonly class GraphEdge
{
    /** @param non-empty-list<Claim> $evidence */
    public function __construct(
        public string $subject,
        public string $predicate,
        public string $object,
        public array $evidence,
    ) {
    }
}
