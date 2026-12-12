# D01 — Audit current application

## Objective
Audit current application.

## Prerequisites
Complete D00.

## Tasks
- [ ] D01-01 — Verify runtime and deployment versions
  - Depends on: phase prerequisites
  - Acceptance: Effective PHP, Composer and Laravel versions evidenced.
  - Evidence: pending
- [ ] D01-02 — Inspect dependencies and lockfile
  - Depends on: D01-01
  - Acceptance: Compatibility and security findings recorded.
  - Evidence: pending
- [ ] D01-03 — Inventory routes and critical flows
  - Depends on: D01-02
  - Acceptance: Actual flows mapped to files; inventory existing DTO bases, helpers, Composer autoload files, manual includes and provider loading. Record paths, callers and compatibility risks; do not assume absence.
  - Evidence: pending
- [ ] D01-04 — Inspect migrations, fixtures and tests
  - Depends on: D01-03
  - Acceptance: Database engine and test gaps recorded.
  - Evidence: pending
- [ ] D01-05 — Identify upgrade blockers
  - Depends on: D01-04
  - Acceptance: Version-specific findings cite files.
  - Evidence: pending
- [ ] D01-06 — Verify official MCP requirements
  - Depends on: D01-05
  - Acceptance: Official compatibility evidence recorded.
  - Evidence: pending
- [ ] D01-07 — Confirm target and regression matrix
  - Depends on: D01-06
  - Acceptance: Target and test scope approved.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
