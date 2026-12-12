# D02 — Establish regression baseline

## Objective
Establish regression baseline.

## Prerequisites
Complete D01.

## Tasks
- [ ] D02-01 — Configure isolated test database
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Production access prevented; external transports mocked or faked and unexpected external requests fail, per docs/architecture/TESTING_STRATEGY.md.
  - Evidence: pending
- [ ] D02-02 — Prepare synthetic fixtures
  - Depends on: D02-01
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Schema and fixtures reproducible.
  - Evidence: pending
- [ ] D02-03 — Characterize authentication and permissions
  - Depends on: D02-02
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Relevant feature tests executed.
  - Evidence: pending
- [ ] D02-04 — Characterize financial flows
  - Depends on: D02-03
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Critical operations and balances tested.
  - Evidence: pending
- [ ] D02-05 — Characterize essential routes and reports
  - Depends on: D02-04
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Selected routes and outputs tested.
  - Evidence: pending
- [ ] D02-06 — Configure CI if available
  - Depends on: D02-05
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: CI execution evidenced or blocker recorded.
  - Evidence: pending
- [ ] D02-07 — Run baseline
  - Depends on: D02-06
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Results and pre-existing failures recorded.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
