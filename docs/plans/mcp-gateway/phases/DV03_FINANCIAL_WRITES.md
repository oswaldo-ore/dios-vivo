# DV03 — Financial write Actions and MCP Tools (isolated)

Parent: [Roadmap](../README.md). Status: pending. Depends on DV02 read/Gemini fixtures and separate schema approval. Complexity: high; serial around shared ledger writes.

## Objective
Implement income and expense use cases with exact money handling, atomic persistence and durable idempotency. All development uses synthetic identities and isolated MySQL. Nothing is enabled for real WhatsApp users in this section.

## Tasks
- [ ] **DV06-01 — Approve idempotency schema and transaction port.** Depends DV02-05 and explicit approval of the exact migration. Scope unique `(business_id,user_id,tool_name,key)`, canonical payload hash and stored result. One transaction covers receipt, movement, balance and result; serialize distinct-key writes with the shared balance lock. Rehearse migration and rollback in isolated MySQL.
- [ ] **DV06-02 — Shared Application write use case.** Depends DV06-01. Reuse the approved exact-money budget and directly affected writer list. Coordinate legacy HTTP and MCP on the same balance row lock. Preserve legacy response and batch semantics; use transaction rollback on partial failure. Actor comes only from synthetic request-scoped test context. Repositories own Eloquent.
- [ ] **DV06-03 — register_income Tool.** Depends DV06-02. Decimal-string amount, date, description, category and idempotency key; no actor IDs. Preserve ledger rules and exact cents. Test synthetic attribution, same-result replay, changed-payload conflict and rollback.
- [ ] **DV06-04 — register_expense Tool.** Depends DV06-03. Same contract; preserve negative-balance legacy behavior. Test correct debit, concurrent distinct writes and no duplicate effect.

## Not in this section
Do not implement end-user authentication, signed actor assertion, replay guard, final normal-route registration, Gateway confirmation runtime or live WhatsApp finance operations. Do not expose write Tools on the normal route. The later authentication section owns DV06-05.

## Exit criteria
Both write Tools and shared Action pass isolated Unit/Feature tests and real isolated MySQL concurrency tests with synthetic actors; legacy HTTP writers remain compatible; migration and rollback evidence is approved. Tools remain unavailable to real users.
