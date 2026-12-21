# Exception handling

- Reject unsupported projections with a specific exception. Keep library errors suitable for a consuming application to handle.
- Propagate upstream failures unless translating them adds useful graph context. Preserve the original exception when translating it.
- Test observable failure behaviour through the public API.
