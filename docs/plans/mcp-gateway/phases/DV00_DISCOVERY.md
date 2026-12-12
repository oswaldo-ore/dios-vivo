# DV00 — Evidence-based migration and joint contract discovery
Parent: [README](../README.md). Status: pending. Complexity: medium. Worker: medium for targeted audit; serial until API surfaces known.

## Objective
Confirm PR4 baseline, actual legacy finance/login design, actual Gateway API and choose the least invasive integration contract. Do not modify runtime code.

## Tasks
- [ ] **DV00-01 — Inventory PR #4 and preserve evidence.** Depends: none. Scope/read: routes/ai.php, app/Mcp/**, tests/Feature/Mcp/**, Laravel composer.lock, archived D04–D08, existing upgrade regression. Files allowed: this phase evidence and HISTORY only. Verify existing D04 results are historical, no five finance Tools present. Acceptance: evidence-backed reuse matrix identifying exact paths, existing tests and deviations. Verification: targeted source diff and safe existing Pest only if runtime accessible; distinguish static from runtime.
- [ ] **DV00-02 — Request permission to link Gateway local directory.** Depends: DV00-01. Use the mandatory Spanish question in EXECUTION.md; read E:\\Oswaldo\\gateway only upon authorization. No write to Gateway. Inspect REST admin routes, DTO, QR/Evolution instance, webhook verified sender, Gemini tool proposal, MCP client, project/connection persistence and prior F00–F08 acceptance. Acceptance: confirmed endpoints and DTO table or explicit blocker if inaccessible. Verification: read-only code references plus contracts; never infer from plan.
- [ ] **DV00-03 — Audit Dios Vivo account/session and finance edges.** Depends: DV00-01. Read actual login/registration routes, User.is_enabled, Sanctum config, user roles in Blade vs HTTP, Business::getBusiness side effects, category/report/book write flows and model schema. Acceptance: precise verified user binding, admin privilege, money behavior and DB constraints. Verification: existing Pest source and targeted isolated tests if available.
- [ ] **DV00-04 — Approve CONTRACT v1.0 and schema budget.** Depends: DV00-02 and DV00-03. Decide exact REST routes/auth, integration service identity storage, sender canonicalization, separate six-digit code model, signed actor-assertion claim/metadata interoperability, PHP SDK protocol, one-connection lifecycle, admin authorization rule and migrations. Compare with Gateway GW00. Acceptance: no unresolved security-critical assumptions; contract version, implementation ownership and jointly approved minimal schema changes documented. **Approval gate: do not start DV01 without sign-off.**

## Risks and rollback
No runtime changes in DV00; rollback only documentary. Preserve existing tests/docs and do not mark Gateway F tasks as complete. Unknown Gateway endpoints or admin authorization are blockers, not excuses to invent APIs.
