# Testing strategy
Use the locally installed PHP, Composer and Pest with the existing `.env.testing` configuration and a single reusable, dedicated MySQL test database. Run `php artisan test --compact` or `php vendor/bin/pest <path> --compact`. Keep the test database guard enabled.

Reuse existing services. Docker requires a specific technical need and explicit authorization. If local testing is blocked, record the blocker before proposing alternative infrastructure. Inventory Docker resources read-only and obtain approval before removing any of them.

## Isolation
Automated tests must never communicate with real external services. Mock or fake external contracts or transports (HTTP, MCP, Gateway, Evolution, AI, mail, storage and webhooks). Unexpected external requests must fail. Cover every transport, including SDKs that bypass Laravel HTTP. Use synthetic fixtures and an isolated production-equivalent database for persistence integration; never use production credentials or data.
## Test boundaries
Unit tests isolate dependencies; feature/integration tests exercise real application behavior, repositories and local protocol handlers as applicable. Do not mock the functionality under test. Fake queues for dispatch assertions; execute jobs in controlled integration tests. Use characterization tests before legacy changes and test-first development when useful.
For repository searches, test no filters, each registered filter on its own, combinations, unknown keys, explicit null and empty values, multi-value and composite filters, and grouped AND/OR predicates. Verify single and multiple sorts, fallback, stable page boundaries, pagination, bounded collections and chunked retrieval when applicable. Cover column selection, eager loading, joins, grouping and aggregates where used, DTO/Request validation, dependency direction, and container bindings.
For a channel-independent Finance use case, verify that each adapter maps its authenticated/trusted context into the same neutral actor and invokes the same Action/DTO contract; test transport authentication separately from Action business authorization. Exercise idempotency key behavior and historical-column translation at the infrastructure boundary, transaction rollback across write ports, and relevant locking with isolated synthetic data.
## External scenarios
Cover applicable success, validation/authentication failures, missing resources, rate limits, server errors, timeout/connection failure, malformed responses and duplicate delivery/idempotency. Assert outgoing contract and side effects.
## Verification economy
Run targeted tests during implementation and the full suite once at the end of the stage. Reuse successful evidence only while code, dependencies, configuration and fixtures remain relevant and unchanged. Record commands, results and limitations.
## Live verification
Real external service checks require separate explicit authorization and remain outside the default automated suite. Use isolated test accounts and no production side effects.
## Artifacts
See artifacts/testing/TEST.md, MOCK.md, FAKE.md and FIXTURE.md. Verify framework-specific APIs against installed version before use.
