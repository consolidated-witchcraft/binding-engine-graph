<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Graph;

use ConsolidatedWitchcraft\BindingEngine\Dataset\SemanticDataset;
use ConsolidatedWitchcraft\BindingEngine\Graph\Interfaces\ConflictInclusionPolicyInterface;
use ConsolidatedWitchcraft\BindingEngine\Projection\EntityProjection;
use ConsolidatedWitchcraft\BindingEngine\Projection\RelationshipProjection;

final class GraphBuilder
{
    public function build(SemanticDataset $dataset, ConflictInclusionPolicyInterface $policy): SemanticGraph
    {
        $excluded = [];
        foreach ($dataset->conflicts as $conflict) {
            $resolution = $dataset->resolutions[$conflict->id] ?? null;
            foreach ($conflict->candidates as $candidate) {
                if (!$policy->includes($conflict, $resolution, $candidate)) {
                    $excluded[$candidate['claimId']] = true;
                }
            }
        }

        $nodes = [];
        $edges = [];
        foreach ($dataset->claims as $id => $claim) {
            if (isset($excluded[$id])) {
                continue;
            }
            $projection = $claim->getProjection();
            if ($projection instanceof EntityProjection) {
                $identifier = $projection->getIdentifier();
                $nodes['node:' . $identifier] ??= ['id' => $identifier, 'declarations' => []];
                $nodes['node:' . $identifier]['declarations'][] = $claim;
                continue;
            }
            if (!$projection instanceof RelationshipProjection) {
                throw new UnsupportedProjectionException('Unsupported graph projection: ' . $projection->getProjectionType());
            }

            $subject = $projection->getSubject();
            $object = $projection->getObject();
            $nodes['node:' . $subject] ??= ['id' => $subject, 'declarations' => []];
            $nodes['node:' . $object] ??= ['id' => $object, 'declarations' => []];
            $key = $claim->getKey();
            $edges[$key] ??= [
                'subject' => $subject,
                'predicate' => $projection->getRelationshipType(),
                'object' => $object,
                'evidence' => [],
            ];
            $edges[$key]['evidence'][] = $claim;
        }

        ksort($nodes, SORT_STRING);
        ksort($edges, SORT_STRING);
        return new SemanticGraph(
            nodes: array_values(array_map(
                static fn (array $node): GraphNode => new GraphNode($node['id'], $node['declarations']),
                $nodes,
            )),
            edges: array_values(array_map(
                static fn (array $edge): GraphEdge => new GraphEdge(
                    $edge['subject'],
                    $edge['predicate'],
                    $edge['object'],
                    $edge['evidence'],
                ),
                $edges,
            )),
        );
    }
}
