# WhatsApp integration plan history

## 2026-12-22 — Request-owned DTO mapping

- The panel, disconnect and reconnect Requests now map validated inputs in `toDto()`. Empty-input requests still need no input DTO. Existing routes and response shapes are preserved.

## 2026-12-20 — Plan created
- Created the new authoritative Dios Vivo plan using `.opencode/skills/create-plan/SKILL.md` and its planning checklist.
- Reused existing source audits, Gateway contract evidence, panel-scope audit and accepted DV01/WPO verification; no broad audit was repeated.
- Marked prior WhatsApp planning material under `docs/plans/mcp-gateway/` deprecated for future WhatsApp execution while preserving MCP/finance scope and historical evidence.
- Added a file-by-file disposition inventory. Legacy WhatsApp Business consumers are protected; no runtime file was deleted or modified by this plan update.
- Documentation-only plan update. No application tests, migrations, live services or runtime code were executed or changed.

- Reconciled new AI Gateway routes/controller/resources at 71e0e862c411e7c333953cc9ac6dee50ae37fef0; removed independent QR renewal from target scope, identified four deletion targets and documented remaining narrow contract checks. No runtime changes or tests. WHI00 remains pending until consumer and remaining contract checks are evidenced.

- Static handoff completed: verified Bearer auth, 403 inactive, identity, data wrapper, status/outcome enums, direct renewal references and shared service consumers. WHI01 may start after owner authorization. Full reverse-reference check before deletion and runtime acceptance remain execution tasks; no tests run.

## 2026-12-21 — Execution authorized
- Authorized WHI01 (starting with WHI01-03), WHI02 and isolated automated WHI03 verification on the existing PR branch. Live WhatsApp/Evolution acceptance and Git publication remain separate gates.

## 2026-12-21 — REST and HTTP boundaries verified
- WHI01-03: exact project REST routes and bodies verified; 93 transport tests passed offline (766 assertions).
- WHI01-02: isolated Gateway Unit and lifecycle suites passed (90 passed, 1 optional GD WebP skip, 534 assertions), including bodyless creation, confirmation, no-store and uncertainty handling.

## 2026-12-21 — WHI01 accepted; removal set verified
- WHI01-01/04/05: lifecycle, panel and shared settings passed offline (95 tests, 733 assertions). Nine deterministic browser scenarios passed. Creation reuses the persisted reservation, and normal QR and connection changes retain existing durable coordination.
- WHI02-01: reverse references identify only the inventoried renewal path and its exclusive wiring/tests. Shared QR support and protected Business consumers remain in use.

## 2026-12-21 — Panel request schedule revised
- Reopened WHI01-04: render one initial backend status read for the selected account, drop idle browser requests, and bound status checks to visible QR or explicit mutation confirmation. WHI03 verifies the revised schedule.

## 2026-12-21 — Renewal cleanup and legacy regressions verified
- WHI02-02/03: removed the four renewal artifacts and their exclusive wiring. Route listing shows six Gateway WhatsApp routes and nine preserved Business routes.
- WHI03-02: legacy WhatsApp, Business routing and monthly-closure suites passed offline after cleanup (34 tests, 97 assertions).

## 2026-12-21 — Revised panel and automated acceptance verified
- WHI01-04 and WHI03-01: the selected-account page renders one Gateway status GET from the backend. The browser makes no boot requests; QR and explicit mutation checks are bounded. Settings tabs load only their selected section.
- Offline verification passed: 128 Gateway REST/Unit tests, 108 lifecycle/panel/settings/parity tests, 5 repository architecture tests, and 26 browser scenarios. The optional WebP case was skipped because the test GD build lacks WebP output. Disposable verification resources were removed.
- Live WhatsApp/Evolution acceptance and final handoff remain open. No commit or publication was performed.
