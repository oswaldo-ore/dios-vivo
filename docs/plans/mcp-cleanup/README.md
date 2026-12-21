# MCP cleanup

Status: ready for execution approval. Planning only; runtime changes require explicit authorization.

## Scope and authority
Resolve AUD-001 through AUD-008 from the [audit](../../audits/2026-12-20-mcp-integration/AUDIT.md), using the [exact file inventory](../../audits/2026-12-20-mcp-integration/CLEANUP_INVENTORY.md) as the authoritative disposition register. Reuse the audit; verify only changed paths, direct consumers and uncertain contracts. No second repository-wide audit. Preserve all six Tools, Finance semantics, dual PAT authentication, active receipts and legacy WhatsApp Business. No Gateway repository changes. The delegated-authentication plan owns credential contracts; if the new AI Gateway contract differs, block the affected task rather than invent compatibility or expose financial tools publicly.

## Execution
Use execute-plan, one orchestrator and at most two independent workers. Run tasks serially because middleware, tests and documentation overlap. One commit per PR update. Read AGENTS.md, the inventory, the relevant audit findings and applicable artifact specifications. Use isolated databases and mocked external services per [testing policy](../../architecture/TESTING_STRATEGY.md). Record actual commands/results in HISTORY.md; never mark blocked tasks complete.

### MCP01 — Remove obsolete identity artifacts
- [ ] MCP01-01 (AUD-002, AUD-004; medium; worker-medium; no dependencies). Move app/Modules/Gateway/Application/McpIdentity/Services/StrictGatewayJson.php to app/Mcp/Presentation/Support/StrictMcpJson.php; replace app/Modules/Gateway/Application/McpIdentity/Exceptions/InvalidGatewayActorAssertion.php with app/Mcp/Presentation/Support/InvalidMcpJson.php. Confirm destination follows artifact rules before moving. Update namespaces, middleware imports/catches and directly affected tests. Delete both old paths after reverse-reference verification; remove empty directories if applicable. In app/Mcp/Presentation/Middleware/CorrelateMcpErrors.php and RequireGatewayMcpPrincipal.php remove the unused actor failure attribute/event/logger and cleanup only. Preserve strict parsing, redaction and correlation. Acceptance: zero active references to old classes/event; duplicate-key, malformed JSON, size/depth and protocol regression pass.

### MCP02 — Correct architecture
- [ ] MCP02-01 (AUD-001; medium; worker-medium; depends MCP01-01). Modify RequireGatewayMcpPrincipal.php; introduce only the narrow Application technical-principal resolver/DTO and required contract/Infrastructure implementation and provider binding. Reuse existing technical token repository where compatible. Exact new paths must follow existing Gateway artifact conventions; record them before editing. Remove direct Infrastructure model/client imports from middleware; preserve technical/delegated PAT checks, project binding and request actor isolation. Acceptance: dual credential and protocol fixture tests pass; no outward dependency remains.
- [ ] MCP02-02 (AUD-003; low; worker-low; depends MCP02-01). Modify app/Mcp/Presentation/Tools/Finance/ListCategoriesTool.php and ListMovementsTool.php only, plus focused tests. Move current HTTP Request from constructor to handle method injection, matching existing Tools. Acceptance: both Tools resolve and propagate correct actor across requests; read filters/pagination unchanged.

### MCP03 — Documentation and schema verification
- [ ] MCP03-01 (AUD-007, AUD-008; low; worker-low; depends MCP02-02). Modify docs/architecture/MCP.md and the four historical MCP plan documents listed in inventory. Update active navigation in docs/plans/mcp-gateway/README.md and EXECUTION.md if they point to superseded HMAC instructions. Preserve historical evidence; document six tools and current dual PAT contract. Acceptance: no active instructions to recreate HMAC or replay verifier; catalog matches source.
- [ ] MCP03-02 (AUD-006; medium; worker-medium; depends MCP03-01). Add tests/Feature/Mcp/CategoryCreationReceiptsMigrationTest.php following existing McpIdempotencyMigrationTest pattern. Isolated MySQL only; verify apply/rollback/reapply and category receipt behavior. Acceptance: actual migration rehearsal and category regression pass; no existing migration edits.
- [ ] MCP03-03 (AUD-005; medium; worker-medium; depends MCP03-02; separate approval gate). Retire mcp_actor_replays through a new forward migration only after owner approves deployment-state inspection, backup/restore and DDL. Keep database/migrations/2026_12_13_000001_create_mcp_actor_replays_table.php immutable. Verify no active consumers or deployed versions require the table. Acceptance: isolated apply/rollback/reapply, FK and current authentication regressions pass. If approval or deployment evidence is missing, leave this task blocked; do not block non-destructive acceptance.

### MCP04 — Acceptance
- [ ] MCP04-01 (medium; orchestrator; depends MCP03-02; MCP03-03 required only for full schema-retirement acceptance). Run focused MCP authentication, protocol, catalog, read/write, concurrency, idempotency and architecture tests, plus affected legacy ledger regressions. Verify exact git diff against inventory and no protected WhatsApp Business changes. Record changed/moved/deleted files, actual commands and results, remaining blockers and audit disposition. Non-destructive cleanup may be accepted separately from blocked schema retirement. No live requests, merge or deployment.

## Rollback
Revert only the authorized cleanup commit if regressions fail. Never use destructive database rollback on a working database. Historical migrations and active receipts remain intact. Coordinate shared Gateway middleware/provider edits with WhatsApp and delegated-authentication work; do not run overlapping write sets concurrently.

## Progress
All tasks pending. Execution scope: not yet authorized. [History](HISTORY.md).
