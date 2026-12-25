# D05 — Runtime regression and performance acceptance

## Objective

Prove that the final asset strategy reduces real browser cost while preserving every page and user workflow.

## Prerequisites

- D00–D04 accepted.
- All runtime changes have separate implementation authorization and are committed in reviewable phases.
- Same local environment and capture conditions as D00.

## Affected components

Every entry page and partial listed in [PAGE_MATRIX.md](../PAGE_MATRIX.md), plus build output and PDF generation routes.

## Tasks

- [ ] D05-01 — Repeat baseline browser measurements
  - Objective: Capture the same browser data collected in D00.
  - Depends on: D01–D04
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; identical conditions and route set are required.
  - Required reading: D00 evidence and PAGE_MATRIX.
  - Affected flows: all reachable page routes.
  - Allowed scope: read-only browser measurement.
  - Out of scope: new optimization changes during measurement.
  - Expected files / shared resources: comparison evidence.
  - Acceptance: compare transferred CSS/JS/font/image bytes, request count, duration, cache state, LCP/CLS/INP/TBT where available, long tasks and console errors for every route; list blocked routes. Demonstrate reduced requests/bytes on pages targeted by each change without a regression elsewhere.
  - Verification: repeatable manual browser capture only; no automated tests.
  - Evidence: pending.
- [ ] D05-02 — Run full visual and workflow regression matrix
  - Objective: Verify all user-facing workflows after asset changes.
  - Depends on: D05-01
  - Complexity: high
  - Recommended agent: orchestrator plus independent read-only reviewer
  - Parallelizable: no; shared browser environment and acceptance reconciliation.
  - Required reading: PAGE_MATRIX, D00 evidence and all phase acceptance.
  - Affected flows: login, admin navigation, dashboard, finance, categories, business/legacy WhatsApp, closures, reports, users/profile, Gateway WhatsApp/MCP, PDF previews and PDF exports.
  - Allowed scope: local manual browser review only.
  - Out of scope: live third-party calls and production deployment.
  - Expected files / shared resources: final verification evidence.
  - Acceptance: every reachable page renders without visual breakage; primary actions succeed; modals, Select2, Flatpickr, Yearpicker, charts, AJAX fragments, auth and PDF flows work; no new JS console errors, missing assets or duplicate initialization.
  - Manual verification only: open every affected page, inspect its Network requests and console, exercise visible interactions, compare before/after screenshots and inspect representative PDF output. Do not add or run Pest, PHPUnit, browser automation or the full application test suite for this task. Run `npm run prod` only if build configuration changed.
  - Evidence: pending.
- [ ] D05-03 — Independent review and closeout
  - Objective: Independently review the final diff, page matrix, measured results and rollback evidence.
  - Depends on: D05-02
  - Complexity: medium
  - Recommended agent: orchestrator with read-only reviewer
  - Parallelizable: no; final review depends on complete implementation diff and evidence.
  - Required reading: audit, plan, all phase evidence, final diff and [review skill](../../../../.opencode/skills/review/SKILL.md).
  - Affected flows: all optimized pages.
  - Allowed scope: read-only review.
  - Out of scope: automatic fixes, merge and deployment.
  - Expected files / shared resources: final review record and plan status.
  - Acceptance: all findings resolved or explicitly accepted; all phase tasks have evidence; final measurements and limitations are documented; no unrelated changes; merge remains a separate approval.
  - Verification: review the existing manual evidence; repeat only the affected browser inspection when a change invalidates it.
  - Evidence: pending.

## Phase Acceptance

- Before/after measurements use the same route set and environment.
- Every reachable page and dynamic partial has regression evidence.
- Final review verdict is APPROVED or remaining blockers are explicit.
- No merge or deployment is implied by acceptance.

## Blockers

- Owner's local browser/runtime evidence is required.
