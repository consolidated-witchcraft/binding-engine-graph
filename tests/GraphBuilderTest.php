<?php

declare(strict_types=1);

use ConsolidatedWitchcraft\BindingEngine\Assertions\Assertion;
use ConsolidatedWitchcraft\BindingEngine\Assertions\SourceContext;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictDetector;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolution;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolutionSet;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\ConflictResolutionDecisionEnum as Decision;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\RelationshipCardinalityDirectionEnum as Direction;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Rules\RelationshipCardinalityConflictRule;
use ConsolidatedWitchcraft\BindingEngine\Dataset\Claim;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetBuilder;
use ConsolidatedWitchcraft\BindingEngine\Graph\Enums\UnresolvedConflictModeEnum as Unresolved;
use ConsolidatedWitchcraft\BindingEngine\Graph\GraphBuilder;
use ConsolidatedWitchcraft\BindingEngine\Graph\RecordedResolutionPolicy;
use ConsolidatedWitchcraft\BindingEngine\Parser\Ast\SourceSpan;
use ConsolidatedWitchcraft\BindingEngine\Projection\EntityProjection;
use ConsolidatedWitchcraft\BindingEngine\Projection\ProjectionSet;
use ConsolidatedWitchcraft\BindingEngine\Projection\RelationshipProjection;
use ConsolidatedWitchcraft\BindingEngine\Vocabulary\Enums\BindingPayloadShapeEnum as Shape;

function birthplace(string $document, string $object, string $subject = 'jane', string $revision = 'r1'): RelationshipProjection
{
    $raw = "@relationship[type: born_in, subject: $subject, object: $object]";
    return new RelationshipProjection('born_in', $subject, $object, null, new Assertion(
        bindingType: 'relationship',
        payloadShape: Shape::AttributeList,
        shorthandValue: null,
        attributes: ['type' => ['born_in'], 'subject' => [$subject], 'object' => [$object]],
        label: null,
        raw: $raw,
        sourceSpan: new SourceSpan(0, strlen($raw)),
        sourceContext: new SourceContext('archive', $document, $revision, 'history', '1.0.0'),
    ));
}

function birthplaceDetector(Direction ...$directions): ConflictDetector
{
    return new ConflictDetector(array_map(
        static fn (Direction $direction): RelationshipCardinalityConflictRule => new RelationshipCardinalityConflictRule('born_in', $direction),
        $directions,
    ));
}

it('creates one edge with evidence from both sources', function () {
    $set = new ProjectionSet([birthplace('letter', 'steventon'), birthplace('register', 'steventon')]);
    $dataset = (new DatasetBuilder())->build($set);

    $graph = (new GraphBuilder())->build($dataset, new RecordedResolutionPolicy(Unresolved::Exclude));

    expect($graph->edges)->toHaveCount(1);
    $edge = $graph->edges[0];
    expect([$edge->subject, $edge->predicate, $edge->object])->toBe(['jane', 'born_in', 'steventon']);
    expect($edge->evidence)->toHaveCount(2);
    expect(array_map(static fn (Claim $claim): string => $claim->evidence()['originatingAssertion']['sourceContext']['documentId'], $edge->evidence))
        ->toEqualCanonicalizing(['letter', 'register']);
    expect(array_column($graph->nodes, 'identifier'))->toBe(['jane', 'steventon']);
    expect($graph->nodes[0]->declarations)->toBe([]);
});

it('keeps declarations on nodes and retains isolated nodes', function () {
    $raw = '@person[cassandra](Cassandra)';
    $declaration = new EntityProjection('person', 'cassandra', 'Cassandra', new Assertion(
        bindingType: 'person',
        payloadShape: Shape::Shorthand,
        shorthandValue: 'cassandra',
        attributes: [],
        label: 'Cassandra',
        raw: $raw,
        sourceSpan: new SourceSpan(0, strlen($raw)),
        sourceContext: new SourceContext('archive', 'letter', 'r1', 'history', '1.0.0'),
    ));
    $dataset = (new DatasetBuilder())->build(new ProjectionSet([$declaration, birthplace('letter', 'steventon')]));

    $graph = (new GraphBuilder())->build($dataset, new RecordedResolutionPolicy(Unresolved::Exclude));

    expect(array_column($graph->nodes, 'identifier'))->toBe(['cassandra', 'jane', 'steventon']);
    expect($graph->nodes[0]->declarations[0]->getProjection())->toBe($declaration);
});

