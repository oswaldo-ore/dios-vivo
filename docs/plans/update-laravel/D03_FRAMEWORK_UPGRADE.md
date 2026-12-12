# D03 — Upgrade PHP and Laravel

## Objective
Upgrade PHP and Laravel.

## Prerequisites
Complete D02.

## Tasks
- [ ] D03-01 — Establish recovery point and PHP matrix
  - Depends on: phase prerequisites
  - Acceptance: Recovery commit and compatible PHP per stage recorded.
  - Evidence: pending
- [ ] D03-02 — Upgrade Laravel 8 to 9 if within approved target
  - Depends on: D03-01
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 9.
  - Evidence: pending
- [ ] D03-03 — Upgrade Laravel 9 to 10 if within approved target
  - Depends on: D03-02
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 10.
  - Evidence: pending
- [ ] D03-04 — Upgrade Laravel 10 to 11 if within approved target
  - Depends on: D03-03
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 11.
  - Evidence: pending
- [ ] D03-05 — Upgrade Laravel 11 to 12 if within approved target
  - Depends on: D03-04
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 12.
  - Evidence: pending
- [ ] D03-06 — Upgrade Laravel 12 to 13 if within approved target
  - Depends on: D03-05
  - Acceptance: Official guide followed; compatible PHP, lockfile and regression verified for 13.
  - Evidence: pending
- [ ] D03-07 — Finalize target PHP and dependencies
  - Depends on: D03-06
  - Acceptance: Platform requirements and target versions verified.
  - Evidence: pending
- [ ] D03-08 — Verify final upgrade
  - Depends on: D03-07
  - Acceptance: Security audit, regression and isolated deployment verified.
  - Evidence: pending

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented. Each major upgrade has an independent commit. Never use --ignore-platform-reqs.

## Blockers
None recorded.
