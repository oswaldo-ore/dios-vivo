# D05 — Secure Laravel MCP MVP

## Objective
Protect MCP requests and financial operations using Dios Vivo's existing identity and business rules, without inventing a second authentication or authorization system.

## Prerequisites
D04 accepted. Read [MCP_SERVER_PLAN.md](MCP_SERVER_PLAN.md), `docs/architecture/MCP.md`, `docs/architecture/DEPENDENCY_RULES.md` and the installed `laravel/mcp` and Sanctum source before coding.

## Verified application constraints
These facts were confirmed in the existing code and D01/D02 evidence. The plan must not contradict them.

- **Authentication:** web sessions use the existing login flow; Bearer tokens use Sanctum. `routes/ai.php` already applies `auth:sanctum`.
- **Active account:** the login flow rejects `is_enabled != 1`, but Sanctum token authentication does not currently repeat that check. MCP must preserve the active-account rule.
- **Business scope:** Dios Vivo is single-business. `Business::getBusiness()` reads or creates the first business row. Users, categories and books have no `business_id`; there is no cross-business data to select and no multi-tenant ownership model. Do not invent one.
- **Existing authorization:** the HTTP routes for these finance flows apply authentication only. Role checks exist in Blade presentation (`rol_id` 1/2) but not as server-side policy. D02 recorded that broader authorization gap. MCP will preserve the existing authentication rule and will not add a new ACL or role policy in this phase. If role-restricted writes are required, that is a separate approved scope change.
- **Shared data:** authenticated users intentionally share the single business ledger. "Cross-user" protection therefore means no caller-supplied impersonation and correct attribution of writes; it does not mean per-user ledger isolation, which does not exist.
- **Idempotency:** no persistent idempotency mechanism exists today. D05-03 introduces the minimum persistence change authorized by the MVP plan.

## Threat model and required outcomes
- Missing, invalid or expired Bearer token: rejected before Tool execution.
- Disabled account with a still-valid token: rejected.
- Caller-supplied `user_id`, `actor_id`, `business_id`, role or business overrides: rejected and never trusted.
- Unknown Tool, malformed arguments or invalid decimal/date values: safe validation error, no write.
- Replayed write with the same key and payload: exactly one mutation, original structured result returned.
- Same key with a different payload: conflict, no mutation.
- Concurrent duplicate writes: one mutation; the other request observes the original result or a retryable in-progress error, never a second mutation.
- Failure after a partial write: full rollback of movement, balance and idempotency state.
- Excessive requests: bounded rate limit with a structured retry response.
- Logs and errors: no tokens, credentials, full payloads, descriptions, amounts or stack traces.

## Task dependency sequence
| Task | Depends on | Status |
| --- | --- | --- |
| D05-01 | D04 accepted | Pending |
| D05-02 | D05-01 | Pending |
| D05-03 | D05-02 | Blocked: schema approval |
| D05-04 | D05-01 | Pending |
| D05-05 | D05-01, D05-02, D05-03, D05-04 | Pending |

D05-03 is intentionally before D05-05 because the negative suite must exercise real replay and concurrency behavior, not a stub.

## Tasks

