# Execution instructions — Dios Vivo only

> **WHATSAPP DEPRECATION:** DV01/WPO below are historical acceptance/evidence only. Future WhatsApp assistant work must follow [the new WhatsApp integration plan](../whatsapp-integration/README.md). This execution document remains for the MCP/finance scope.

Read `AGENTS.md`, `.opencode/skills/create-plan/SKILL.md` for plan changes, `.opencode/skills/execute-plan/SKILL.md` for execution, the current authorized task and only the architecture artifacts it requires. Reuse DV00 audits and existing test evidence; do not repeat completed audits.

[Delegated C05](../gateway-delegated-authentication/CONTRACTS.md#c05--mcp-technical-and-delegated-credentials) and [C06](../gateway-delegated-authentication/CONTRACTS.md#c06--mcp-methods-errors-and-recovery) supersede the MCP HMAC actor assertion and replay instructions in the retained [CONTRACT](CONTRACT.md), [RUNBOOK](RUNBOOK.md) and [schema and verification notes](references/CONTRACT_SCHEMA_AND_VERIFICATION.md). Treat their assertion configuration, fresh assertion/JTI recovery, `mcp.actor_assertion_failed` telemetry and replay schema/test requirements as historical only. Do not restore these mechanisms. Keep the historical migration unchanged and preserve durable write idempotency.

## Project boundary

- Implement and modify only this Dios Vivo Laravel repository.
- Gateway is a separate external service. It may be inspected read-only to confirm endpoint paths, DTOs, response fields, authentication headers and protocol compatibility.
- Never modify Gateway code, documents, database, branch or plan from a Dios Vivo task.
- The separately authorized [joint WhatsApp provider refactor](WHATSAPP_PROVIDER_OWNERSHIP.md) has a Gateway-owned task in the Gateway repository; the Dios Vivo task retains this boundary.
- Gateway owns WhatsApp sender verification, channel session handling and Gemini orchestration. For current login and credential handoff, follow the [delegated authentication plan](../gateway-delegated-authentication/README.md).
- Dios Vivo validates both credentials before SDK dispatch and supplies the verified user on the current request only.

## Historical pre-DV01 read-only Gateway preflight

The original DV01 preflight called for explicit authorization and route confirmation before linking `E:\\Oswaldo\\gateway` for read-only inspection if audited endpoint/DTO evidence was insufficient. It limited inspection to the necessary endpoint, DTO, config and client files. Without authorization, it used the retained audit and contract fixtures and blocked only work that depended on a missing endpoint or response detail. This records the original procedure, not a current preflight requirement.

## Historical delivery order

1. DV00 — contract and plan alignment; completed audits are reused.
2. DV01 — WhatsApp administration in Dios Vivo: panel, start, QR, status, renew QR, disconnect and reconnect. Nothing else in this section.
3. DV02 — original Laravel-side technical MCP principal and signed actor adapter, now superseded.
4. DV03 — original five-tool delivery, including income and expense persistence in the existing ledger.
5. DV04 — verify the Dios Vivo MCP endpoint and compatibility fixtures for the external Gateway/Gemini client. Do not implement Gemini or Gateway.
6. DV05 — acceptance, regression, security and operational readiness. Owner runs real E2E.

Current work follows its owning plan, not this historical order. The current canonical catalog has six Tools: `list_categories`, `create_category`, `get_balance`, `list_movements`, `register_income`, and `register_expense`.

## Security and compatibility

- Require both PATs for every MCP RPC: the project-bound technical credential in `X-Gateway-MCP-Token` and the complete delegated user PAT in `Authorization: Bearer`. Check technical method ability and delegated token purpose, ability, expiry and owner eligibility as specified in C05.
- Only the directly validated delegated user can be the request's financial actor. Never trust caller-supplied user IDs, Gemini output, a session cookie or the technical token owner.
- Keep `books.user_id` required. No null attribution, fallback user, fixed administrator, or global Auth mutation.
- Income and expense Tools must transactionally persist the movement and balance update, use durable idempotency, and coordinate with directly affected legacy ledger writers. `create_category` must durably persist the subcategory with idempotency, without creating a movement or changing the balance. None of these Tools may be a stub or synthetic-only use case.
- Tests use synthetic users and PATs, isolated MySQL and mocked Gateway/Evolution/Gemini/MCP HTTP. Unexpected external requests must fail.
- Never log secrets, PATs, QR codes, challenge codes, phone numbers or full financial descriptions.
- Preserve unrelated HTTP/Blade behavior. Refactor only files directly required by the task.
- No OAuth/Passport, second MCP server, duplicate finance rules, manual tool approval registry or direct Gateway database access.

## Migration and release gates

- Each migration has a narrowly scoped preflight, isolated apply/rollback/reapply test and explicit approval before execution.
- Scope WhatsApp integration and finance idempotency/money changes to separate migrations.
- Money conversion requires the documented isolated MySQL precision/reconciliation and concurrency preflight. No silent rounding.
- Live QR, live Gateway calls, production data, merge and deployment require separate explicit authorization.

## Stop and report

If the real Gateway response shape differs from the current contract, record the exact mismatch and block only the dependent task. Do not guess or change Gateway. If credential validation, database schema or financial semantics are uncertain, leave the task unchecked and report the evidence and one concrete next action.
