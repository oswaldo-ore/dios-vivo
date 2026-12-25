# Dios Vivo — WhatsApp and MCP operations

> **WHATSAPP PORTION HISTORICAL.** Do not use this runbook as the active plan for future assistant integration changes. Use [the new WhatsApp integration plan](../whatsapp-integration/README.md). Keep unrelated MCP/finance operational evidence.

> **Credentials:** `GATEWAY_PROJECT_TOKEN` is for outbound project REST calls. Inbound MCP uses the technical and delegated Sanctum PATs defined in [C05–C06](../gateway-delegated-authentication/CONTRACTS.md#c05--mcp-technical-and-delegated-credentials).

This runbook applies to Dios Vivo only. Live checks, production changes and release require separate owner authorization.

Use PHP 8.3 with cURL and GD PNG support on the verified Linux runtime. The Laravel encryption key remains required for other existing encrypted application data; it is not used to retain the new Gateway project REST token.

## Configuration

| Setting | Value |
| --- | --- |
| `GATEWAY_ORIGIN` | Approved lowercase HTTPS origin, e.g. `https://gateway.example.test` (no path, query or trailing slash). With `APP_ENV=local` only, use `http://127.0.0.1:3001` for Gateway published on that local port. |
| `GATEWAY_ALLOWED_HOSTS`, `GATEWAY_ALLOWED_IPS` | Exact comma-separated host and IP pins for HTTPS, verified by the operator. Verify new pins before rotating upstream addresses. Leave them empty for the local literal loopback HTTP origin. |
| `GATEWAY_PROJECT_TOKEN` | Single Bearer token for project REST. Keep it in protected server-side deployment configuration; the centralized client sends it to Gateway. Never commit, log or expose it to the browser. |
| `GATEWAY_LIFECYCLE_PATH` | Private persistent storage shared by all Laravel workers; defaults to `storage/app/gateway-lifecycle`. Requires `flock`, atomic rename, and file and directory `fsync`. Preserve it across deployment and cache clears. |

The `GatewayIntegrationSeeder` initializes only the non-human Sanctum principal; it does not require REST credentials. The integration owns the technical PAT. Rebuild Laravel's configuration cache after deployment configuration changes. Do not package cached configuration or secrets into release artifacts.

The WhatsApp panel is `/admin/gateway/whatsapp`. Its server-side gate admits enabled, non-deleted users with role `1`. Start or resume the project-bound connection without supplying a provider or phone number. Disconnect and reconnect require a recent password confirmation and a separate operation confirmation.

## MCP credentials and rotation

- Issue the service PAT on the persisted `GatewayIntegration` singleton with `mcp:discover` and `mcp:call`. Use the authorized `gateway:mcp-token:issue` command with an explicit future UTC `--expires-at`. Never issue it on a human user or with wildcard abilities.
- Send only the secret portion of the technical PAT in `X-Gateway-MCP-Token`; send the complete delegated user PAT in `Authorization: Bearer`. Never retain either credential in logs, chat, shell history or fixtures.
- Rotate by issuing a replacement, switching the external consumer during the authorized change window, and revoking the old PAT on its specific record. To disable MCP immediately, revoke all PATs owned by the integration. A service PAT authenticates discovery or tool transport; it does not authorize a financial actor.

## Recovery and incident handling

- HTTPS transport uses pinned addresses, no redirects, a two-second connection timeout and six-second total REST timeout. On an uncertain start, use the normal start control to look up the existing project account; an unresolved reservation blocks another create. For disconnect/reconnect, reconcile against status for the same account. If the outcome is still unknown, do not repeat the mutation or remove its pending marker or lock.
- A QR is transient and cannot be recovered from cache or logs. Use the ordinary QR control when the connection state permits it; there is no separate renewal operation.
- MCP is stateless Streamable HTTP on `POST /mcp/dios-vivo` with profile `2025-11-25`. For a lost write response, follow [C06 recovery](../gateway-delegated-authentication/CONTRACTS.md#c06--mcp-methods-errors-and-recovery): retain the execution key and reconcile the outcome without automatically repeating an uncertain write.
- If a result exceeds the Gateway wire budget, `list_movements` returns `result_limit`; retry with a smaller declared page. The category limit likewise returns an explicit error instead of a partial tree.
- During an incident, revoke the relevant PAT, disable outbound panel transport by clearing the approved origin/pins, and keep the application offline until state is verified. Keep only safe diagnostic events and correlation IDs. Do not copy credential values, QR, phone numbers, raw request bodies, SQL bindings or financial descriptions.
- Aggregate `gateway.rest.attempt` by its fixed operation and outcome, and observe duration and `timeout`/`unavailable` rates. Its generated correlation ID is for diagnosis, not a metric label. Tests used fake REST; the native cURL timeout path still needs the owner-run environment check.
- Group `mcp.gateway_authentication_failed` by `code` and `mcp.request_failed` by its JSON-RPC error code. Use `mcp_correlation_id` for diagnosis.
- Group `mcp.tool_failed` by `tool` and `reason`. Watch `idempotency_conflict`, `movement_write_unavailable`, `balance_out_of_range` and `finance_read_unavailable`. A write failure can occur before or during persistence; verify the original receipt and ledger state before retrying. Correlation IDs never identify the actor or serve as metric labels.

## Rollback and reconciliation

1. Quiesce writes and disable the affected integration locally. Revoke the technical PATs, disable outbound Gateway REST through the server configuration, and rebuild the config cache. Keep a protected database checkpoint and a separate backup of the lifecycle directory.
2. Restore the approved Dios Vivo pre-change schema **and data snapshot** into an isolated copy first. MySQL DDL is nontransactional. The money migration refuses a lossy conversion in either direction; if a downgrade would lose cents, keep the snapshot and reconcile before proceeding. Do not run a blind production rollback.
3. Reconcile active `books` totals against the singleton `businesses.saldo_total` using exact decimal arithmetic. Compare counts, verified `books.user_id` attribution, receipt state and pre-existing reconciliation differences. Never overwrite the balance just to make a comparison pass.
4. A database restore can resurrect old PAT records or discard idempotency receipts created after the checkpoint. Revoke resurrected credentials before enabling access, and reconcile outstanding writes against the authoritative ledger. Restore or reconcile local lifecycle markers before enabling WhatsApp mutations. The external Gateway owner handles any corresponding side of the rollback.
5. Keep the integration disabled until the owner approves reactivation. Record local results and the separate owner-run live E2E evidence.

## Owner-run acceptance

After the owner authorizes live checks, use a Gateway version that supports the dual-PAT contract for MCP acceptance:

1. In the WhatsApp panel, an enabled role-1 user can start the project-bound connection, request the ordinary QR and see status after scanning. Disconnect and reconnect require recent password and explicit confirmation.
2. After the schema gate in [DV09](phases/DV09_BULK_MOVEMENTS.md) and separate live authorization, refresh the existing Gateway tool discovery. Verify `register_movements` appears and the separate income and expense tools do not. Using approved test actors and data, confirm a mixed batch once, verify attribution and ordered IDs, then replay the same batch key and check that the ledger and balance do not change again.
3. Record outcomes and correlation IDs. Keep credentials, QR, phone numbers and financial details out of the acceptance record.
