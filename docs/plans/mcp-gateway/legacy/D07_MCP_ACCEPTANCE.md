# D07 — Verify independent MCP MVP

## Objective
Prove the Dios Vivo MCP server is independently usable, authenticated and safe through a real remote MCP client, before any Gateway integration.

## Prerequisites
D06 accepted. Use the isolated D02 runtime, synthetic fixtures and the disposable database from [RUNTIME_SETUP.md](RUNTIME_SETUP.md). Read [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md), `docs/architecture/MCP.md`, `docs/architecture/TESTING_STRATEGY.md` and `docs/architecture/artifacts/testing/TEST.md`.

## Verification rules
- Verify the actual independent server at `/mcp/dios-vivo`; do not substitute a Gateway, a local STDIO process or an SDK-only fake for the remote HTTP acceptance.
- Use real Sanctum Bearer tokens created for synthetic active users. Never use production credentials or data.
- Assert the exact five-Tool catalogue and its schemas. A passing call is not sufficient if discovery exposes extra or missing Tools.
- Verify database effects, not only response text. Read Tools must not mutate; Write Tools must mutate exactly once.
- Run local tests with the PHP 8.3 Docker runtime and the isolated database. External services remain faked; no external network access.
- Record command, result and limitations concisely. If true concurrency or another required check cannot be executed, record a blocker; do not claim success from a simulated substitute.
- A failure reopens the owning D05/D06 task. D07 does not patch implementation silently.

## Task dependency sequence
| Task | Depends on | Status |
| --- | --- | --- |
| D07-01 | D06 accepted | Pending |
| D07-02 | D07-01 | Pending |
| D07-03 | D07-02 | Pending |
| D07-04 | D07-03 | Pending |
| D07-05 | D07-04 | Pending |

## Tasks

