# DV05 — Read-only financial MCP Tools
Parent: [README](../README.md). Status: pending. Depends DV04. Complexity medium. Worker medium; may split independent Tools only with disjoint repository edits and isolated tests.

## Objective
Reuse archived D06 tool specifications as reference, with per-call signed actor-assertion security, native SDK discovery and strict no-side-effects on reads.

## Tasks
- [ ] **DV05-01 — Minimal Finance interfaces and list_categories.** Depends DV04-03. Use existing CategoryController/BookController/Category model. One Tool -> one DTO -> Action -> repository contract + Eloquent adapter; explicit registration in McpServer. Contract: optional include_disabled=false, max 500, one-level deterministic tree, exclude soft deleted. Remove temporary SmokeTestTool from registered list only when first real Tool works, update D04 tests. Acceptance: schema and category behavior verified, no change to legacy GET category. Tests: Pest MCP SDK + HTTP, CategoryTest, no DB mutation.
- [ ] **DV05-02 — get_balance pure read.** Depends DV05-01. Read singleton business through repository; no user/business selector, output balance decimal string and existing currency. **Do not call getBusiness() if it creates the row**; preinitialize separately or return explicit uninitialized error approved in DV00. Acceptance: zero DB changes for any read; formatter consistent with legacy. Tests: empty singleton, nonempty, read-only assertions.
- [ ] **DV05-03 — list_movements bounded query.** Depends DV05-01. Preserve category 0/root/leaf filtering, soft-deleted behavior, date/id ordering; page>=1, per_page 1..100, explicit inclusive range <=366 days, type income/expense. Resolve incompatible previous default (month-start 12mo ago to tomorrow) by using a bounded **MCP-only default, proposed last 30 days**, without changing legacy HTTP defaults. Acceptance: paging/filters/total correct, no mutation; date default within max. Tests: ReportFilterTest + focused boundary cases.
- [ ] **DV05-04 — Authoritative discovery/read verification.** Depends DV05-01/02/03. Explicitly register read Tools in one McpServer; no custom tool catalog. Verify raw initialize/tools-list/tools-call using the signed actor assertion, malformed args and 24-hour Gateway session expiry and assertion expiry. Acceptance: exactly three finance read Tools at this stage; no smoke, no unauthorized tool discovery/execution, output schemas validated. Tests: SDK and HTTP.

## Architecture, risks, rollback
Do not refactor unrelated legacy HTTP controllers or migrate tables. Keep numeric representation canonical at tool boundary, acknowledge legacy DOUBLE columns. Roll back Tool registration to last approved set if independent read fails; never add write permissions as fallback.
