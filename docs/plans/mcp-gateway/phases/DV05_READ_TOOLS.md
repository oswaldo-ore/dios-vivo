# DV05 — Read-only financial MCP Tools
Parent: [README](../README.md). Status: pending. Stage 3: DV05-01–03 after technical MCP configuration. Stage 7: DV05-04 after DV04. Complexity medium. Worker medium; parallelize only disjoint repository edits with isolated tests.

## Objective
Reuse archived D06 specifications as reference. Build pure queries first; signed actor assertions and the native registry are mandatory for all normal-route calls.

## Tasks
- [ ] **DV05-01 — Minimal Finance interfaces and list_categories.** Depends DV02-03. Use existing CategoryController, BookController and Category model as evidence for legacy behavior. Tool → DTO → Action → repository contract + Eloquent adapter. `include_disabled=false`, max 500, one-level deterministic tree, exclude soft-deleted. Verify with isolated Unit/Feature and SDK test helpers; no change to legacy GET category or database mutation. Registration and retirement of the temporary tool remain in DV05-04.
- [ ] **DV05-02 — get_balance pure read.** Depends DV05-01. Read singleton business through repository; no user/business selector, output balance decimal string and existing currency. **Do not call getBusiness() if it creates the row**; preinitialize separately or return explicit uninitialized error approved in DV00. Acceptance: zero DB changes for any read; formatter consistent with legacy. Tests: empty singleton, nonempty, read-only assertions.
- [ ] **DV05-03 — list_movements bounded query.** Depends DV05-01. Preserve category 0/root/leaf filtering, soft deletes and date/ID order; page/per-page limits and inclusive range ≤366 days per contract. Apply the MCP-only 30-day default without changing legacy HTTP defaults. Verify paging, filters, total and no mutation via ReportFilterTest and focused boundary cases.
- [ ] **DV05-04 — Authoritative discovery/read verification.** Depends DV05-01–03 and DV04-01–05. Register read Tools only now in the sole McpServer and retire `smoke_test` (update D04 assertions); no custom catalog. Verify raw initialize/tools-list/tools-call, malformed args and session/assertion expiry on the guarded route with synthetic data. Acceptance: exactly three finance read Tools at this step, no smoke, no unauthorized discovery/execution; no live exposure before DV07/DV08. Tests: SDK and HTTP.

## Architecture, risks, rollback
Do not refactor unrelated legacy HTTP controllers or migrate tables in DV05. Keep numeric representation canonical at the Tool boundary and acknowledge legacy DOUBLE columns. Roll back registration to the last approved set if independent read verification fails; never add write permissions as fallback.
