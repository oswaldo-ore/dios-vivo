# D02 — Establish regression baseline

## Objective
Establish regression baseline.

## Prerequisites
Complete D01.

Use [TESTING_SETUP.md](TESTING_SETUP.md) and [REGRESSION_MATRIX.md](REGRESSION_MATRIX.md). Use Pest for all tests, including real HTTP Feature tests. Migrate existing tests in place. Assert real Blade/JSON/redirect/PDF and database effects. No application refactoring.

## Tasks
- [x] D02-01 — Configure reusable runtime and isolated test database
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: [RUNTIME_SETUP.md](RUNTIME_SETUP.md) implemented and baseline runtime verified; prepared environment and guard verified locally; negative guard checks pass; dedicated least-privilege database and Pest with its Laravel plugin verified; production access prevented; external transports mocked or faked and unexpected external requests fail, per docs/architecture/TESTING_STRATEGY.md.
  - Evidence: Offline Compose PHP 8.1.34, Composer 2.11.3 and locked Pest 1.23.1 / Laravel plugin 1.2.0. Clean install and platform checks passed; stale manifests rejected. Pest passed 22 Unit tests (21 guard/transport cases) and the root HTTP smoke test. Guarded read confirmed `dios_vivo_testing`, `dios_vivo_test` and MySQL 8.0.46 in strict mode; no published ports, external socket or extra schema privileges. See [runtime limits](RUNTIME_SETUP.md#database-and-test-isolation) for production parity.
- [x] D02-02 — Prepare synthetic fixtures
  - Depends on: D02-01
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Schema and fixtures reproducible.
  - Evidence: Pest bootstrapped the committed migrations with `RefreshDatabase` in isolated MySQL. The login-page smoke and two consecutive PDF route smoke tests passed with synthetic role/category fixtures. Explicit role and parent IDs make the fixtures independent of MySQL's transaction auto-increment state.
- [x] D02-03 — Characterize authentication and permissions
  - Depends on: D02-02
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: R01–R02 executed.
  - Evidence: Isolated `./vendor/bin/pest tests/Feature/Auth`: 20 passed. Covered CI login/errors, disabled account, guest redirects, logout, Sanctum, user CRUD/state, profile Blade and password hashing. Static review found user administration/profile routes apply `auth` with no server-side role/ownership checks in their controller actions; preserve as a pre-existing authorization gap rather than asserting that access is authorized.
- [x] D02-04 — Characterize financial flows
  - Depends on: D02-03
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: R03–R08 executed.
  - Evidence: Isolated Pest Finance suite passed all 34 cases; after the final fixture adjustment and empty-year case, both affected files passed 5 cases each. R03–R08 exercised finance writes, balance effects, rollback and closure boundaries. Monthly empty ranges hit the existing non-null aggregate constraint; an empty annual year creates no closure and leaves balance unchanged. Application code was unchanged.
- [x] D02-05 — Characterize essential routes and reports
  - Depends on: D02-04
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: R09–R15 executed.
  - Evidence: Reports Pest suite passed 18 cases, including a final focused PDF run with embedded images (5 passed). WhatsApp and route checks passed after three test corrections and four focused retests; covered exact fake requests, QR/contacts, PDF send, Blade AJAX payload and scheduling. Mix compiled JS/CSS in an isolated copy on Node 22.22.0/npm 10.9.4 with temporary Webpack 5.98.0 and resolve-url-loader 5.0.0 pins; stock resolution fails with Webpack 5.113.0. No repository asset dependencies changed.
- [x] D02-06 — Configure CI if available
  - Depends on: D02-05
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: CI execution evidenced or blocker recorded.
  - Evidence: CI execution unavailable: no tracked workflow/configuration for the supported CI systems checked, and no GitHub CLI in this environment. No remote CI run was attempted. Use the local offline Compose command for D02-07.
- [x] D02-07 — Run baseline
  - Depends on: D02-06
  - Required reading: `docs/architecture/artifacts/testing/TEST.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Full Laravel 8 baseline executed with `./vendor/bin/pest` and recorded; pre-existing failures explicitly dispositioned before upgrade.
  - Evidence: Full offline Compose run of `./vendor/bin/pest --do-not-cache-result --colors=never` on Laravel 8.83.18 / PHP 8.1.34 / MySQL 8.0.46: **123 passed**. Earlier red cases were corrected as invalid test assumptions; no application code changed. Known pre-existing gaps remain outside the framework migration: server-side user authorization (D02-03), closure edge behavior (D02-04), upstream WhatsApp send errors (D02-05), and unpinned asset dependency resolution (D02-05). CI and exact production database parity are unverified.

## Acceptance
Accepted: R01–R15 verified against the isolated Laravel 8 baseline with Pest. Known legacy gaps and environment limitations are recorded above for comparison during D03.

## Blockers
None recorded.
