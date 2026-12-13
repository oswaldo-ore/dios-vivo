# DV02 — Read-only finance Tools and Gemini consumption contract

Parent: [Roadmap](../README.md). Status: pending. Depends on DV01 technical MCP configuration. Complexity: medium.

## Objective
Implement and verify the three read-only finance Tools and freeze a shared synthetic contract for Gateway/Gemini consumption. This is local Dios Vivo work; it does not implement Gateway Gemini runtime.

## Tasks
- [ ] **DV05-01 — Finance interfaces and list_categories.** Depends DV01 technical MCP connection. Tool → DTO → Action → repository contract → infrastructure adapter. Reuse existing category behavior; optional `include_disabled=false`, deterministic one-level tree, exclude soft-deleted, max 500 with explicit result-limit error. No legacy HTTP behavior changes.
- [ ] **DV05-02 — get_balance pure read.** Depends DV05-01. Read the existing singleton business through a repository; no user/business selector. Return decimal string and existing currency. Never call a helper that creates a business row during a read. Test empty/uninitialized and populated state; assert zero writes.
- [ ] **DV05-03 — list_movements bounded query.** Depends DV05-01. Preserve category root/leaf, soft-delete and date/ID ordering behavior; apply MCP-only pagination and date limits/defaults from CONTRACT. Do not alter legacy HTTP defaults. Test paging, filters, boundaries and read-only behavior.
- [ ] **DV02-05 — Gemini/catalog consumption fixtures.** Depends DV05-01–03. Publish synthetic catalog, argument, result and error vectors. Verify native SDK discovery, structured proposal validation, fake query/result, correlation, timeout and safe retry. No Gemini runtime clone, model-chosen credentials, or real WhatsApp traffic. Gateway owns Gemini implementation under its separately approved plan.

## Security boundary
These Tools can be unit-tested and invoked through SDK testing helpers with synthetic users. Do not register/expose them for real user finance calls yet; the normal MCP route must fail closed without the final verified actor. No identity supplied by Gemini, no direct database access from Gateway and no duplicate finance rules.

## Exit criteria
Three read Actions/Tools and shared fixtures pass isolated Unit/Feature tests; legacy HTTP regression remains unchanged; no normal-route financial exposure before the final authentication section.
