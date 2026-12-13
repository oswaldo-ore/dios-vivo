# DV04 — Dios Vivo MCP compatibility with external Gateway/Gemini

Scope: Dios Vivo Laravel only. Gateway and Gemini runtime are external and are not implemented or modified in this repository.
Objective: ensure the completed Dios Vivo MCP endpoint, technical credential and five Tools can be consumed by the already-running Gateway MCP client/Gemini workflow.

## Tasks

- [ ] **DV02-05 — Freeze MCP compatibility fixtures.** Record synthetic initialize, tools/list, tools/call, arguments, results, structured errors and actor metadata vectors. Use the installed Laravel MCP SDK and the contract's negotiated protocol profile. No Gemini runtime implementation.
- [ ] **DV07-01 — Verify the canonical endpoint and discovery.** Confirm stateless Streamable HTTP `/mcp/dios-vivo`, initialize negotiation, protocol header, tools/list and exactly the five finance Tools. No temporary smoke_test or extra tools.
- [ ] **DV07-04 — Verify external client interoperability from Dios Vivo's side.** Use the audited Gateway client behavior and shared fixtures to verify Bearer, `_meta["gateway/actor-assertion"]`, canonical arguments hash, tool scopes, response envelope, errors, correlation ID and timeout behavior. Gateway code is not changed. If actual Gateway differs, record a precise contract mismatch and stop only the dependent integration acceptance.
- [ ] **DV07-02 — Verify authenticated actor lifecycle at the boundary.** Using synthetic fixtures that represent Gateway as already authenticated, verify enabled/disabled user, expired assertion, replay, sender/session revocation reflected by assertion validity, and per-request actor isolation. Do not implement Gateway challenge/code/session in Dios Vivo.
- [ ] **DV07-03 — Verify finance end-to-end within isolated Laravel tests.** Exercise three reads and two writes through the real MCP HTTP route with synthetic signed actors and isolated MySQL; verify correct user attribution, idempotency, concurrency and rollback.

## Exclusions

No Gemini API/model calls, conversation memory, WhatsApp webhook, sender link, challenge/code UI, 10-minute challenge storage, 24-hour session storage, Gateway code/plan changes, Gateway DB access, or second MCP server.

## Exit criteria

The Dios Vivo MCP endpoint and five Tools pass protocol and external-client compatibility fixtures. The Gateway/Gemini implementation remains external. No production Gateway traffic or live WhatsApp test is required for automated acceptance.
