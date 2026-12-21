# AGENTS.md

## Purpose

Binding Engine Graph builds immutable, provenance-backed graph views from a BindingEngine Dataset and an explicit conflict inclusion policy.

```text
Parser + Vocabulary → Assertions → Projection → Conflicts → Dataset → Graph
```

Dataset is the record of claim occurrences, conflicts and editorial decisions. Graph materialises the claims included by the caller's policy. The consumer owns source selection, identifier mapping, editorial decisions and publication.

## Graph contract

- Use the identifiers and relationship predicates supplied by Dataset. A shared identifier denotes the same node within the input. Preserve source-local identifiers in upstream evidence when the consumer has supplied a mapping.
- Keep all included occurrences as evidence. Equal relationships share an edge, and a relationship endpoint may appear as a node without an included entity declaration.
- Require an explicit conflict inclusion policy. Apply every conflict affecting an occurrence. Any applicable exclusion removes that occurrence from the graph.
- Keep model objects immutable. Order nodes, edges and supporting claims deterministically. Equivalent inputs must produce equivalent output regardless of input order.
- Keep the package domain-neutral and storage-neutral. Identity matching, vocabulary alignment, conflict detection, inference, editorial workflows and persistence belong upstream or with the consumer.

## Development

- Target PHP 8.4+ with strict types and PSR-12.
- Keep the public API small and typed. Use the [coding standards](codingstandards/).
- Cover aggregation, provenance, conflict policy and order independence with Pest.
- Run `composer test`, `composer stan` and `composer php-cs:check` before committing.
