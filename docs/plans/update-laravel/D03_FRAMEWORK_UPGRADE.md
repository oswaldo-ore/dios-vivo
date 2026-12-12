# D03 — Upgrade PHP and Laravel

## Objective
Upgrade PHP and Laravel.

## Prerequisites
Complete D02.

Follow [EXECUTION_HANDOFF.md](EXECUTION_HANDOFF.md), [RUNTIME_SETUP.md](RUNTIME_SETUP.md), the [dependency audit](audits/laravel-upgrade.md#d03-dependency-audit) and [TESTING_SETUP.md](TESTING_SETUP.md). Approved sequence: **Laravel 8.83.18/PHP 8.1 → Laravel 12.77.0/PHP 8.2/Pest 3 → Laravel 13.46.0/PHP 8.3/Pest 4**. Do not start Laravel 13 until Laravel 12 has been installed and accepted. Composer's security policy prevents Laravel 9–11 installs; carry the relevant Laravel 9–12 guides into the first jump. Reuse the parameterized runtime without changing host PHP. Run all 123 baseline cases with `./vendor/bin/pest` and applicable additional regression checks at each installed stage. Compatibility-only changes; no refactoring, DDD migration, new features or frontend redesign. Preserve assertions and contracts. Stop on unexplained regressions.

## Tasks
- [x] D03-01 — Establish recovery point and PHP matrix
  - Depends on: phase prerequisites
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Recovery point and compatible PHP, Pest and Laravel plugin per stage recorded; reusable commands verified.
  - Evidence: Verified 40 files against the SHA-256 manifest in `%LOCALAPPDATA%/Temp/opencode/dios-vivo-d02-recovery-20261212-154918` on base `aa9a4b6`; Compose selected isolated images/vendor volumes for PHP 8.1/8.2/8.3. Full temporary Composer candidates for Laravel 12.77.0 and 13.46.0 resolved and audited cleanly; see AUD-019/020. Reuse both candidates; real-runtime verification remains pending.
- [x] D03-02 — Disposition Laravel 9 install gate
  - Depends on: D03-01
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Exclusion justified by Composer evidence; relevant official guide checks carried into D03-05.
  - Evidence: AUD-014 records advisory rejection through 9.52.24 and the Carbon 2 blocker on PHP 8.1.34. No Laravel 9 runtime accepted.
- [x] D03-03 — Disposition Laravel 10 install gate
  - Depends on: D03-02
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Exclusion justified by Composer evidence; relevant official guide checks carried into D03-05.
  - Evidence: AUD-015 records advisory rejection through 10.50.5 on PHP 8.1.34 even without Pest. No Laravel 10 runtime accepted.
- [x] D03-04 — Disposition Laravel 11 install gate
  - Depends on: D03-03
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Exclusion justified by Composer evidence; relevant official guide checks carried into D03-05.
  - Evidence: AUD-016 records advisory rejection through 11.57.2 on PHP 8.2.0 even without Pest. No Laravel 11 runtime accepted.
- [x] D03-05 — Upgrade Laravel 8 to 12
  - Depends on: D03-04
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Install and verify the definitive Laravel 12.77.0 lock on PHP 8.2. Apply applicable 9–12 guide changes; run Composer audit, boot/routes/config/views, fresh guarded migrations, all 123 baseline Pest 3 cases and additional compatibility checks before accepting the stage.
  - Evidence: Installed Laravel 12.77.0, Pest 3.8.7/plugin 3.2.0 on PHP 8.2.36. `composer check-platform-reqs --lock` and `composer audit --locked --format=json` passed (zero advisories and abandoned packages). Full offline Pest run: **125 passed, 335 assertions** (123 baseline plus CORS and Sanctum expiry). Artisan printed 62 routes, compiled config and Blade, and reported the new migration ran in isolated MySQL. The verified 52-file stage snapshot is in `%LOCALAPPDATA%/Temp/opencode/dios-vivo-laravel12-accepted-20261212-161603`.
- [x] D03-06 — Upgrade Laravel 12 to 13
  - Depends on: D03-05
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: After D03-05 acceptance, apply the Laravel 13 guide and verify the definitive Laravel 13.46.0 lock on PHP 8.3, Composer audit, app boot/routes/config/views, guarded MySQL migrations and the complete Pest 4 regression including all 123 baseline cases and additional compatibility checks.
  - Evidence: Installed Laravel 13.46.0 on PHP 8.3.37 with Pest 4.7.8/plugin 4.1.0 and Tinker 3.2.0. Offline Pest passed **125 cases with 335 assertions**. Artisan returned 62 routes, compiled configuration and Blade, and verified isolated MySQL migrations, including `expires_at`.
- [x] D03-07 — Finalize target PHP and dependencies
  - Depends on: D03-06
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: All required major stages through the latest stable target approved in D01 completed; platform requirements and target versions verified.
  - Evidence: Both approved runtimes were verified in order. The final lock has 140 packages and passed `composer check-platform-reqs --lock` against actual PHP 8.3.37. No advisory or platform bypass was used.
- [x] D03-08 — Verify final upgrade
  - Depends on: D03-07
  - Required reading: `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Security audit, clean isolated runtime boot, route/config/view checks and full regression verified. No production deployment.
  - Evidence: Clean final lock install in the isolated Composer service; `composer --no-plugins audit --locked --format=json` exited `0` with no advisories or abandoned packages. Reused the verified 125-case offline regression and Artisan boot/routes/config/Blade/schema checks from D03-06.

## Acceptance
Accepted. All required tasks are verified and approved exclusions are documented. Independent local commits: `8e1bdc5` (Laravel 8 → 12) and `d9e2eff` (Laravel 12 → 13). The latter directly follows the former and changes only the Composer manifest and lockfile. Each commit records the corresponding verification evidence. D00–D03 was published to `origin/feature/update-laravel-version` and PR #3; no merge or deployment was performed.

## Blockers
None.