- [ ] D05-01 — Reuse authentication and enforce the active-account rule
  - Depends on: D04 accepted.
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/MIDDLEWARE.md`, `config/sanctum.php`, `app/Http/Controllers/Auth/LoginController.php`.
  - Scope:
    - Keep `auth:sanctum` as the only authentication mechanism for `/mcp/dios-vivo`.
    - Add one MCP middleware, for example `App\Mcp\Presentation\Middleware\EnsureActiveMcpUser`, after authentication.
    - Accept only an authenticated user whose `is_enabled` is true. Return HTTP `403` with a safe JSON-RPC error (for example code `-32003`, message `Access denied.`, `data.reason = inactive_account`) when the account is disabled.
    - Do not add a login endpoint, OAuth flow, Passport, token-issuing endpoint or a second guard.
    - Preserve Sanctum's existing token expiry behavior; expired or invalid tokens remain rejected by the SDK/guard before this middleware.
  - Acceptance: guest, invalid and expired tokens are rejected; disabled-user tokens are rejected; an active token reaches `initialize`; no new authentication system exists.
  - Verification: `./vendor/bin/pest tests/Feature/Mcp/SecurityTest.php --filter=authentication` inside the isolated PHP 8.3 Docker runtime. Assert status, JSON-RPC shape where applicable, and that no Tool side effect occurred.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D05-02 — Resolve trusted actor and business context
  - Depends on: D05-01.
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/DEPENDENCY_RULES.md`, `docs/architecture/artifacts/presentation/TOOL.md`, `app/Models/Business.php`, `app/Models/User.php`.
  - Scope:
    - Derive the actor from the authenticated request only (`Laravel\Mcp\Request::user()` or the equivalent SDK API verified in 1.4.0). Never accept `user_id`, `actor_id`, `rol_id` or `role` from Tool arguments.
    - Resolve the business from the server-side singleton through a minimal Finance business repository. Never accept `business_id` from Tool arguments.
    - Create only the business-context slice needed here: `BusinessRepositoryInterface`, `BusinessProfile`, `BusinessMapper`, `EloquentBusinessRepository`, plus `FinanceServiceProvider` registered in `bootstrap/providers.php`. D06-01 extends this slice; do not create a second business repository or provider later.
    - Add one small shared Tool guard/helper (for example a trait under `app/Mcp/Presentation/Tools/Concerns/`) that rejects any of those forbidden keys with JSON-RPC invalid-params semantics before the Action runs.
    - With the current schema, the authorized business context is the single `Business::getBusiness()` row. Document in each Tool contract that no cross-business selector exists.
    - Do not add a policy, Gate, role check or per-Tool approval mechanism. Preserve the existing authenticated-user rule recorded above.
  - Acceptance: forged identity and business keys are rejected; writes record the token owner; two authenticated users receive the same shared business scope by design; no caller can select another business or user.
  - Verification: security tests with two users and two active tokens; assert rejected override keys, correct `books.user_id`, no change on rejection, and successful authenticated reads.
  - Evidence: pending.
  - Blockers: none recorded. If the product owner requires role-restricted MCP writes, record that as an approval blocker instead of adding a policy silently.

- [ ] D05-03 — Implement persistent write idempotency and atomic transactions
  - Depends on: D05-02.
  - Required reading: `docs/architecture/DEPENDENCY_RULES.md`, `docs/architecture/artifacts/application/ACTION.md`, `docs/architecture/artifacts/domain/REPOSITORY_CONTRACT.md`, `docs/architecture/artifacts/infrastructure/REPOSITORY.md`.
  - Scope:
    - Create one migration, for example `database/migrations/2026_12_12_000002_create_mcp_idempotency_records_table.php`, for `mcp_idempotency_records` with:
      - `id` primary key;
      - `user_id` foreign key to `users`;
      - `business_id` foreign key to `businesses`;
      - `tool_name` string(64);
      - `idempotency_key` string(128);
      - `payload_hash` char(64);
      - `status` string(16) with `pending` and `completed`;
      - `response_payload` longText nullable (canonical JSON result);
      - timestamps;
      - a unique index on `(business_id, user_id, tool_name, idempotency_key)`;
      - an index on `(status, created_at)` for cleanup/diagnostics.
    - Implement a reusable idempotency service under `app/Modules/Finance/Application/Idempotency/` and an infrastructure repository under `app/Modules/Finance/Infrastructure/Repositories/`. Bind both through a Finance provider.
    - Implement a transaction port and Laravel adapter under `app/Modules/Finance/Application/Contracts/` and `app/Modules/Finance/Infrastructure/Transactions/`.
    - Canonicalize the validated write payload: sorted keys, normalized `Y-m-d` date, canonical decimal amount string, no idempotency key, stable JSON flags. Hash with SHA-256.
    - Algorithm: insert, mutate and complete inside **one** database transaction so the unique index and the financial writes share the same commit/rollback boundary:
      1. Insert the idempotency row with the payload hash and a `pending` status.
      2. On duplicate key, the competing transaction has completed or released the unique lock; load the existing row for the same scope.
      3. Different payload hash: throw a stable `idempotency_conflict` error; do not mutate.
      4. Same hash with a stored result: return the stored structured result unchanged; do not mutate.
      5. No stored result or a lock-wait timeout/deadlock: return a retryable `idempotency_in_progress` error; the client retries with the same key.
      6. Otherwise create the movement, update the balance, write the canonical structured result and mark the row `completed`, then commit. All writes become visible together.
      7. On any exception, roll back the transaction; movement, balance and idempotency row are all reverted and no partial result is visible.
    - `pending` is an uncommitted internal state, not an externally visible row; do not implement a separate pending-claim transaction, stale-row reclaim or second write path.
    - Require `idempotency_key` on both write Tools: string, 1–128 characters, restricted to a safe visible ASCII set (for example `[A-Za-z0-9._:-]+`). The key is scoped by business, user and Tool name; the same key on different Tools is independent.
  - Acceptance: replay returns the original result with one mutation; changed payload conflicts; concurrent duplicate requests cannot create two movements; forced failure rolls back all three writes.
  - Verification: focused Pest tests with real MySQL transactions, including a deterministic concurrent/duplicate-insert test and a failure injected after movement creation. Do not mock the idempotency persistence under test.
  - Evidence: pending.
  - Blockers: approval required before implementation for one new `mcp_idempotency_records` table and migration; no reusable idempotency store exists. Next action: confirm this single schema addition, then implement. Do not substitute an in-memory or cache-only idempotency mechanism.