- [ ] D07-01 — Verify authenticated protocol and native discovery
  - Depends on: D06 accepted.
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/testing/TEST.md`, installed SDK `ServerContext`/`ListTools` behavior.
  - Scope:
    - Connect to `http://<test-host>/mcp/dios-vivo` with a valid Sanctum Bearer token, `Accept: application/json, text/event-stream`, and the protocol version supported by the installed SDK (`laravel/mcp` 1.4.0 currently negotiates `2026-07-28`; verify against `Laravel\Mcp\Enums\ProtocolVersion` rather than hard-coding an older value).
    - Execute `initialize` and assert `serverInfo.name = Dios Vivo`, `serverInfo.version = 1.0.0`, the purpose instructions, the negotiated protocol version is in the SDK-supported list, and capabilities are limited to Tools.
    - Execute `tools/list` and assert exactly: `list_categories`, `get_balance`, `list_movements`, `register_income`, `register_expense`.
    - Assert read Tools expose `readOnlyHint`, write Tools expose `idempotentHint`, and every Tool exposes the documented input and output schemas.
    - Assert `smoke_test` and every unapproved Tool are absent; no custom catalogue or duplicate discovery source is used.
    - Assert guest/unauthenticated requests are rejected before discovery.
  - Acceptance: authenticated remote initialization and discovery succeed; the exact catalogue and schemas are recorded; no extra Tool is exposed.
  - Verification: authenticated HTTP test and a manual/CLI Inspector-equivalent `initialize` + `tools/list` capture; save the observed JSON in the evidence.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D07-02 — Verify all read Tools
  - Depends on: D07-01.
  - Required reading: D06-01, D06-02 and D06-03 contracts; `tests/Feature/Finance/CategoryTest.php`; `tests/Feature/Reports/ReportFilterTest.php`.
  - Scope:
    - `list_categories`: roots/children, `include_disabled` true/false, soft-deleted exclusion, deterministic ordering, 500-item bound behavior.
    - `get_balance`: single business, decimal string formatting, currency, no selector accepted.
    - `list_movements`: omitted/default range, explicit inclusive range, 366-day limit, category `0`/root/leaf filters, type filter, pagination bounds and deterministic ordering, soft-deleted books excluded, empty range, decimal values.
    - For every read call, assert the `books`, `categories` and `businesses` row counts and relevant values are unchanged.
  - Acceptance: all read Tools execute successfully with correct schemas, bounds and data scope; no mutation occurs.
  - Verification: focused Pest tests plus authenticated HTTP calls through the real endpoint; compare DB snapshots before/after reads.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D07-03 — Verify all write Tools
  - Depends on: D07-02.
  - Required reading: D05-03, D06-04 and D06-05 contracts; `tests/Feature/Finance/BookStoreTest.php`.
  - Scope:
    - `register_income`: book fields (`type=ingreso`, `debe=0`, `haber=amount`, `saldo=amount`), authenticated `user_id`, category, description/date, balance increase, output schema.
    - `register_expense`: book fields (`type=egreso`, `debe=amount`, `haber=0`, `saldo=amount`), balance decrease, output schema, legacy negative-balance behavior.
    - Decimal safety: `0.01`, `100.10`, `999999.99`; reject zero, negative, more than two decimals, non-numeric and over-limit values.
    - Idempotency: same key + same payload twice returns the original result and creates one book/one balance change; same key + changed payload returns `idempotency_conflict` with no mutation; same key on the other write Tool is independent.
    - Concurrency: two simultaneous requests with the same key and payload produce one mutation and a consistent original/in-progress outcome; never two books.
    - Atomicity/rollback: inject a failure after movement creation but before completion; assert book, balance and idempotency row are all rolled back.
  - Acceptance: both write Tools execute through the remote endpoint with exact business effects, decimal correctness, idempotency, concurrency safety and rollback.
  - Verification: focused Pest tests with real MySQL transactions; a disposable local server for simultaneous HTTP requests; explicit failure injection. If the environment cannot run true concurrency, record a blocker and do not mark the task complete.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D07-04 — Verify security, isolation and safe failures
  - Depends on: D07-03.
  - Required reading: D05-01–D05-05 contracts; `docs/architecture/TESTING_STRATEGY.md`.
  - Scope:
    - Missing, malformed, expired and revoked tokens: rejected; no Tool side effect.
    - Disabled account with a valid token: rejected.
    - Forged `user_id`, `actor_id`, `business_id`, role and unknown arguments: rejected; writes never attributed to another user.
    - Unknown Tool, malformed JSON-RPC, invalid dates/amounts and missing category: stable safe errors.
    - Rate limit: request beyond the configured window receives a structured 429 with `Retry-After` and no mutation.
    - Business isolation: only the singleton business exists; no Tool accepts or honors a business selector; repeated attempts cannot reach another business. Document that the application is single-business and the ledger is shared by authenticated users by design.
    - Cross-user: a token cannot impersonate another user; write attribution is correct. Document that per-user ledger isolation does not exist.
    - Errors and logs: no tokens, authorization headers, SQL, paths, traces, descriptions or amounts.
  - Acceptance: all negative cases are rejected safely; no unintended data changes; isolation and shared-ledger limitations are explicit; logs are redacted.
  - Verification: `tests/Feature/Mcp/SecurityTest.php`, `tests/Feature/Mcp/IdempotencyTest.php`, log capture and authenticated remote requests.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D07-05 — Verify Inspector, full regression and client handoff
  - Depends on: D07-04.
  - Required reading: `docs/plans/update-laravel/RUNTIME_SETUP.md`, `docs/architecture/TESTING_STRATEGY.md`, `docs/plans/update-laravel/REGRESSION_MATRIX.md`.
  - Scope:
    - Run MCP Inspector against a disposable authenticated runtime: `initialize`, `tools/list`, and `tools/call` for all five Tools. Capture server metadata, exact catalogue, schemas and representative successful/error responses.
    - Run the complete D02 HTTP/Blade regression suite and all MCP tests with `./vendor/bin/pest` in the isolated PHP 8.3 Docker runtime.
    - Create `docs/plans/update-laravel/MCP_CLIENT_SETUP.md` with the endpoint, required headers, token acquisition boundary, protocol version, example client configuration and safe error guidance. Use placeholder environment variable names only; include no token, secret or production URL.
    - Confirm no Gateway dependency, no WhatsApp dependency and no production deployment were introduced.
  - Acceptance: Inspector evidence is recorded; the full regression suite passes; client setup documentation is complete and secret-free; the independent MCP server is accepted.
  - Verification: Inspector CLI output, full Pest output and a final review of the handoff document.
  - Evidence: pending.
  - Blockers: none recorded.

## Acceptance
An independent authenticated remote MCP client connects to `/mcp/dios-vivo`, initializes correctly, discovers exactly the five approved Tools with correct schemas, executes all read and write Tools, and observes correct isolation, idempotency, concurrency, atomicity, safe errors and rate limits. The full D02 HTTP/Blade regression passes. MCP Inspector evidence and a secret-free client setup document are recorded. No Gateway is required.

## Exclusions
Gateway integration (D08), WhatsApp, AI providers, production deployment, additional Tools, Resources, Prompts, Apps, Skills, streaming, STDIO, custom catalogues and multi-business architecture.
