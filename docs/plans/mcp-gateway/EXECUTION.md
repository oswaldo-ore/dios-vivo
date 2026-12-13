# Execution instructions — mandatory

Read `AGENTS.md`, `.opencode/skills/create-plan/SKILL.md` for plan changes, `.opencode/skills/execute-plan/SKILL.md` for execution, the current consolidated section and `CONTRACT.md`. Use existing audits; do not repeat completed discovery unless new evidence invalidates it. Only DV00-04 is currently eligible. Do not infer completion from document creation.

## Mandatory Gateway preflight
Before changing runtime code or implementing Section 1, ask the user verbatim:
"¿Deseas vincular el directorio local de Gateway para revisar su implementación, documentación de endpoints, DTOs, configuración de Evolution API, Gemini y cliente MCP? La ruta candidata es E:\\Oswaldo\\gateway. Puedo revisarlo en modo lectura; dime si autorizas y confirma la ruta."

Wait for explicit authorization. Inspect Gateway read-only only. If unavailable, request exported files and block dependent implementation. No Gateway modifications without separate authorization.

## Execution order
1. DV00-04 contract/schema/manager approval.
2. Section 1: WhatsApp administration and technical integration (DV01 + DV02-01/02/03).
3. Section 2: read Tools and Gemini fixtures (DV05-01/02/03 + DV02-05).
4. Section 3: isolated financial writes (DV06-01/02/03/04).
5. **Section 4 LAST:** user linking/session (DV03), signed actor (DV04), guarded read/write registration (DV05-04, DV06-05).
6. Section 5: joint acceptance and operations (DV07/DV08).

Do not start Section 4 early because of cross-references in the original task IDs. Its work is intentionally gated until Sections 1–3 are accepted. Before then, use synthetic identities only and fail closed for real financial calls.

## Safety
- Documentation publication does not authorize implementation, migrations, live WhatsApp, production data, merge or deployment.
- Obtain explicit approval for each exact schema migration, owner, preflight and rollback.
- Preserve existing HTTP/Blade behavior; no broad refactor. Reuse completed audit evidence.
- Keep Gateway service identity distinct from end-user identity. Never trust Gemini, caller input or the technical token owner to select the financial actor.
- No duplicate finance logic/ACL in Gateway, manual tool approval catalog, second MCP server, OAuth/Passport or new roles without separate approval.
- Tests use synthetic data, isolated DBs and mocked external services; block unexpected outbound traffic.
- Never log or place real secrets, QR, challenge codes, assertions, PII or finance descriptions in plans or agent context.
- Money concurrency and signed actor authentication require real isolated MySQL concurrency evidence and independent review.
- Keep repository docs in English; user-facing explanation may be Spanish.

## Verification gates
- Section 1: server-side manager gate, encrypted service credentials, SSRF-safe Gateway client, QR/status and lifecycle tests, technical MCP credential separation.
- Section 2: pure read behavior, bounded queries, SDK schemas and synthetic Gemini fixtures.
- Section 3: exact decimal, idempotency, atomicity, legacy writer coordination and real isolated MySQL concurrency.
- Section 4: 10-minute link/code, five attempts, signed callback, fixed 24-hour session, externalSubject, jti replay prevention, per-request actor isolation and guarded five-tool catalog.
- Section 5: cross-project fixture parity, full Pest regression, user-run live E2E only with separate authorization, rollback and release approval.

## Stop and report
On missing approval, uncertain manager privilege, Gateway contract mismatch, unexpected schema, failed test or missing evidence: leave the task unchecked and record the blocker plus next action. Never silently broaden scope or claim an unexecuted check passed.
