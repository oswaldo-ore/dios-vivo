# Audit — Model usage in Gateway and Finance repositories

> Historical snapshot. Class names in the findings below reflect the audited revision (`Eloquent…Repository`). The current implementations are `BookRepository`, `BusinessRepository`, `CategoryRepository`, `GatewayFinancialActorRepository` and `GatewayIntegrationRepository`.

## Scope and findings

Static inspection of `app/Modules` found three repository-layer classes using `ConnectionInterface::table()`. The [repository standard](../../../architecture/artifacts/infrastructure/REPOSITORY.md) assigns Eloquent queries and writes to repositories. The [dependency rules](../../../architecture/DEPENDENCY_RULES.md) place persistence in infrastructure; none of these calls bypasses that layer.

| Finding | Current behavior | Recommended correction |
| --- | --- | --- |
| AUD-001 — Ledger models bypassed | `EloquentFinanceMovementWriteRepository.php:50–109` locks `categories`, inserts `books`, and updates `businesses` directly. `MySqlBusinessLedgerTransaction.php:16–35` locks `businesses` for both MCP and legacy writers. All three tables already have models. | Start routine queries and locks from `Category`, `Book`, and `Business` on the transaction's connection. Retain exact-decimal arithmetic and unsigned ID retrieval; avoid using `Book`'s legacy `double` casts for MCP amounts. |
| AUD-002 — MCP technical tables have no models | `EloquentFinanceMovementWriteRepository.php:19–47,117–134` reads and inserts receipts inside the ledger transaction. `MySqlGatewayActorReplayRepository.php:15–29` atomically claims an assertion and treats MySQL duplicate-key error `1062` as a rejected repeat. Both tables have composite primary keys; neither has an Eloquent model. | If adding models to anchor table queries, keep explicit key predicates and atomic inserts. Do not use instance `find()`, `save()` for updates, or `delete()` against composite keys without an explicit strategy. |

## Verification

Static inspection only. No code, schema, or data changed; no tests were run. A correction should rerun the finance write and concurrency suites, the shared ledger lock tests, and the Gateway actor replay tests.
