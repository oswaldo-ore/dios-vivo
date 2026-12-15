# Dios Vivo schema and verification plan

> **Supersession note:** The staged DV01–DV03 schema notes below preserve the historical finance/MCP delivery plan. For the new Gateway project REST token and HMAC configuration, the [project integration master plan](../../gateway-project-integration/README.md) is authoritative. That plan does not add an HMAC configuration table or columns; it reuses the existing protected deployment configuration. Do not infer new schema work from this historical table.

Companion to [CONTRACT.md](../CONTRACT.md). This file describes Dios Vivo schema only. It does not authorize DDL, production changes or any Gateway migration.

## Staged schema changes

| Delivery | Dios Vivo change | Timing |
| --- | --- | --- |
| DV01 WhatsApp administration | Minimal `gateway_integrations` record: singleton ID, project key, selected provider, confirmed Gateway project/account IDs, durable assistant creation key, encrypted Gateway admin Bearer, timestamps. | Only the WhatsApp admin feature. No provider infrastructure, MCP PAT, replay or finance fields in this migration. |
| DV02 identity adapter | Reuse Sanctum `personal_access_tokens` for the dedicated non-human Gateway service principal. Add only the minimum integration principal/config fields not already represented. Add `mcp_actor_replays` keyed by integration + assertion `jti` for atomic replay rejection. | Before registering callable finance Tools. Separate migration and approval. |
| DV03 financial Tools | `mcp_idempotency_records` keyed by business/user/tool/key, canonical payload hash and stored result. Exact-money conversion only for the affected ledger columns if preflight proves necessary and owner approves. | With the write Tools, not WhatsApp or identity foundation. Separate migrations and approval. |

## Existing ledger constraints

- The audited `books.user_id` column is non-nullable and has a legacy default of `1`. Do not make it nullable and do not rely on its default for MCP. Every MCP write explicitly sets the verified actor's existing `users.id`.
- Do not change the user FK or delete behavior as part of this plan unless a separate compatibility audit demonstrates it is required.
- No fake user, fixed administrator, technical token owner, phone lookup, null attribution or Gemini-selected actor.
- Existing books/business/category tables remain the source of truth. No second ledger, per-user business or new finance tenancy.
- Existing `Business::getBusiness()` may create a business when absent; read Tools must use a side-effect-free repository query and report an explicit uninitialized state.

## Migration controls

- Each migration is independently scoped, reviewed and approved before execution. Do not bundle WhatsApp config, actor replay and financial idempotency/money changes.
- Verify isolated MySQL engine/version, privileges, actual existing DDL, constraints, indexes and data before applying.
- For every migration, run apply, rollback and reapply in a disposable isolated database; verify existing rows/schema are preserved.
- Money preflight must inspect precision, scale, SQL mode, max/min values and ledger/balance reconciliation. Stop if conversion changes authoritative amounts; never silently round.
- Coordinate only directly affected legacy writers under the same business-row lock and consistent lock order. Preserve public HTTP inputs, outputs and batch behavior.
- MySQL DDL rollback is not transactional. Before a production migration require snapshot, maintenance/disable plan and tested restore plus ledger reconciliation. Production migration/deployment needs separate explicit approval.

## Required tests

### DV01
- Empty singleton state, singleton constraint, migration apply/rollback/reapply.
- Encrypted admin Bearer never serialized or logged.
- Manager authorization, CSRF, recent password confirmation, QR no-store and all six panel functions with fake Gateway REST.
- Timeout and duplicate-start reconciliation without blind mutation replay.

### DV02
- Technical PAT principal/abilities and expiry/revocation.
- Valid/invalid HMAC using the configured v1 key, issuer/audience/project/connection/tool/scope/arguments hash and time bounds; no separate key-version subsystem.
- Canonical subject parsing and existing enabled-user resolution; reject deleted/disabled/missing users.
- Atomic duplicate `jti` rejection, database failure closed, and concurrent requests for different users without actor leakage.
- Tests must use synthetic signed assertions and never call live Gateway.

### DV03
- All five Tools' schemas, validation, output and error contracts.
- Read Tools are side-effect-free and bounded.
- Write Tools set the resolved `books.user_id`, update the existing balance atomically and preserve the ledger's semantics.
- Same idempotency key + same canonical payload returns stored result; changed payload conflicts.
- True parallel isolated MySQL tests for same-key and distinct-key writes, legacy-versus-MCP writes and injected failure/rollback.
- Existing Finance/Reports HTTP regression remains green.

### DV04–DV05
- Actual SDK initialize/tools/list/tools/call wire behavior, protocol negotiation, `_meta` preservation and exact five-tool catalog.
- Shared fixtures matching the external Gateway client contract.
- Full Pest regression and security review; user performs live E2E.

## External Gateway boundary

Gateway is assumed to own and correctly implement Evolution, webhooks, WhatsApp sender verification, user link/code challenge, fixed 24-hour session, Gemini conversation and actor assertion issuance. Dios Vivo only calls its REST admin endpoints and validates the signed MCP actor assertion. Any Gateway implementation changes or migrations belong to its separate repository/plan and are not authorized here.
