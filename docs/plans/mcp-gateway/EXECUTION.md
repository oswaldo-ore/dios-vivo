# Execution instructions — mandatory

Read AGENTS.md, .opencode/skills/create-plan/SKILL.md for design changes, .opencode/skills/execute-plan/SKILL.md for execution, the current phase and CONTRACT.md. Audit uncertain edges with .opencode/skills/audit/SKILL.md, review relevant diffs with .opencode/skills/review/SKILL.md. Only DV00 starts eligible. Do not infer completion from this document's creation.

## Mandatory question before implementation
**Before changing any runtime code or implementing the first integration task, ASK the user verbatim:**
"¿Deseas vincular el directorio local de Gateway para revisar su implementación, documentación de endpoints, DTOs, configuración de Evolution API, Gemini y cliente MCP? La ruta candidata es E:\\Oswaldo\\gateway. Puedo revisarlo en modo lectura; dime si autorizas y confirma la ruta."

Wait for explicit user answer. If authorized, inspect Gateway **read-only**, inventory real routes/contracts/models/connection configuration, and write a diff of observed vs proposed CONTRACT.md. If the environment cannot access the local directory, ask the user to attach/export the relevant files or provide the separate repo; do not pretend inspection occurred. If declined, document GW00 contract as unverified and block implementation that depends on it. **No modification to Gateway without separate authorization.**

## Project-specific safety
- Documentation publication does NOT authorize DV implementation, other-repo changes, use of live WhatsApp, real passwords/phone numbers, remote deployments or schema migration.
- Before changing a contract or adding a schema, review and obtain approval for exact migration, ownership and rollback. Especially integration service identity, WhatsApp bindings, URL/code challenges, fixed 24h Gateway session policy and idempotency table.
- Every task: document dependencies, exact touched paths, tests and evidence; only check completed tasks on passing acceptance; append to owning HISTORY.md.
- No duplicate finance logic or permission tables in Gateway; no manual tool approval catalog, no duplicate MCP server, no OAuth/Passport/roles without additional approval.
- No code change for documentation-only planning; when implementation is authorized, preserve legacy HTTP/Blade behavior and run mapped regressions.
- Never put real secrets/QR/challenge codes/actor assertions in plans, logs, prompts or agent context. Rotate exposed secrets.
- Independent reviews and true concurrency tests required for money and signed actor-assertion authentication changes. Simulated concurrency is insufficient.
- Keep project docs in English as required by AGENTS.md; user-facing explanation may be in Spanish.

## Verification gates
1. DV00 confirms actual Gateway APIs, existing Dios Vivo user/login model, schema and prior PR4 baseline. Contract v1 approved before DV01/DV02/DV03.
2. DV01 proves service identity/technical auth distinct from web user and scoped token.
3. DV03 proves link + code with a 10-minute challenge expiry, HMAC callback, 24h fixed Gateway session expiry, account binding, cross-sender and revocation.
4. DV04 proves per-call signed actor assertion verification, externalSubject mapping and request-scoped actor isolation for concurrent tool calls.
5. DV06 proves idempotency + distinct-key serialized balance update under real MySQL concurrency.
6. DV07 verifies protocol and complete regression with isolated data; live WhatsApp QR scan separately authorized.
7. DV08 deployment, production secrets, migration and release require explicit approval after DV07.

## Stop and report
On missing contract, inability to read Gateway, uncertain user privilege to manage integrations, unexpected schema requirement, failed test, disagreement between existing behavior and contract, or missing authorization: leave relevant task unchecked, record finding/blocker and proposed next action. Never silently broaden scope.
