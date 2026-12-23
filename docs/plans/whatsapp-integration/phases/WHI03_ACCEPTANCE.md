# WHI03 — Regression and acceptance

## Objective
Prove the new WhatsApp integration works and existing WhatsApp Business workflows remain unchanged.

## Prerequisites
- WHI01 and WHI02 accepted.
- No unverified Gateway contract differences remain.


## Affected components

- New Gateway WhatsApp panel/client/lifecycle test suites.
- Protected legacy WhatsApp Business routes, controllers, utilities, views and notification/monthly-closure tests.
- Isolated MySQL and deterministic fake HTTP fixtures.
- Owner-controlled real test account only for WHI03-03.

## Tasks

- [x] **WHI03-01 — Run focused new-integration verification.**
  - Objective: verify every lifecycle operation, security boundary, error path and uncertain outcome with isolated fixtures.
  - Depends on: WHI01, WHI02
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; shared DB/route/client fixtures require coordinated regression.
  - Required reading: `docs/architecture/TESTING_STRATEGY.md`, inventory and phase acceptance.
  - Affected flows: all six Gateway WhatsApp operations.
  - Allowed scope: Unit/Feature tests, isolated MySQL and fake HTTP only.
  - Out of scope: production data, unexpected external calls and Gateway writes.
  - Expected files / shared resources: Gateway Feature/Unit suites and focused new tests.
   - Acceptance: create, account, QR, status, disconnect, reconnect, authorization, CSRF, no-store and uncertainty recovery pass. Initial render makes one selected-account status call; idle browsing makes none. Only visible QR or explicit mutation confirmation enables bounded status checks, with no overlapping requests or automatic QR refresh. Unexpected network requests fail.
   - Required tests: targeted Pest suites, deterministic browser checks and affected integration regression.
   - Evidence: on isolated MySQL with unexpected HTTP blocked, Gateway REST/Unit passed (128 passed, 1 optional GD WebP skip, 901 assertions) and updated lifecycle/HTTP/panel/provider/settings/DTO-parity passed (108 tests, 840 assertions). Repository architecture passed separately (5 tests). All 26 deterministic browser checks passed. No renewal route or obsolete runtime contract fields remain.

- [x] **WHI03-02 — Prove legacy WhatsApp Business regression.**
  - Objective: prove business notification, session, QR and monthly-closure delivery remain unchanged.
  - Depends on: WHI02-03
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; protected flows share `WhatsappBussines` and `WhatsappNodeJs`.
  - Required reading: legacy audit evidence and protected inventory.
  - Affected flows: `WhatsappController`, `BusinessController`, `MonthlyClosureController` and business WhatsApp dependencies.
  - Allowed scope: tests and isolated fakes; no protected source edits.
  - Out of scope: live Business WhatsApp traffic or provider migration.
  - Expected files / shared resources: protected controllers/utilities, routes/views and notification/PDF tests.
   - Acceptance: no protected file diff; affected legacy tests pass; routes and business notification behavior remain.
   - Required tests: focused legacy WhatsApp, Business and monthly-closure Feature tests with deterministic fake transport.
   - Evidence: the legacy WhatsApp, route and monthly closure suites passed after the route cutover on isolated MySQL 8.0.46 (34 tests, 97 assertions). Route listing retained nine Business WhatsApp routes; protected controllers, utilities, views and migrations had no diff.

- [ ] **WHI03-03 — Owner-run real WhatsApp acceptance.**
  - Objective: validate deployed/authorized Gateway and Evolution integration with a real test account.
  - Depends on: WHI03-01, WHI03-02
  - Complexity: high
  - Recommended agent: owner
  - Parallelizable: no; requires owner-controlled external session.
  - Required reading: operational runbook and verified Gateway contract.
  - Affected flows: real account creation, QR, connection status, disconnect and reconnect.
  - Allowed scope: explicitly authorized test account/environment only.
  - Out of scope: production traffic, unapproved accounts or Gateway changes.
  - Expected files / shared resources: no source writes; evidence in HISTORY.
  - Acceptance: owner confirms all six operations and records environment/time without exposing QR, phone or credentials.
   - Required tests: manual owner-run E2E.
   - Evidence: pending owner authorization for a real WhatsApp/Evolution test session.

- [ ] **WHI03-04 — Close documentation and operational handoff.**
  - Objective: record accepted tasks, final inventory, prerequisites and remaining risks.
  - Depends on: WHI03-01, WHI03-02, WHI03-03
  - Complexity: low
  - Recommended agent: orchestrator
  - Parallelizable: no; only orchestrator records final acceptance.
  - Required reading: plan README, inventory, phase checklists and documentation rules.
  - Affected flows: new assistant integration and protected legacy boundary.
  - Allowed scope: this plan, HISTORY, inventory and navigation links.
  - Out of scope: unrelated docs/runtime changes.
  - Expected files / shared resources: this plan and AGENTS links if needed.
  - Acceptance: removed/replaced files recorded; claims match evidence; blockers explicit; future WhatsApp work points here.
   - Required tests: `git diff --check` and link/path validation.
   - Evidence: final handoff remains open until WHI03-03 is recorded.

## Phase Acceptance
- Automated new-integration and legacy regressions pass.
- Owner-run real acceptance is recorded or explicitly open.
- Inventory is final and no protected Business WhatsApp file changed.

## Blockers
- Real E2E requires explicit owner authorization.
- Failed legacy regression blocks release and requires reverting only the conflicting new-integration change.

## New Gateway alignment
Use [current contract](../CONTRACT.md). Independent QR renewal is excluded; do not refactor renewal-only artifacts. Remove them during WHI02 after route/UI cutover. Protected MCP/login are separate blocked compatibility concerns, not WhatsApp prerequisites. Preserve security and reconcile uncertain mutations without assuming legacy provider idempotency.
