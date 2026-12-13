# DV03 — All five finance MCP Tools

Scope: Dios Vivo Laravel only. Implement all five Tools completely in this phase, after DV02 actor resolution. Do not defer write Tools to a later authentication phase.
Objective: expose the existing finance capabilities through the native MCP server, preserving the current ledger and attributing every operation to the verified existing Laravel user.

## Tasks

- [ ] **DV05-01 — Finance application contracts and list_categories.** Tool schema → validated DTO → Action → repository contract → Eloquent repository. Preserve existing category semantics; optional `include_disabled=false`, deterministic root/one-level child order, exclude soft-deleted, maximum 500 total and explicit `result_limit` rather than silent truncation. No legacy HTTP behavior changes.
- [ ] **DV05-02 — get_balance pure read.** Read the selected existing singleton business through a repository. Return decimal string and configured currency. If business is missing or ambiguous, return explicit error; never call a helper that creates a business row during a read. Test zero writes.
- [ ] **DV05-03 — list_movements bounded query.** Preserve category root/leaf and soft-delete semantics; MCP-only defaults and bounds: inclusive date range, default last 30 calendar days in business timezone, max 366 days, page 1–1000 and per_page 1–100; order date DESC then ID DESC. Do not alter legacy HTTP defaults.
- [ ] **DV06-01 — Approve and implement durable write idempotency.** Add the approved `mcp_idempotency_records` schema keyed by business/user/tool/key with canonical payload hash and immutable stored result. One transaction includes receipt, movement and balance. Separate migration and explicit approval; isolated MySQL preflight.
- [ ] **DV06-02 — Shared exact-money write use case.** Use decimal strings/cents and a transaction boundary; lock the designated business balance row before movement/balance mutation. Coordinate only the audited legacy writers that share this balance. Preserve existing HTTP request/response behavior and valid batch semantics. Repositories own Eloquent.
- [ ] **DV06-03 — register_income fully functional.** Validate amount/date/description/category/idempotency key, persist the income in the existing books ledger, update balance and store idempotent result. Set `books.user_id` to the resolved request-scoped Laravel user's ID. Test exact amounts, replay, conflict and rollback.
- [ ] **DV06-04 — register_expense fully functional.** Same guarantees for expense/debit, including current negative-balance behavior. Set `books.user_id` to the resolved user. Test same-key replay, changed-payload conflict, concurrent distinct keys and rollback.
- [ ] **DV06-05 — Register and expose exactly five Tools.** Register `list_categories`, `get_balance`, `list_movements`, `register_income`, `register_expense` in the sole native MCP server; remove temporary `smoke_test` only after the five Tool tests pass. Prove discovery and calls with two synthetic enabled users under one technical service token. All five are complete, not placeholders.

## Financial and compatibility constraints

- `books.user_id` remains NOT NULL with its existing FK/default behavior unless a separate evidence-backed compatibility change is approved. For MCP writes, always explicitly set it to the verified actor's ID; never rely on default `1`.
- Do not use null, fake, fixed administrator, technical-principal owner or Gemini-selected user attribution.
- Keep the existing shared business ledger; no per-user ledger, tenant model or new finance ACL.
- Write Tools must persist to the same authoritative records as the web application. Do not create a separate MCP ledger.
- Preserve category semantics and existing negative-balance behavior unless CONTRACT explicitly changes them.
- Use isolated MySQL for true concurrency, migration and rollback tests. Unit and Feature tests are mandatory; no real WhatsApp/Gateway traffic in automated tests.

## Exit criteria

All five Tools are discoverable and callable through the secured Dios Vivo MCP route. Reads return bounded correct data; writes create real ledger records with exact amounts, correct user attribution, atomic balance updates and durable idempotency. Existing Laravel finance Feature tests remain green.
