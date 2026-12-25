# DV02 — Laravel Gateway identity adapter

> **Historical acceptance only — superseded.** The original HMAC actor assertion, `externalSubject` lookup, and assertion replay path documented below are retired, not execution requirements. Use delegated [C05](../../gateway-delegated-authentication/CONTRACTS.md#c05--mcp-technical-and-delegated-credentials) and [C06](../../gateway-delegated-authentication/CONTRACTS.md#c06--mcp-methods-errors-and-recovery) for the current dual-PAT route.

This phase covered the original Laravel identity boundary, not the WhatsApp login/link/code/session implementation. It assumed Gateway had already authenticated the sender and issued the signed actor assertion in the original contract.

## Tasks

- [x] **DV04-01 — Technical MCP service principal.** The existing `GatewayIntegration` singleton owns persisted Sanctum tokens with separate `mcp:discover` and `mcp:call` abilities. The canonical POST rejects human, session, expired, revoked, mismatched and wildcard credentials without setting global authentication. The two targeted offline MCP suites passed 28 tests.
- [x] **DV04-02 — Verify Gateway actor assertion.** The canonical route checks signed `v1` bytes, claims, timing, tool/scope and raw argument binding before finance dispatch. The pure verifier passed 29 tests / 127 assertions; integrated MCP coverage passed 47 tests / 353 assertions.
- [x] **DV04-03 — Resolve the existing Laravel user.** Canonical subjects resolve by the exact indexed MySQL primary key without losing precision. Missing, disabled and deleted users are rejected. Parser Pest: 23 tests / 32 assertions; resolver Pest: 2 tests / 19 assertions.
- [x] **DV04-04 — Atomic replay protection.** A single MySQL insert claims `(integration_id,jti)`; duplicates and database errors fail closed. Migration rehearsal and two-connection contention passed on native isolated MySQL, along with fresh-assertion retry and database failure HTTP cases.
- [x] **DV04-05 — Request-scoped actor context.** The canonical route supplies the verified User on the current request only and clears it after SDK dispatch. The synthetic Tool confirms actor availability, isolation across overlapping request contexts and cleanup after failure. Real finance Tools consume this context explicitly in DV03.

## Tests and acceptance

The original test plan covered claim parsing, signature, canonical bytes, audience/scope/arguments hash, expiry and subject parsing. It called for HTTP and SDK tests with synthetic fixed HMAC keys, technical PATs and enabled/disabled users, including two users under one token, wrong project/connection/tool, missing or forged assertions, expired/future assertions, replay, DB failure and concurrent requests. It did not require live Gateway.

### DV04-02 preflight

- An offline PHP 8.3 HTTP-kernel probe using the actual Laravel MCP v1.4.0 registrar and a synthetic `tools/call` passed. A route middleware saw the original raw body, `params._meta["gateway/actor-assertion"]`, and the empty argument object before SDK dispatch; the SDK dispatched `smoke_test` successfully. The probe registered its test-only route in memory and did not exercise production identity or contact Gateway.
- The owner approved aligning the [MCP architecture](../../../architecture/MCP.md#gateway-authentication-and-project-administration) with the [then-active contract](../CONTRACT.md#3-service-authentication-and-actor-identity): DV02 handled identity verification before dispatch; DV04 covered protocol and client compatibility after registration. This did not change the contract at the time.
- Read-only Gateway source inspection found that `hmac-mcp-actor-assertion.ts:19–25` then omitted `externalSubject` and `jti`. Both claims were required for parity under the former contract; local tests used synthetic assertions. No Gateway changes or live calls were made.

### DV04-02 and DV04-05 verification

- Files: `app/Modules/Gateway/Application/McpIdentity/`, `app/Mcp/Presentation/Middleware/{BindGatewayFinancialActor,CorrelateMcpErrors}.php`, `routes/ai.php`, `config/gateway.php`, and `tests/{Unit/Gateway/GatewayActorAssertionTest,Feature/Mcp/GatewayActorHttpTest}.php`.
- `GatewayActorAssertionTest.php` passed (29 tests / 127 assertions), including canonical argument hashing verified against a Node fixture, the original HMAC bytes, claim and time bounds, duplicate JSON keys and write execution-key binding.
- Native isolated MCP HTTP and protocol Pest passed (47 tests / 353 assertions). It covers the SDK's associative-decoder edge case, invalid assertions and users, replay and database failure, two overlapping request objects with different actors under one PAT, no global Auth mutation and cleanup after tool failure. Request overlap was synchronous/reentrant; replay contention was tested across independent database sessions.

### DV04-01 verification

- Files: `app/Modules/Gateway/Infrastructure/Models/GatewayIntegration.php`, `app/Mcp/Presentation/Middleware/RequireGatewayMcpPrincipal.php`, `routes/ai.php`, and `tests/Feature/Mcp/{McpServerTest,GatewayMcpPrincipalTest}.php`.
- Offline Pest passed both targeted suites (28 tests). Covered discovery versus calls, a synthetic technical PAT, guest/revoked/expired/human/transient credentials, wildcard or missing abilities, SDK protocol `2025-11-25`, safe errors, and GET/DELETE 405.

### DV04-03 verification

- Files: subject and identity contracts under `app/Modules/Accounts/Domain/`, `ResolveGatewayFinancialActorAction.php`, `GatewayFinancialActorRepository.php`, `app/Models/User.php`, `app/Providers/AppServiceProvider.php`, and `tests/{Unit/Gateway/GatewayExternalSubjectTest,Feature/Mcp/GatewayFinancialActorResolutionTest}.php`.
- Reused the 23 parser tests / 32 assertions. The isolated MySQL resolver suite passed (2 tests, 19 assertions); `EXPLAIN` confirmed an indexed lookup with `CAST(CAST(? AS CHAR) AS UNSIGNED)`. Synthetic cases covered adjacent large IDs, the unsigned maximum, deleted/disabled/missing users and a signed-maximum decoy.

### DV04-04 schema preflight

- Approved migration: [`2026_12_13_000001_create_mcp_actor_replays_table.php`](../../../../database/migrations/2026_12_13_000001_create_mcp_actor_replays_table.php), SHA-256 `32b0d3f014c2fbabf91f1a9cd00b5ecf17196b7e3e668b8ec4c50640c8607c04`. It creates only `mcp_actor_replays`, with a composite primary key, a restricted integration FK and an indexed UTC expiry.
- Native MySQL 8.0.40 preflight verified the local `dios_vivo_testing` schema, restricted `dios_vivo_test` account, approved DV01 baseline and absence of `mcp_actor_replays`. The approved apply/rollback/reapply rehearsal (`DV04_04_DDL_APPROVED=1 php vendor/bin/pest tests/Feature/Mcp/GatewayActorReplayStorageTest.php --do-not-cache-result --colors=never`) passed 1 test / 15 assertions. It verified case-insensitive duplicate rejection, UTC expiry, FK enforcement and preservation of the singleton.
- `DV04_04_REPLAY_CONCURRENCY=1 php vendor/bin/pest tests/Feature/Mcp/GatewayActorReplayConcurrencyTest.php --do-not-cache-result --colors=never --compact` passed on native isolated MySQL (1 test / 10 assertions). An independent connection waited on the uncommitted key, then rejected reuse after commit. Runtime files: `GatewayActorReplayRepository.php`, `MySqlGatewayActorReplayRepository.php` and its provider binding.

## Explicit exclusions

No WhatsApp link/code UI, phone verification, challenge creation/verification, 10-minute expiry implementation, 24-hour session implementation, Gateway callback/issuer changes, Gemini orchestration, user mapping table, null `books.user_id`, fake/default actor or finance Tools in this phase.

## Exit criteria

The normal MCP call path can authenticate the Gateway service, verify a valid signed actor, resolve the existing enabled Laravel user and provide an isolated request-scoped user context. All invalid or ambiguous cases fail closed. The adapter is ready for the five finance Tools.

**Accepted locally at the time.** Native isolated MySQL verification passed for MCP, including the replay DDL rehearsal and contention. The offline Linux full regression passed **409 tests / 1,922 assertions**, with four skips: three independently run migration/contended tests and an optional GD codec. The native Windows full run encountered the known DV01 directory-sync limitation; the resulting synthetic fixture was removed from `dios_vivo_testing`. Live parity under the original contract still depended on the issuer supplying `externalSubject` and `jti`. The original delivery continued with DV03.
