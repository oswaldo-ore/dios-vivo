# Execution instructions — Dios Vivo only

> **WHATSAPP DEPRECATION:** DV01/WPO below are historical acceptance/evidence only. Future WhatsApp assistant work must follow [the new WhatsApp integration plan](../whatsapp-integration/README.md). This execution document remains for the MCP/finance scope.

Read `AGENTS.md`, `.opencode/skills/create-plan/SKILL.md` for plan changes, `.opencode/skills/execute-plan/SKILL.md` for execution, the current phase, `CONTRACT.md` and only the architecture artifacts required by the task. Reuse DV00 audits and existing test evidence; do not repeat completed audits.

## Project boundary

- Implement and modify only this Dios Vivo Laravel repository.
- Gateway is a separate external service. It may be inspected read-only to confirm endpoint paths, DTOs, response fields, authentication headers and protocol compatibility.
- Never modify Gateway code, documents, database, branch or plan from a Dios Vivo task.
- The separately authorized [joint WhatsApp provider refactor](WHATSAPP_PROVIDER_OWNERSHIP.md) has a Gateway-owned task in the Gateway repository; the Dios Vivo task retains this boundary.
- Treat Gateway's WhatsApp linking, six-digit code, 10-minute challenge, fixed 24-hour session, sender verification, Gemini orchestration and actor assertion issuance as external capabilities assumed to operate per CONTRACT.
- Dios Vivo must implement its own verification of the signed actor assertion and map its canonical `externalSubject` to the existing enabled Laravel user before finance Tools execute.

## Optional mandatory read-only Gateway preflight

Before DV01 implementation, ask the user whether to link `E:\\Oswaldo\\gateway` for read-only inspection if current audited endpoint/DTO evidence is insufficient. Wait for explicit authorization and route confirmation. If authorized, inspect only the exact endpoint, DTO, config and client files needed. Do not scan the whole project. If not authorized, use the retained Gateway audit and contract fixtures; record a specific blocker only if an exact endpoint/response fact is indispensable. Never block unrelated Laravel work or modify Gateway.

## Execution order

1. DV00 — contract and plan alignment; completed audits are reused.
2. DV01 — WhatsApp administration in Dios Vivo: panel, start, QR, status, renew QR, disconnect and reconnect. Nothing else in this section.
3. DV02 — Laravel-side technical MCP principal and actor identity adapter. Gateway's login/link/session is assumed external; implement only verification, subject resolution, replay protection and request-scoped user context needed by the Tools.
4. DV03 — implement and register all five finance Tools, including income/expense persistence in the existing ledger.
5. DV04 — verify the Dios Vivo MCP endpoint and compatibility fixtures for the external Gateway/Gemini client. Do not implement Gemini or Gateway.
6. DV05 — acceptance, regression, security and operational readiness. Owner runs real E2E.

No phase may defer a finance Tool merely because WhatsApp linking is not implemented in Dios Vivo. The trusted identity adapter in DV02 must be complete before any Tool can execute through the normal MCP route. Tests may use synthetic signed assertions and existing enabled users.

## Security and compatibility

- A finance call requires a valid Gateway technical Bearer and a valid signed actor assertion. The technical principal authenticates the service; the assertion identifies the human user. Neither replaces the other.
- Resolve only the canonical subject `dios-vivo:user:<positive users.id>`; reject missing, malformed, non-existent or disabled users. Do not trust caller-supplied user IDs, Gateway internal `sub`, Gemini output or the technical token owner.
- Verify issuer, audience, project/connection, tool/scope, arguments hash, issue/expiry time, signature and `jti`; claim replay atomically in the database. Attach the resolved user to the current request only.
- Keep `books.user_id` required. No null attribution, fallback user, fixed administrator, or global Auth mutation.
- Write Tools must be fully implemented, transactionally persist movement and balance, use durable idempotency and coordinate with directly affected legacy writers. Do not leave them as stubs or synthetic-only use cases.
- Tests use synthetic users, fixed test keys, isolated MySQL and mocked Gateway/Evolution/Gemini/MCP HTTP. Unexpected external requests must fail.
- Never log secrets, Bearers, QR, challenge codes, assertions, phone numbers or full financial descriptions.
- Preserve unrelated HTTP/Blade behavior. Refactor only files directly required by the task.
- No OAuth/Passport, second MCP server, duplicate finance rules, manual tool approval registry or direct Gateway database access.

## Migration and release gates

- Each migration has a narrowly scoped preflight, isolated apply/rollback/reapply test and explicit approval before execution.
- Do not combine WhatsApp integration, actor replay and finance idempotency/money changes into one migration.
- Money conversion requires the documented isolated MySQL precision/reconciliation and concurrency preflight. No silent rounding.
- Live QR, live Gateway calls, production data, merge and deployment require separate explicit authorization.

## Stop and report

If the real Gateway response shape differs from the contract, record the exact mismatch and block only the dependent task. Do not guess or change Gateway. If identity mapping, assertion verification, database schema or financial semantics are uncertain, leave the task unchecked and report the evidence and one concrete next action.
