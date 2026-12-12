# Independent MCP server implementation

## Scope and dependencies
D04–D07 follow verified D03 acceptance and explicit execution authorization. Use the official laravel/mcp package; verify installed-version APIs and official documentation before coding (https://laravel.com/docs/mcp). Reuse D02 runtime, synthetic database and regression suite. No custom MCP protocol, AI provider, WhatsApp integration, Gateway changes, broad DDD migration or production deployment. D08 requires separate approval.

## D04 — Infrastructure
Install compatible SDK through Composer without bypasses. Use standard Streamable HTTP for remote clients; choose and document route and supported protocol versions using actual SDK APIs. Use one central DiosVivoServer with explicit tool registration grouped by context and automatic client discovery. Keep initial smoke server isolated until security passes. Verify initialize, tools/list and tools/call with harmless tool; remove or restrict smoke tool before acceptance. Structured errors and correlation without credentials or sensitive payloads.

## D05 — Security
Choose SDK-supported authentication after auditing existing auth; bind authenticated principal and permitted business identity server-side, never trust caller-supplied user_id. Enforce existing authorization at execution, deny unknown or unauthorized access, rate-limit and redact logs. No duplicated Gateway business ACL or per-tool manual approval. For writes require persistent idempotency scoped by principal/business, tool and key, canonical payload comparison, atomic financial mutation and result persistence, concurrency-safe uniqueness, replay of same result and conflict for changed payload. Test missing/invalid credentials, forged identity, forbidden access, invalid inputs, concurrent duplicates, rollback and redaction. No external exposure before security acceptance.

## D06 — Candidate catalog (approval required)
Use D01 actual models/routes and baseline evidence; do not invent domain capabilities.
| Task | Candidate capability | Scope |
|---|---|---|
| D06-01 | list_accounts | Read; only if existing account concept is verified |
| D06-02 | list_currencies | Read existing currency data; no FX service |
| D06-03 | list_categories | Read existing categories and state |
| D06-04 | get_balance | Read existing business balance |
| D06-05 | list_movements | Read existing date/category filters with bounded results |
| D06-06 | register_income | Existing income semantics and atomic balance update |
| D06-07 | register_expense | Existing expense semantics and atomic balance update |
| D06-08 | update_movement | Only if supported and explicitly approved |
| D06-09 | delete_movement | Only if explicitly approved; preserve reversal semantics |

Names are proposals, not final API contracts. Before coding each tool record exact input/output schema, required fields, money representation, currency/date semantics, authorization, side effects, errors, idempotency and regression mapping. No transfer, closure, destructive bulk operation or new financial capability without scope approval. Record unsupported capabilities as proposed exclusions, not completed implementations.

## Approved directory decision

```text
app/Mcp/Presentation/
  Servers/DiosVivoServer.php
  Middleware/
  Tools/{Context}/
app/Modules/{Module}/
  Domain/
  Application/{Context}/{Actions,DTOs}/
  Infrastructure/
  Presentation/Http/
```
One Tool file per capability; use SDK schema and response APIs, no redundant HTTP Request/Resource per tool. Central MCP presentation depends only on public Application use cases/DTOs and technical ports; no direct financial Models, repositories or business rules. Existing HTTP consumers remain in their modules. Create only used directories. This decision supersedes distributed MCP paths in V1; architecture artifacts are updated together.

## Implementation rules
SDK -> authenticated context -> validation -> Tool -> DTO -> Action -> Repository -> structured result. Follow existing architecture artifacts, constructor DI and naming conventions. Tool contains no financial logic or direct DB access. Extract only the business behavior required for approved tools into shared Actions/repository contracts, preserving existing HTTP/Blade behavior. Avoid duplicate financial implementations. Writes must preserve transaction consistency and existing balance semantics; separately approve any unrelated legacy defect fix. Use exact decimal representation consistent with existing schema; do not introduce floating-point arithmetic. Test each tool through SDK and existing HTTP regression where affected.

## D07 — Independent acceptance
Verify authenticated protocol initialization, automatic discovery, schemas, valid reads/writes, validation failures, permission denial, isolation, retries and idempotency with local SDK tests and a real local MCP client/Inspector. Automated tests must not contact external services; use local protocol endpoint and synthetic data. Run full D02 regression and clean install. Document endpoint, transport, authentication setup without secrets, approved catalog, schemas, error semantics, idempotency and sample client calls in a client handoff. No Gateway dependency. Record versions and evidence in existing task checklist/history; do not duplicate audits or valid checks. D08 remains separate.

## Execution bounds
All D04–D07 tasks are serial by default because SDK registration, security, shared financial state and test DB overlap. Use medium worker for implementation and security; low worker for bounded documentation or smoke verification. Reuse D01 flow evidence; inspect only affected HTTP callers and public use cases. Rollback via approved stage recovery point and reversible isolated schema changes; never reset production data. Evidence stays in existing task checklist/history. No new task IDs or completion claims.
