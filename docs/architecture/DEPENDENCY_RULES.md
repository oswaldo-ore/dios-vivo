# Dependency rules
- Domain depends on no outer layer or Laravel.
- Application depends on Domain and its own ports; never directly on Eloquent, DB or transport.
- Infrastructure implements Domain repository contracts and Application technical ports.
- Presentation invokes Application; no direct persistence or business orchestration.
- Composition roots/providers may bind outer implementations to inner contracts.
- Cross-module access uses public contracts/use cases; Shared cannot depend on modules.
- Domain invariants and application authorization apply to every transport. Map exceptions at boundaries. Use transaction ports and persistent idempotency for retryable writes.

- Constructor injection is mandatory for service dependencies; see [Dependency injection](DEPENDENCY_INJECTION.md). Pure helpers remain framework-independent. The shared [BaseDTO](artifacts/shared/BASE_DTO.md) is the integration point for Laravel input validation; concrete DTOs may declare Laravel validation rules.
- Shared/Infrastructure may depend on Laravel persistence APIs for reusable mechanics, but never on a module. Domain contracts remain framework-free; Application technical ports remain framework-free. Keep transport-specific compatibility and validation at the transport boundary.
- Application contracts and DTOs must not depend on MCP, HTTP, Gateway, queue, or other transport types. Presentation depends inward on public Actions and DTOs; an Application Action must never depend on a Controller, Tool, Request, Job, or SDK as a means of supporting another channel.
- Wrong: `final class RegisterIncomeAction { public function execute(Request|Tool $input): mixed { return route('income.store'); } }` makes Application depend on Presentation/routing. Keep request/tool interpretation and routing in Presentation; pass the channel-neutral DTO inward.
- Authenticate the incoming transport and derive a trusted user ID as a string in its adapter. The ID identifies the user; the Action applies business authorization. Never accept a user ID from user-controlled input as authenticated identity. A Job resolves its trusted durable execution context server-side.
- Finance uses neutral `FinanceOperation` values in core idempotency contracts. Only Infrastructure's `MySqlIdempotencyRepository` translates those values, including the historical individual write operations and current `RegisterMovements`, to `mcp_idempotency_records.tool`. Preserve existing key semantics and schema; do not expose the historical column in core contracts.
- A write use case owns the transaction and invokes all write ports within that transaction and connection. A composable per-movement Action may require its caller's open ledger transaction; it must never commit independently or update the batch balance. Business-repository balance and ledger-row locking belongs to its persistence implementation; category locking is separate. Keep write and search repositories separate, and receipt storage behind a separate port.
