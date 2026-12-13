# DV00 — Discovery and contract closure

Status: documentation alignment based on completed audits. No new repository audit is required.
Scope: Dios Vivo only. Gateway is an external dependency and was inspected read-only in DV00-02.

## Tasks

- [x] **DV00-01 — Inventory PR #4 and preserve evidence.** Completed. The PR #4 source/test inventory was verified against the implementation baseline; the MCP server then exposed only the temporary `smoke_test`. The isolated MCP Feature suite passed 5 tests / 60 assertions. See [PR4 audit](../audits/PR4_AUDIT.md) and [reuse evidence](#dv00-01-reuse-evidence).
- [x] **DV00-02 — Read-only Gateway contract audit.** Completed against Gateway branch `docs/dios-vivo-auth-link-code`, baseline `faaef6b`. REST administration, Evolution lifecycle, webhook, Gemini proposal and MCP client were inventoried. This evidence is reference only; no Gateway implementation or test was changed/run. See [Gateway audit](../audits/DV00_GATEWAY_CONTRACT.md).
- [x] **DV00-03 — Dios Vivo account and finance audit.** Completed. Existing web login, user enablement, role checks, shared ledger, mandatory `books.user_id`, floating-point money and affected legacy writers were inspected. Existing isolated Auth/Finance/Reports Feature suites passed 44 tests / 122 assertions. See [account/finance audit](../audits/DV00_ACCOUNT_FINANCE.md).
- [x] **DV00-04 — Confirm functional scope and align CONTRACT v1.0.** Completed by the owner's explicit scope confirmations and this plan update. No further design decision or audit is required. Contract now separates WhatsApp administration, the minimum Laravel actor adapter, all five fully functional finance Tools, MCP compatibility and final acceptance. Gateway authentication/link/code/session/Gemini remain external responsibilities. Per-migration approval remains a delivery control, not a blocker to contract closure.

## Confirmed scope

1. Dios Vivo WhatsApp administration is limited to: panel, start connection, display QR, query connection status, renew QR, disconnect and reconnect.
2. After WhatsApp, Dios Vivo implements the minimum technical identity boundary required to receive Gateway's already-verified actor assertion, verify it and resolve `externalSubject` to an existing enabled Laravel user.
3. After identity resolution, Dios Vivo implements all five Tools fully: `list_categories`, `get_balance`, `list_movements`, `register_income`, `register_expense`.
4. After the Tools, Dios Vivo verifies MCP protocol/catalog/compatibility for the external Gateway/Gemini client. Gemini orchestration itself is not implemented in this repository.
5. Gateway owns WhatsApp user linking, challenge/code, 10-minute expiry, fixed 24-hour session, sender verification and assertion issuance. These are not Dios Vivo implementation tasks.
6. `books.user_id` remains non-nullable and receives the resolved existing Laravel user's ID. No null attribution, fake user or technical-principal attribution.

## DV00-01 reuse evidence

PR #4 source/test inventory remains the basis recorded in [PR4_AUDIT.md](../audits/PR4_AUDIT.md). Accepted D04 infrastructure and test evidence remains summarized in [HISTORY.md](../HISTORY.md). The superseded standalone D04–D08 plan documents were removed after their current requirements were reconciled; do not restore them.

## Exit criteria

The scope and contract are aligned with the owner's confirmed decisions. DV00 is closed. No new audit, additional approval meeting or schema-wide approval is required before DV01 planning/execution. Individual schema migrations still require the narrow preflight and approval stated in EXECUTION.md.