- [ ] D05-04 — Add rate limits and safe logging
  - Depends on: D05-01.
  - Required reading: `docs/architecture/MCP.md`, `docs/architecture/artifacts/presentation/MIDDLEWARE.md`, `app/Mcp/Presentation/Middleware/CorrelateMcpErrors.php`.
  - Scope:
    - Register one named limiter (`mcp`) keyed by authenticated user id, default 60 requests per minute. Put the value in `config/mcp.php` so it is configurable without code changes.
    - Add one middleware, for example `EnforceMcpRateLimit`, in the route chain after `CorrelateMcpErrors` and after active-user resolution. Return HTTP `429` with a JSON-RPC error code `-32000`, message `Too many requests.`, `data.retry_after`, and a `Retry-After` header.
    - Keep the existing correlation id on error responses. Do not log the request body.
    - Extend failure logging with only safe fields: correlation id, JSON-RPC method, Tool name when present in `params.name`, error code and outcome. Never log tokens, authorization headers, descriptions, amounts, payload hashes or raw arguments.
    - Map expected domain/idempotency errors to stable Tool error payloads (`isError: true`) and unexpected exceptions to the generic `-32603` behavior from D04. No traces, SQL, paths or secrets.
  - Acceptance: the 61st request in the window receives a structured 429; headers are correct; logs contain no credentials or financial payload; successful requests remain unaffected.
  - Verification: Pest rate-limit and log-capture tests using a dedicated test/array log channel or a Mockery facade spy (Laravel 13 has no built-in `Log::fake()`), plus an assertion that no sensitive value appears in any captured message or context.
  - Evidence: pending.
  - Blockers: none recorded.

- [ ] D05-05 — Run the negative security suite
  - Depends on: D05-01, D05-02, D05-03, D05-04.
  - Required reading: `docs/architecture/TESTING_STRATEGY.md`, `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/artifacts/testing/MOCK.md`.
  - Scope: create or extend `tests/Feature/Mcp/SecurityTest.php` and `tests/Feature/Mcp/IdempotencyTest.php` with:
    - missing, malformed, expired and revoked tokens;
    - disabled account with a valid token;
    - forged `user_id`, `actor_id`, `business_id`, role keys and unknown arguments;
    - unknown Tool name and malformed JSON-RPC arguments;
    - invalid dates, amounts (zero, negative, too many decimals, over limit) and missing category;
    - same-key replay, changed-payload conflict and concurrent duplicate write;
    - failure injection after movement creation, asserting rollback;
    - rate-limit rejection and redacted logs/errors.
    - cross-business selector rejection and cross-user impersonation rejection, with a documented note that the application is single-business and shared-ledger by design.
  - Acceptance: all negative cases pass with no unintended database mutation; failures are safe and stable; no external network access occurs.
  - Verification: focused suite then the full MCP suite in the isolated PHP 8.3 Docker runtime.
  - Evidence: pending.
  - Blockers: none recorded.

## Exclusions
No duplicate ACL, Gate/policy system, per-Tool approval, role-based MCP policy, new login/OAuth/Passport system, public unauthenticated endpoint, multi-business architecture, or production exposure.

## Acceptance
All tasks verified with evidence. Authentication, actor/business resolution, idempotency, rate limiting, rollback and safe errors are proven. The single-business and shared-ledger limitations are explicitly recorded rather than simulated.
