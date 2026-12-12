# D03 — Upgrade PHP and Laravel

## Objective
Upgrade PHP and Laravel.

## Prerequisites
Complete D02.

Follow [EXECUTION_HANDOFF.md](EXECUTION_HANDOFF.md) and [RUNTIME_SETUP.md](RUNTIME_SETUP.md). Reuse the parameterized runtime and baseline suite; select PHP per stage without changing host PHP. Compatibility-only changes; no refactoring, DDD migration, new features or frontend redesign. Preserve baseline assertions and existing contracts. Stop on unexplained regressions.

## Tasks
- [ ] D03-01 — Establish recovery point and PHP matrix
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Recovery point and compatible PHP per stage recorded; reusable commands verified.
  - Evidence: pending
- [ ] D03-02 — Upgrade Laravel 8 to 9 if within approved target
  - Depends on: D03-01
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 9.
  - Evidence: pending
- [ ] D03-03 — Upgrade Laravel 9 to 10 if within approved target
  - Depends on: D03-02
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 10.
  - Evidence: pending
- [ ] D03-04 — Upgrade Laravel 10 to 11 if within approved target
  - Depends on: D03-03
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 11.
  - Evidence: pending
- [ ] D03-05 — Upgrade Laravel 11 to 12 if within approved target
  - Depends on: D03-04
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 12.
  - Evidence: pending
- [ ] D03-06 — Upgrade Laravel 12 to 13 if within approved target
  - Depends on: D03-05
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 13.
  - Evidence: pending
- [ ] D03-07 — Finalize target PHP and dependencies
  - Depends on: D03-06
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: All required major stages through the latest stable target approved in D01 completed; platform requirements and target versions verified.
  - Evidence: pending
- [ ] D03-08 — Verify final upgrade
  - Depends on: D03-07
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Security audit, clean isolated runtime boot, route/config/view checks and full regression verified. No production deployment.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented. Each major upgrade has an independent commit, subject to commit approval. If the verified target exceeds Laravel 13, insert sequential tasks before D03-07 and update its dependencies. A lower target requires explicit user approval and a documented blocker. Never use --ignore-platform-reqs.

## Blockers
None recorded.
