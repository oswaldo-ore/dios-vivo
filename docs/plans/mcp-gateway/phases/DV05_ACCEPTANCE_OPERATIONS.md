# DV05 — Final acceptance and operations

Scope: Dios Vivo Laravel. Cross-project checks are contract verification only; do not modify Gateway.
Objective: prove the completed Dios Vivo implementation is regression-safe, secure and ready for owner-run E2E.

## Tasks

- [x] **DV07-05 — Full Laravel regression and security review.** Offline Linux Pest passed 507 tests / 3,218 assertions. The targeted security recheck, four approval-gated migration rehearsals, four concurrent MySQL tests and Composer checks passed; see evidence below.
- [ ] **DV07-06 — Owner-run live E2E.** Blocked on separate authorization and the external issuer emitting signed `externalSubject` and `jti`; see [DV04 parity evidence](DV04_MCP_COMPATIBILITY.md#external-parity-blocker). The owner runs and reports live WhatsApp/Evolution/Gateway/Gemini verification.
- [x] **DV08-01 — Dios Vivo operational runbook.** [RUNBOOK.md](../RUNBOOK.md) covers Laravel-owned configuration, admin provisioning, MCP PAT and signing key rotation, QR recovery, safe failure reconciliation and restore procedures.
- [x] **DV08-02 — Monitoring and incident controls.** The [runbook](../RUNBOOK.md) documents fixed outcome counters and their correlation IDs. Targeted fake-transport REST tests passed 77 / 616; guarded MCP telemetry passed 84 / 980. The signed category-read failure test verified that the SDK reports only a fixed code and correlation ID, without logging query details. Native cURL timeout classification was not exercised by the fake transport.
- [x] **DV08-03 — Laravel compatibility and rollback rehearsal.** In disposable MySQL 8.0.46 without external network access, revoked the synthetic PAT (MCP returned 401), disabled Gateway REST before transport, and restored a `mysqldump --single-transaction` checkpoint taken before the approved money migration. Verified the restored `DOUBLE` schema, two movements attributed to the expected user, and matching ledger net and business balance (`-8.15`). Revoked the restored PAT and verified 401 again. Any Gateway-side rollback is the external operator's responsibility.
- [ ] **DV08-04 — Release authorization.** Local changes are on `feature/mcp`, based on `7d053f3ed8f63321beff64e7014050e891cfc6ac`. Acceptance evidence is below. Release awaits the external claim fix, owner-run E2E evidence and explicit approval. No remote push, merge or deployment was performed.

## Verification

- Runtime: PHP 8.3.37, Laravel 13.46.0, Laravel MCP 1.4.0 and Pest 4.7.8. `composer --no-plugins validate --no-check-publish --no-interaction` and `composer --no-plugins check-platform-reqs --lock --no-interaction` passed. `composer --no-plugins audit --locked --no-interaction --format=json` returned no advisories or abandoned packages.
- Full regression: `php vendor/bin/pest --do-not-cache-result --colors=never --compact` in the `dios-vivo-d03-l13-php:8.3` Linux image, with a workspace copy in `/work` tmpfs and the network namespace of the isolated MySQL 8.0.46 container `dios-vivo-d03-l13-db-1` (no external network). **507 passed / 3,218 assertions; 9 skipped.** The four migration tests and four concurrency cases ran separately as recorded below. The optional GD raster codec was unavailable in the image. Two earlier bind-mount runs timed out; the tmpfs run completed in 11.54 seconds.
- Migration evidence: [singleton](DV01_WHATSAPP_INTEGRATION.md) 1 / 29, [replay](DV02_GATEWAY_IDENTITY.md) 1 / 15, [idempotency and money](DV03_FINANCIAL_WRITES.md) 1 / 38 and 1 / 76. Those approval-gated apply/rollback/reapply results are retained separately from the full run.
- `DV04_04_REPLAY_CONCURRENCY=1 DV06_WRITE_CONCURRENCY=1 php vendor/bin/pest tests/Feature/Mcp/GatewayActorReplayConcurrencyTest.php tests/Feature/Mcp/FinanceWriteConcurrencyTest.php --do-not-cache-result --colors=never --compact` passed **4 tests / 47 assertions** on the exclusive native test database.
- The security review verified the enabled administrator gate and WhatsApp CSRF and confirmation, the separate persisted technical PAT and signed actor, exact user resolution, replay and request isolation, and the shared ledger lock. A read-only recheck found no remaining blockers in the fixes: enabled role-1 gate on account management, profile ownership and current-password checks, CSRF-protected `PATCH` for account status, exact unsigned category deletion and reversal, and fixed errors for failed finance reads.
- Focused native regression: `php vendor/bin/pest tests/Feature/Auth tests/Feature/Finance tests/Feature/Reports tests/Feature/Mcp tests/Unit/Gateway tests/Unit/Finance --do-not-cache-result --colors=never --compact` passed **309 tests / 2,056 assertions** (seven guarded or optional skips). The focused authorization, category and signed HTTP tests passed 19 / 181 before this broader run.

## Exit criteria

All Dios Vivo Unit/Feature and regression evidence is recorded; owner-run E2E evidence is supplied separately; rollback and operational procedures are verified; release remains disabled until owner authorization.

**Local acceptance complete.** DV07-06 and DV08-04 remain open for the external claim fix, owner-run live evidence and explicit release authorization.
