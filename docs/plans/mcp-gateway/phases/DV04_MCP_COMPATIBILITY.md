# DV04 — Dios Vivo MCP compatibility with external Gateway/Gemini

Scope: Dios Vivo Laravel only. Gateway and Gemini runtime are external and are not implemented or modified in this repository.
Objective: ensure the completed Dios Vivo MCP endpoint, technical credential and five Tools can be consumed by the already-running Gateway MCP client/Gemini workflow.

## Tasks

- [x] **DV02-05 — Freeze MCP compatibility fixtures.** Node-signed synthetic exchange vectors are frozen and pass through the actual Laravel MCP v1.4.0 HTTP route.
- [x] **DV07-01 — Verify the canonical endpoint and discovery.** `2025-11-25` initialize/initialized/tools/list pass with the expected headers and exactly five tools. No session ID is issued; GET and DELETE return 405.
- [x] **DV07-04 — Verify external client interoperability from Dios Vivo's side.** The audited Bearer grammar, schema restrictions, actor metadata, scopes, signatures, normalized errors and byte limits were verified locally. The actual Gateway issuer claim mismatch still blocks external integration acceptance.
- [x] **DV07-02 — Verify authenticated actor lifecycle at the boundary.** Signed active actors dispatch; invalid, replayed, disabled, deleted and expired actors fail closed. A session ending before the 60-second cap expires the assertion early. Overlapping requests retain separate actors.
- [x] **DV07-03 — Verify finance end-to-end within isolated Laravel tests.** All five tools were exercised via the canonical route, including exact money, two user attributions, replay/idempotency, rollback on receipt failure and simultaneous signed HTTP writes.

## Verification

- `tests/Fixtures/Mcp/gateway-2025-11-25.json` and `tests/Feature/Mcp/GatewayProtocolFixtureTest.php` pin ordered exchanges, the headers, stateless transport, the unprefixed Sanctum secret, independent canonical hash/HMAC vectors, five-tool schema and safe errors. Native MySQL passed the fixture suite (3 tests / 415 assertions).
- Read-only Gateway `streamable-http-mcp-client.ts:26–38,144–156` accepts an unprefixed Bearer and limits each response to 256 KiB. Sanctum finds the same persisted PAT by hashing its secret without the `id|` display prefix. `mcp-tool-schema.ts:28–46` rejects `pattern`; the catalog no longer emits it, and server validation still enforces the original formats. Files: `GetBalanceTool.php` and `MovementWriteInput.php`.
- `GatewayMcpReadResult.php` avoids a duplicate text copy of large structured reads and emits explicit `result_limit` when the complete result cannot fit; the movement repository also avoids materializing an individually oversized legacy description. The offline Linux movement suite passed **8 tests / 104 assertions**, including the actual SDK wire budget with synthetic UTF-8 data. Tool-level errors carry `_meta.correlation_id`.
- Gateway uses an 8-second default deadline and does not automatically replay a dispatched write (`streamable-http-mcp-client.ts:26–38,136–140,175–195`). Dios Vivo's canonical fixtures verify that an ambiguous or lost response can be reconciled with the same key/payload and a fresh assertion, returning the original receipt without a second movement. No live timeout or external service was invoked.
- Native isolated protocol/catalog/actor rerun (`GatewayProtocolFixtureTest.php`, `FinanceMcpCatalogTest.php`, `GatewayActorHttpTest.php`) passed **26 tests / 738 assertions**, including the signed HTTP rollback case. `DV06_WRITE_CONCURRENCY=1 FinanceWriteConcurrencyTest.php` passed **3 tests / 37 assertions** with two real HTTP kernels in independent processes, including MCP-versus-web.

## External parity blocker

Read-only `hmac-mcp-actor-assertion.ts:19–25` omits the required signed `externalSubject` and `jti`. Dios Vivo rejects that envelope by design. The Gateway owner must ship the agreed claims and rerun the fixture/E2E from the external client before live acceptance. Gateway, Gemini and their data were not changed or contacted.

## Exclusions

No Gemini API/model calls, conversation memory, WhatsApp webhook, sender link, challenge/code UI, 10-minute challenge storage, 24-hour session storage, Gateway code/plan changes, Gateway DB access, or second MCP server.

## Exit criteria

The Dios Vivo MCP endpoint and five Tools pass protocol and external-client compatibility fixtures. The Gateway/Gemini implementation remains external. No production Gateway traffic or live WhatsApp test is required for automated acceptance.

**Local fixtures accepted.** The external parity blocker follows into DV05; independent local acceptance and operations work may proceed.