it('uses an accepted value and preserves all supporting occurrences', function () {
    $set = new ProjectionSet([
        birthplace('letter', 'steventon'),
        birthplace('register', 'london'),
        birthplace('journal', 'steventon'),
    ]);
    $conflicts = birthplaceDetector(Direction::UniqueObjectPerSubject)->detect($set);
    $resolutions = new ConflictResolutionSet([new ConflictResolution($conflicts->first(), Decision::AcceptedCandidate, 'steventon')]);
    $dataset = (new DatasetBuilder())->build($set, $conflicts, $resolutions);

    $graph = (new GraphBuilder())->build($dataset, new RecordedResolutionPolicy(Unresolved::Include));

    expect(array_column($graph->edges, 'object'))->toBe(['steventon']);
    expect($graph->edges[0]->evidence)->toHaveCount(2);
    expect($dataset->claims)->toHaveCount(3);
});

it('applies the chosen unresolved policy to absent and non-final decisions', function (?Decision $decision) {
    $set = new ProjectionSet([birthplace('letter', 'steventon'), birthplace('register', 'london')]);
    $conflicts = birthplaceDetector(Direction::UniqueObjectPerSubject)->detect($set);
    $resolutions = $decision === null ? null : new ConflictResolutionSet([new ConflictResolution($conflicts->first(), $decision)]);
    $dataset = (new DatasetBuilder())->build($set, $conflicts, $resolutions);
    $builder = new GraphBuilder();

    expect($builder->build($dataset, new RecordedResolutionPolicy(Unresolved::Exclude))->edges)->toBe([]);
    expect(array_column($builder->build($dataset, new RecordedResolutionPolicy(Unresolved::Include))->edges, 'object'))
        ->toBe(['london', 'steventon']);
})->with([null, Decision::Deferred, Decision::ManualReviewRequired]);

it('requires an occurrence to pass every overlapping conflict', function () {
    $set = new ProjectionSet([
        birthplace('letter', 'steventon'),
        birthplace('register', 'london'),
        birthplace('journal', 'steventon', 'cassandra'),
    ]);
    $conflicts = birthplaceDetector(Direction::UniqueObjectPerSubject, Direction::UniqueSubjectPerObject)->detect($set);
    expect($conflicts->getConflicts())->toHaveCount(2);
    $resolutions = new ConflictResolutionSet(array_map(static function ($conflict): ConflictResolution {
        $values = array_map(static fn ($candidate): string => $candidate->getValue(), $conflict->getCandidates());
        $selected = in_array('steventon', $values, true) ? 'steventon' : 'cassandra';
        return new ConflictResolution($conflict, Decision::AcceptedCandidate, $selected);
    }, $conflicts->getConflicts()));
    $dataset = (new DatasetBuilder())->build($set, $conflicts, $resolutions);

    $graph = (new GraphBuilder())->build($dataset, new RecordedResolutionPolicy(Unresolved::Exclude));

    expect(array_column($graph->edges, 'subject'))->toBe(['cassandra']);
});

it('produces the same ordered graph when source projections are permuted', function () {
    $claims = [birthplace('letter', 'steventon'), birthplace('register', 'london'), birthplace('journal', 'steventon')];
    $detector = birthplaceDetector(Direction::UniqueObjectPerSubject);
    $builder = new GraphBuilder();
    $policy = new RecordedResolutionPolicy(Unresolved::Include);

    $build = static function (array $claims) use ($detector, $builder, $policy) {
        $set = new ProjectionSet($claims);
        return $builder->build((new DatasetBuilder())->build($set, $detector->detect($set)), $policy);
    };

    expect($build(array_reverse($claims)))->toEqual($build($claims));
});
