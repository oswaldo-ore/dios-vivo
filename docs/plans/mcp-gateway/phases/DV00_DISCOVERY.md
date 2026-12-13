# DV00 — Evidence-based migration and joint contract discovery
Parent: [README](../README.md). Status: pending. Complexity: medium. Worker: medium for targeted audit; serial until API surfaces known.

## Objective
Confirm PR4 baseline, actual legacy finance/login design, actual Gateway API and choose the least invasive integration contract. Do not modify runtime code.

## Tasks
- [x] **DV00-01 — Inventory PR #4 and preserve evidence.** Depends: none. Scope/read: routes/ai.php, app/Mcp/**, tests/Feature/Mcp/**, Laravel composer.lock, prior D04–D08 plans (reviewed and reconciled), existing upgrade regression. Files allowed: this phase evidence and HISTORY only. Verify existing D04 results are historical, no five finance Tools present. Acceptance: evidence-backed reuse matrix identifying exact paths, existing tests and deviations. Verification: targeted source diff and safe existing Pest only if runtime accessible; distinguish static from runtime. See [reuse evidence](#dv00-01-reuse-evidence).
- [x] **DV00-02 — Request permission to link Gateway local directory.** Depends: DV00-01. Use the mandatory Spanish question in EXECUTION.md; read E:\\Oswaldo\\gateway only upon authorization. No write to Gateway. Inspect REST admin routes, DTO, QR/Evolution instance, webhook verified sender, Gemini tool proposal, MCP client, project/connection persistence and prior F00–F08 acceptance. Acceptance: confirmed endpoints and DTO table or explicit blocker if inaccessible. Verification: read-only code references plus contracts; never infer from plan. Authorized read-only inspection of `E:\Oswaldo\gateway` at `faaef6b`; see the [Gateway contract comparison](../audits/DV00_GATEWAY_CONTRACT.md).
- [x] **DV00-03 — Audit Dios Vivo account/session and finance edges.** Depends: DV00-01. Read actual login/registration routes, User.is_enabled, Sanctum config, user roles in Blade vs HTTP, Business::getBusiness side effects, category/report/book write flows and model schema. Acceptance: precise verified user binding, admin privilege, money behavior and DB constraints. Verification: existing Pest source and targeted isolated tests if available. See the [account and finance audit](../audits/DV00_ACCOUNT_FINANCE.md), including remaining DV00-04 decisions.
- [ ] **DV00-04 — Approve CONTRACT v1.0 and schema budget.** Depends: DV00-02 and DV00-03. Decide exact REST routes/auth, service identity, sender canonicalization, six-digit code, actor assertion/metadata, SDK protocol, lifecycle and admin authorization. Compare with Gateway GW00. Acceptance: no unresolved security-critical assumptions; approved contract, implementation ownership and schema budget documented. [Proposal](../CONTRACT.md) and [migration-specific gates](../references/CONTRACT_SCHEMA_AND_VERIFICATION.md#delivery-1--create-gateway_integrations-dv01-01) ready for review. **Pending:** explicit contract sign-off and separate authorization of the first WhatsApp delivery and its base migration. Later migration approvals belong to their owning phases; do not start DV01 without authorization.

## DV00-01 reuse evidence

The PR #4 snapshot (`bc1e9c40`) and execution baseline (`dc456e9`) have no differences in `routes/ai.php`, `app/Mcp`, `tests`, `composer.lock` or `phpunit.xml`. This verifies that the relevant source and test inventory in the [PR4 audit](../audits/PR4_AUDIT.md) still applies.

| Baseline | Reuse and deviation |
| --- | --- |
| `composer.lock` (`laravel/mcp` v1.4.0); `routes/ai.php` | Reuse the official SDK and the single `/mcp/dios-vivo` route. The current `auth:sanctum` entry point does not establish the delegated financial actor. |
| `app/Mcp/Presentation/Middleware/CorrelateMcpErrors.php` | Reuse correlated, redacted protocol errors. |
| `app/Mcp/Presentation/Servers/McpServer.php`; `app/Mcp/Presentation/Tools/SmokeTestTool.php` | The registry contains only `smoke_test`, a temporary read-only constant response. None of `list_categories`, `get_balance`, `list_movements`, `register_income` or `register_expense` is registered or implemented in this MCP tree. |
| `tests/Feature/Mcp/McpServerTest.php` | Reuse guest rejection, bearer initialize/discovery/call, SDK discovery/call and both correlated error paths. Delegated authorization and finance require separate coverage. |
| Previous D04–D08 plans and original server plan (removed after consolidation) | D04's accepted infrastructure evidence is summarized in HISTORY.md and this audit. The applicable security, finance Tool, acceptance and Gateway requirements were reconciled into the active DV01–DV05 phases and CONTRACT. Superseded token-owner authentication and standalone-MCP/Gateway ordering were not carried forward. |
| [Laravel upgrade history](../../update-laravel/HISTORY.md) | Reuse D02 functional regression coverage; the post-upgrade baseline of 125 tests and 335 assertions is historical. |

Current verification: `php vendor/bin/pest tests/Feature/Mcp/McpServerTest.php` passed **5 tests, 60 assertions**. The test bootstrap enforced the dedicated local testing database and blocked unmatched HTTP requests. The historical Inspector and full regression runs were not repeated. Detailed prior D04 acceptance evidence is retained in HISTORY.md; the superseded source plan files were removed after their current requirements were reconciled.

## DV00-02 Gateway evidence rules

Gateway's new implementation plan has not been executed. Once read-only access is authorized, inventory each relevant interface or behavior with source references and classify it:

| Status | Evidence required |
| --- | --- |
| Implemented | Present in the current code and verified; state whether verification was static or by an isolated test. |
| Documented | Specified in a document or contract; this alone does not establish implementation. |
| Pending | Required by the new Gateway plan and still unimplemented. |
| Obsolete | Part of the previous flow and incompatible with current decisions. |

Use the current Dios Vivo ↔ Gateway contract and product decisions to evaluate the baseline. For each relevant item, record what exists, what can be reused, what needs adaptation, and which project owns the remaining work. Do not restore obsolete flows, adapt Dios Vivo to superseded decisions, or treat proposed contract details as approved v1.0. DV00-02 is read-only discovery; it authorizes no Gateway changes or implementation.

## Risks and rollback
No runtime changes in DV00; rollback only documentary. Preserve existing tests/docs and do not mark Gateway F tasks as complete. Unknown Gateway endpoints or admin authorization are blockers, not excuses to invent APIs.
