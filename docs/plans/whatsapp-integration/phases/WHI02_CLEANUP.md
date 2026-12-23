# WHI02 — Replace and remove obsolete integration code

## Objective
Remove only assistant-specific code proven obsolete after WHI01 replacements. Do not remove legacy WhatsApp Business or shared infrastructure.

## Prerequisites
- WHI00 inventory accepted and updated.
- WHI01 replacement behavior and tests accepted.
- Delegated-authentication cleanup remains governed by its own plan.


## Affected components

- Exact runtime paths marked REMOVE or REPLACE in [INVENTORY.md](../INVENTORY.md), if any are approved after WHI02-01.
- Associated route registrations, DI bindings, config/env references, views/JS, tests and dependency declarations.
- Historical plan files already marked deprecated; preserve their evidence.
- Protected legacy Business WhatsApp files are not affected.

## Tasks

- [x] **WHI02-01 — Finalize exact removal set.**
  - Objective: review each REMOVE/REPLACE/BLOCKED row against current source and produce a bounded deletion list.
  - Depends on: WHI01 phase acceptance
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; one authoritative reverse-reference search.
  - Required reading: updated INVENTORY, source audits and legacy migration standards.
  - Affected flows: new assistant administration only.
  - Allowed scope: static reverse-reference search across DI/routes/views/tests/config/env/dependencies.
  - Out of scope: deleting code during this task; protected Business WhatsApp.
  - Expected files / shared resources: exact candidate paths, imports, bindings, routes, Blade/JS, Composer/env/deployment references.
  - Acceptance: each candidate has no unsupported consumer or has tested replacement; shared consumers explicitly retained; no wildcard deletion.
  - Required tests: none; static evidence only.
   - Evidence: repository-wide `git grep` found only the four inventoried renewal artifacts, exclusive route/import, port/client stub, renewal-only service stub and matching transport test; panel tests contain negative assertions only. Verified normal QR uses the shared service from Show QR and Reconnect. No obsolete Gateway environment reader or dependency was found.

- [x] **WHI02-02 — Replace obsolete assistant-only components.**
  - Objective: replace only exact REPLACE paths with the WHI01 implementation.
  - Depends on: WHI02-01
  - Complexity: high
  - Recommended agent: worker-medium
  - Parallelizable: no; route/DI cutover is one logical write set.
  - Required reading: approved inventory rows and relevant artifact specs.
  - Affected flows: assistant panel and lifecycle.
  - Allowed scope: exact REPLACE paths and direct tests.
  - Out of scope: legacy Business WhatsApp, shared auth, finance and unrelated modules.
  - Expected files / shared resources: only the approved replacement list.
  - Acceptance: new implementation is the sole supported assistant panel route/DI path; parity is proven; old component has no remaining consumers.
  - Required tests: replacement contract and affected Feature regressions.
   - Evidence: route listing shows six Gateway WhatsApp routes, with ordinary QR dispatched through its existing POST controller and no renewal route. Transport and lifecycle suites passed after cutover.

- [x] **WHI02-03 — Remove proven obsolete assistant-only code/configuration.**
  - Objective: delete only exact REMOVE paths, stale assistant-only settings and exclusive dependencies after replacement is active.
  - Depends on: WHI02-02
  - Complexity: high
  - Recommended agent: orchestrator
  - Parallelizable: no; code/config/docs/tests must be reconciled together.
  - Required reading: accepted inventory, AGENTS and dependency/migration rules.
  - Affected flows: new assistant panel/lifecycle only.
  - Allowed scope: exact REMOVE paths, exclusive settings, route/DI registrations, imports, docs and tests.
  - Out of scope: `WhatsappBussines`, `WhatsappNodeJs`, `WhatsappController`, `BusinessController`, `MonthlyClosureController`, their routes/views/dependencies and historical migrations.
  - Expected files / shared resources: exact paths added to accepted removal list by WHI02-01.
  - Acceptance: repository-wide search proves no stale imports, bindings, routes, views, JS hooks, env readers, package refs, tests or active docs; no protected Business consumer is changed.
  - Required tests: affected Unit/Feature suites, route listing, container resolution and reference checks.
   - Evidence: the four inventoried PHP files, exclusive route, port/client method, service stub and standalone renewal test were removed. Runtime reference search found no retired WhatsApp route, wire fields or browser hooks. Business route listing retained nine routes; protected source and migrations had no diff.

## Phase Acceptance
- Inventory names every removed/replaced file and its replacement.
- All removals have zero remaining consumers and regression evidence.
- Legacy Business WhatsApp remains unchanged.
- No historical migration is deleted or rewritten.

## Blockers
- Unknown consumer blocks deletion.
- Shared dependency requires narrower change or separate approval.
- Data/schema removal requires separate forward-migration approval.

## Mandatory removal targets
Delete the four exact RenewWhatsAppQr Action/Controller/Request/Resource paths marked REMOVE in INVENTORY, plus exclusive route, client/port method and UI references. No replacement renewal endpoint. Verify zero references and ordinary QR regression. Do not modernize these files in WHI01.
