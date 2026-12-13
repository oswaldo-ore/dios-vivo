# DV05 — Final acceptance and operations

Scope: Dios Vivo Laravel. Cross-project checks are contract verification only; do not modify Gateway.
Objective: prove the completed Dios Vivo implementation is regression-safe, secure and ready for owner-run E2E.

## Tasks

- [ ] **DV07-05 — Full Laravel regression and security review.** Run the full PHP 8.3 / Laravel 13 Pest suite, migration checks, MCP tests, dependency checks and targeted review of manager authorization, technical PAT, signed actor, replay protection, request isolation and ledger concurrency. Record exact commands, counts and limitations.
- [ ] **DV07-06 — Owner-run live E2E.** The user performs real WhatsApp QR/Evolution/Gateway/Gemini tests after separate explicit authorization. Agent does not run or self-certify live E2E.
- [ ] **DV08-01 — Dios Vivo operational runbook.** Document only Laravel-owned configuration, Gateway endpoint/credential placeholders, MCP endpoint, token/key rotation references, QR recovery behavior, safe logs, timeouts and failure reconciliation. Do not document Gateway implementation internals as Dios Vivo procedures.
- [ ] **DV08-02 — Monitoring and incident controls.** Safe metrics for Gateway REST availability, MCP auth failures, assertion expiry/replay, tool failures, idempotency conflicts and balance transaction failures. No secrets, QR, codes, phone numbers or finance descriptions in logs.
- [ ] **DV08-03 — Laravel compatibility and rollback rehearsal.** Disable local integration/Tools, revoke Dios Vivo-issued service credentials, restore schema snapshot and reconcile ledger. Do not perform Gateway rollback; record external dependency action as an operator handoff.
- [ ] **DV08-04 — Release authorization.** Present exact diff, migration evidence, test evidence and residual risks. Merge/deploy only after explicit owner approval.

## Exit criteria

All Dios Vivo Unit/Feature and regression evidence is recorded; owner-run E2E evidence is supplied separately; rollback and operational procedures are verified; release remains disabled until owner authorization.
