<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Graph;

final readonly class SemanticGraph
{
    /**
     * @param list<GraphNode> $nodes
     * @param list<GraphEdge> $edges
     */
    public function __construct(public array $nodes, public array $edges)
    {
    }
}
