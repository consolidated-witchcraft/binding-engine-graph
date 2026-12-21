# Class design

- Prefer focused types, composition and typed immutable value objects.
- Keep graph construction deterministic, with stable node, edge and claim ordering. Do not use display labels as identifiers.
- Use the Dataset claim model for provenance. Preserve included claim occurrences when grouping equal relationships.
- Keep policy separate from graph construction. Require it at the builder boundary and keep policy implementations free of mutation.
- Use constants for meaningful repeated values and named arguments where they clarify a call.
