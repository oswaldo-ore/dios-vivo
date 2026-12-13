# DV05 — Joint acceptance, operations and controlled release

Parent: [Roadmap](../README.md). Status: pending. Depends on DV01–DV04 and separately authorized Gateway joint verification. Complexity: high.

## Objective
Prove both projects interoperate against shared fixtures, complete Laravel regressions, prepare operational recovery and obtain explicit owner approval. No automatic live test, merge, deployment or production financial operation.

## Tasks — joint acceptance (original DV07 IDs)
- [ ] **DV07-01 — Secure MCP protocol.** Disposable HTTP server, technical integration credential and per-user signed actor assertion; exact five finance Tools, no smoke_test. Verify initialize/tools/list/tools/call and denial cases.
- [ ] **DV07-02 — Authentication/session matrix.** Existing-user login, link-only/login-only, invalid/expired/replayed code, 10-minute boundary, five-attempt lockout, 24-hour absolute expiry, disabled account, internal revocation, sender collision, subject swap and concurrent actors.
- [ ] **DV07-03 — Finance matrix.** Read bounds/defaults, correct user attribution, income/expense atomicity, replay/conflict, same/distinct-key concurrency and injected-failure rollback using isolated MySQL.
- [ ] **DV07-04 — Shared wire and Gateway REST fixtures.** With separate Gateway authorization, verify admin/QR, callback, session clock, MCP metadata and actor assertion parity. Fake Evolution/Gemini; no real external traffic.
- [ ] **DV07-05 — Full regression and independent security review.** Run full PHP 8.3/Laravel 13 Pest suite, isolated migrations/routes/config, MCP suite and dependency checks. Independent review of actor authentication and money concurrency. Record exact commands, counts and limitations.
- [ ] **DV07-06 — User-owned live E2E.** Only the user runs real QR/Evolution/joint checks after separate explicit authorization. Agent must not run or self-certify them; no real financial data or write without separate approval.

## Tasks — operations and release (original DV08 IDs)
- [ ] **DV08-01 — Operator runbook.** Safe placeholders for service URLs, credentials, TLS/network, QR recovery, 10-minute link/code, 24-hour sessions, revocation, queues, retries and redaction.
- [ ] **DV08-02 — Monitoring and incident controls.** Safe metrics for auth errors, expired sessions, delivery failures, rate limits, duplicates and provider state; cleanup and retention policy; rotate/revoke/emergency disable.
- [ ] **DV08-03 — Compatibility and rollback rehearsal.** Version compatibility, staged rollout, disable Tools, revoke service/actor credentials, revoke links/sessions, disconnect provider, restore database backup. Verify in sandbox.
- [ ] **DV08-04 — Release authorization.** Present exact diff, residual risks, migrations/secrets, evidence and obtain explicit owner approval. Merge/deploy require separate approval.

## Exit criteria
All local and joint acceptance evidence is complete, user-owned live E2E evidence is supplied, rollback rehearsal is verified and the owner explicitly authorizes release. Otherwise leave release pending.
