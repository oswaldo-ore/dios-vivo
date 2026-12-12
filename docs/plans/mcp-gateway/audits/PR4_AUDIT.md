# Audit — PR #4 MCP baseline versus target integration

Source: https://github.com/oswaldo-ore/dios-vivo/pull/4/changes
Snapshot: feature/mcp bc1e9c40c94b0dc691783c9477542b269e27ef50, 12 Dec 2026.
Method: static connector inspection of PR metadata, changed-file list, patch, relevant files and existing D04–D08 plans. **No current-turn test execution**.

## Observed implementation
- PR #4: open, main ← feature/mcp, one commit, 15 changed paths, 906 additions and 121 deletions at inspection.
- routes/ai.php exposes official Mcp::web('/mcp/dios-vivo', McpServer::class) with auth:sanctum and CorrelateMcpErrors.
- app/Mcp/Presentation/Servers/McpServer.php registers **only SmokeTestTool**.
- SmokeTestTool is read-only with constant output; no financial data/action code is delivered by PR #4.
- MCP feature tests exercise guest rejection, bearer initialize/tools/list/tools/call, SDK tool helper and correlated redaction. D04 history reports 5 tests/60 assertions and Inspector 2.13.0 at the previous execution; not independently rerun.
- The completed upgrade baseline reported Laravel 13.46.0, PHP 8.3.37, Pest 4.7.8, 125 regression tests and 335 assertions. Historical evidence only.
- Old D05–D07 and D08 are pending; D08 contains four generic Gateway tasks, no 24h user login, admin QR lifecycle or delegated actor protocol.

## Findings
| ID | Severity | Status | Finding / impact | Owning phase |
| --- | --- | --- | --- | --- |
| A01 | Critical | Confirmed plan gap | Old D05 derives finance actor from Sanctum token owner; one shared Gateway token would attribute every user to integration user. Need service identity + independently verified per-user grant. | DV01, DV04 |
| A02 | High | Confirmed gap | No WhatsApp personal account linking, fixed 24h login session or revocation documented in old MCP phases. | DV03 |
| A03 | High | Confirmed gap | D08 generic tasks omit administrative Gateway/Evolution QR connection and two-direction service credentials. | DV02 |
| A04 | High | Confirmed plan gap | No Gateway contract verified; URL/path, REST DTO, webhook/auth provider, config and MCP client APIs must be inspected locally. | DV00/GW00 |
| A05 | High | Confirmed planned change | No financial Tools in PR; existing D06 work is reusable as reference, but actor is now delegated, not token user. | DV05, DV06 |
| A06 | High | Risk | Legacy Business::getBusiness creates a row, conflicting with read-only get_balance. Resolve without HTTP behavior change. | DV05 |
| A07 | Medium | Confirmed plan inconsistency | D06 omitted-date default can exceed 366-day max. Pick bounded MCP default and retain legacy HTTP contract. | DV05 |
| A08 | High | Risk | Same-key idempotency does not protect balance updates from concurrent distinct-key writes. Require locking/atomic increment and real concurrency test. | DV06 |
| A09 | High | Risk | Existing Blade role checks are not proof of server-side admin authorization; all active users may write finance, but only an approved administrator must manage integration tokens and QR. | DV01, DV02 |
| A10 | Medium | Unknown | SDK protocol version, Sanctum service identity/abilities and custom delegated-header handling need runtime/client verification. | DV00, DV04, DV07 |
| A11 | Medium | Confirmed | D04 historical tests use 2025-11-25; old D07 proposes 2026-07-28 negotiation. Resolve using installed SDK source and actual client. | DV00, DV07 |
| A12 | High | Risk | Concurrent users using one technical MCP connection may share accidentally cached actor/session context if not resolved per request. | DV04, DV07 |

## Reuse and retirement decision
**Keep as code:** official Laravel MCP SDK, single server and route, metadata, middleware correlation/redaction, SDK/Pest tests, Sanctum infrastructure, existing finance business behaviors and existing HTTP regressions.
**Change after authorization:** middleware/guard for integration identity and delegated actor; test token owner assumptions; actual tools; admin controller/UI, linking/grants schema, idempotency/balance transaction path.
**Retire when complete:** temporary smoke_test and obsolete auth expectations in D04 tests; former executable D05–D08 plan.
**Archive verbatim:** old D04–D08 and MCP_SERVER_PLAN under legacy/; preserve their source IDs and original acceptance evidence.
**No broad refactor:** legacy batch behavior remains unchanged unless a separately approved correction is necessary.

## Unverified boundaries
Gateway files, live Evolution provider API, web login route behavior, infrastructure addresses/hostnames and exact administrator authorization are NOT proven by this GitHub PR. No live connection or code-level PHP tests were performed in this audit.

## Next action
Start DV00: ask user about read-only Gateway directory link, trace actual admin/Gemini/MCP endpoints, compare against CONTRACT.md and approve minimal schema/identity strategy.
