<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Graph;

use ConsolidatedWitchcraft\BindingEngine\Dataset\Claim;

final readonly class GraphNode
{
    /** @param list<Claim> $declarations */
    public function __construct(public string $identifier, public array $declarations)
    {
    }
}
