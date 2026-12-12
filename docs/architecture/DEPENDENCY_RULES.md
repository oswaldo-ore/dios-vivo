# Dependency rules
- Domain depends on no outer layer or Laravel.
- Application depends on Domain and its own ports; never directly on Eloquent, DB or transport.
- Infrastructure implements Domain repository contracts and Application technical ports.
- Presentation invokes Application; no direct persistence or business orchestration.
- Composition roots/providers may bind outer implementations to inner contracts.
- Cross-module access uses public contracts/use cases; Shared cannot depend on modules.
- Domain invariants and application authorization apply to every transport. Map exceptions at boundaries. Use transaction ports and persistent idempotency for retryable writes.

- Constructor injection is mandatory for service dependencies; see [Dependency injection](DEPENDENCY_INJECTION.md). Shared DTOs and pure helpers are framework-independent.
