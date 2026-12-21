<?php

declare(strict_types=1);

use ConsolidatedWitchcraft\BindingEngine\Assertions\Assertion;
use ConsolidatedWitchcraft\BindingEngine\Assertions\SourceContext;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictDetector;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolution;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolutionSet;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\ConflictResolutionDecisionEnum;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\RelationshipCardinalityDirectionEnum;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Rules\RelationshipCardinalityConflictRule;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetBuilder;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetArraySerializer;
use ConsolidatedWitchcraft\BindingEngine\Dataset\Claim;
use ConsolidatedWitchcraft\BindingEngine\Graph\Enums\UnresolvedConflictModeEnum;
use ConsolidatedWitchcraft\BindingEngine\Graph\GraphBuilder;
use ConsolidatedWitchcraft\BindingEngine\Graph\GraphEdge;
use ConsolidatedWitchcraft\BindingEngine\Graph\RecordedResolutionPolicy;
use ConsolidatedWitchcraft\BindingEngine\Parser\Ast\SourceSpan;
use ConsolidatedWitchcraft\BindingEngine\Projection\ProjectionSet;
use ConsolidatedWitchcraft\BindingEngine\Projection\RelationshipProjection;
use ConsolidatedWitchcraft\BindingEngine\Vocabulary\Enums\BindingPayloadShapeEnum;

require dirname(__DIR__) . '/vendor/autoload.php';

$claims = [];
foreach (['letter' => 'steventon', 'journal' => 'steventon', 'register' => 'london'] as $document => $place) {
    $raw = "@relationship[type: born_in, subject: jane, object: $place](birthplace)";
    $assertion = new Assertion(
        bindingType: 'relationship',
        payloadShape: BindingPayloadShapeEnum::AttributeList,
        shorthandValue: null,
        attributes: ['type' => ['born_in'], 'subject' => ['jane'], 'object' => [$place]],
        label: 'birthplace',
        raw: $raw,
        sourceSpan: new SourceSpan(0, strlen($raw)),
        sourceContext: new SourceContext('archive', $document, 'r1', 'history', '1.0.0'),
    );
    $claims[] = new RelationshipProjection('born_in', 'jane', $place, 'birthplace', $assertion);
}
$projections = new ProjectionSet($claims);
$rule = new RelationshipCardinalityConflictRule('born_in', RelationshipCardinalityDirectionEnum::UniqueObjectPerSubject);
$conflicts = (new ConflictDetector([$rule]))->detect($projections);
$resolutions = new ConflictResolutionSet([
    new ConflictResolution($conflicts->first(), ConflictResolutionDecisionEnum::AcceptedCandidate, 'steventon', note: 'Editorial decision'),
]);
$dataset = (new DatasetBuilder())->build($projections, $conflicts, $resolutions);
$graph = (new GraphBuilder())->build($dataset, new RecordedResolutionPolicy(UnresolvedConflictModeEnum::Exclude));

echo json_encode([
    'dataset' => (new DatasetArraySerializer())->serialize($dataset),
    'graph' => [
        'nodes' => array_column($graph->nodes, 'identifier'),
        'edges' => array_map(static fn (GraphEdge $edge): array => [
            'subject' => $edge->subject,
            'predicate' => $edge->predicate,
            'object' => $edge->object,
            'claimIds' => array_map(static fn (Claim $claim): string => $claim->getId(), $edge->evidence),
        ], $graph->edges),
    ],
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
