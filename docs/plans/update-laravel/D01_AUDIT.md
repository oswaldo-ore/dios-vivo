# D01 — Audit current application

## Objective
Audit current application.

## Prerequisites
Complete D00.

Reuse [static audit](audits/laravel-upgrade.md); verify only missing or changed evidence. No runtime changes.

## Tasks
- [ ] D01-01 — Verify runtime and deployment versions
  - Depends on: phase prerequisites
  - Required reading: `.opencode/skills/audit/SKILL.md`.
  - Acceptance: Effective PHP, Composer and Laravel versions evidenced; verify Docker/Compose availability, required extensions, database engine/version and baseline runtime.
  - Evidence: pending
- [ ] D01-02 — Inspect dependencies and lockfile
  - Depends on: D01-01
  - Required reading: `.opencode/skills/audit/SKILL.md`.
  - Acceptance: Compatibility and security findings recorded.
  - Evidence: pending
- [ ] D01-03 — Inventory routes and critical flows
  - Depends on: D01-02
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/shared/HELPER.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`.
  - Acceptance: Actual flows mapped to files; inventory existing DTO bases, helpers, Composer autoload files, manual includes and provider loading. Record paths, callers and compatibility risks; do not assume absence.
  - Evidence: pending
- [ ] D01-04 — Inspect migrations, fixtures and tests
  - Depends on: D01-03
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Database engine and test gaps recorded.
  - Evidence: pending
- [ ] D01-05 — Identify upgrade blockers
  - Depends on: D01-04
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Version-specific findings cite files.
  - Evidence: pending
- [ ] D01-06 — Verify official MCP requirements
  - Depends on: D01-05
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/MCP.md`.
  - Acceptance: Official compatibility evidence recorded.
  - Evidence: pending
- [ ] D01-07 — Confirm target and regression matrix
  - Depends on: D01-06
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Latest stable Laravel target and compatible supported PHP selected from official sources; record a minimal PHP/Composer/extension matrix for every major upgrade, reusing runtimes where compatible. Extend D03 with stable task IDs if newer majors are required. Target and [regression matrix](REGRESSION_MATRIX.md) approved; Pest compatibility checked without runtime dependency changes.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
