# D02 — Establish regression baseline

## Objective
Establish regression baseline.

## Prerequisites
Complete D01.

Use [TESTING_SETUP.md](TESTING_SETUP.md) and [REGRESSION_MATRIX.md](REGRESSION_MATRIX.md). Prefer HTTP Feature tests with compatible Pest; PHPUnit fallback. Assert real Blade/JSON/redirect/PDF and database effects. No application refactoring.

## Tasks
- [ ] D02-01 — Configure reusable runtime and isolated test database
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: [RUNTIME_SETUP.md](RUNTIME_SETUP.md) implemented and baseline runtime verified; prepared environment and guard verified locally; negative guard checks pass; dedicated least-privilege database and compatible test runner verified; production access prevented; external transports mocked or faked and unexpected external requests fail, per docs/architecture/TESTING_STRATEGY.md.
  - Evidence: pending
- [ ] D02-02 — Prepare synthetic fixtures
  - Depends on: D02-01
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Schema and fixtures reproducible.
  - Evidence: pending
- [ ] D02-03 — Characterize authentication and permissions
  - Depends on: D02-02
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: R01–R02 executed.
  - Evidence: pending
- [ ] D02-04 — Characterize financial flows
  - Depends on: D02-03
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: R03–R08 executed.
  - Evidence: pending
- [ ] D02-05 — Characterize essential routes and reports
  - Depends on: D02-04
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: R09–R15 executed.
  - Evidence: pending
- [ ] D02-06 — Configure CI if available
  - Depends on: D02-05
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: CI execution evidenced or blocker recorded.
  - Evidence: pending
- [ ] D02-07 — Run baseline
  - Depends on: D02-06
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Full Laravel 8 baseline recorded; pre-existing failures explicitly dispositioned before upgrade.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
