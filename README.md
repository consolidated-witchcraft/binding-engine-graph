# Binding Engine Graph

Build a graph from a BindingEngine Dataset and an explicit conflict inclusion
policy. Equal relationships become one edge, with every included claim
occurrence available as evidence. The Dataset remains the record of all claims,
including disagreements and decisions.

## Development

Requires PHP 8.4 or later and Composer. Run from the repository root.

```sh
composer install
composer test
composer stan
composer php-cs:check
```

Graph depends on Dataset 0.1, Conflicts 0.2 and Projection 0.1+. For a consuming
project, Composer VCS repository definitions belong in the root project. Register
the BindingEngine repositories before requiring this library. This repository
has its first version under review, so there is no tagged Graph release yet.

## Build a graph

```php
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetBuilder;
use ConsolidatedWitchcraft\BindingEngine\Graph\Enums\UnresolvedConflictModeEnum;
use ConsolidatedWitchcraft\BindingEngine\Graph\GraphBuilder;
use ConsolidatedWitchcraft\BindingEngine\Graph\RecordedResolutionPolicy;

// Supply projections from the active sources, with shared IDs for shared entities.
$dataset = (new DatasetBuilder())->build($projections, $conflicts, $resolutions);
$graph = (new GraphBuilder())->build(
    dataset: $dataset,
    policy: new RecordedResolutionPolicy(UnresolvedConflictModeEnum::Exclude),
);

foreach ($graph->edges as $edge) {
    foreach ($edge->evidence as $claim) {
        $source = $claim->evidence()['originatingAssertion']['sourceContext'];
        // $source contains the source, document, revision and vocabulary context.
    }
}
```

### Identity, evidence and decisions

- Nodes share an identifier across the supplied Dataset. Node declarations
  preserve occurrence-level labels, types and evidence. Relationship endpoints
  are included even when they have no declaration.
- Edges are grouped by predicate, subject and object. Their evidence contains
  the included Dataset claim objects and original source snapshots.
- `RecordedResolutionPolicy` includes the candidate occurrences matching a
  recorded accepted value. Choose `Exclude` to omit unresolved candidates or
  `Include` to surface them in an exploratory graph. Missing decisions,
  deferred decisions and manual review all count as unresolved.
- When an occurrence belongs to several conflicts, it must pass the policy for
  each conflict. An exclusion from one conflict takes precedence for that
  occurrence. All source occurrences remain in the Dataset.
- The application chooses active source revisions, maps source-local IDs and
  records editorial decisions. Apply conflict detection to the combined
  projections so conflicts spanning multiple sources reach the Dataset.

## Runnable example

```sh
php examples/birthplace.php
```

A letter and journal assert Steventon as Jane Austen’s birthplace. A register
asserts London. One combined Dataset retains all three claims and the editorial
decision. The graph contains the Steventon edge with links to both supporting
occurrences.

## Licence

AGPL-3.0-or-later.
