# Design patterns

- Action: one use case per class.
- Repository: encapsulate persistence.
- Adapter: isolate external and legacy boundaries.
- Dependency injection: constructor dependencies and Laravel container.
- Registry: explicit modular registration using the MCP SDK.
- Pipeline: reuse framework middleware for cross-cutting concerns.
- Strategy: only for actual interchangeable implementations.

Do not introduce CQRS, command buses or custom protocol dispatchers without demonstrated need.

- DTO factory: BaseDTO::from maps explicit named fields; never hydrate from untrusted raw input.
