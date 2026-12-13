# Dios Vivo — WhatsApp and MCP operations

> **REST authentication supersession:** The `GATEWAY_PROJECT_KEY` / `GATEWAY_ADMIN_BEARER` values and encrypted admin Bearer storage described in older runbook revisions are obsolete for the new integration. Use the [Gateway ↔ Dios Vivo project integration plan](../gateway-project-integration/README.md): one `GATEWAY_PROJECT_TOKEN` in Dios Vivo's centralized REST client, stored hash-only by Gateway and never recoverably stored by Gateway. Do not seed or decrypt an old Gateway admin Bearer for new integration work. The HMAC and Sanctum configuration below remains separate and in force.

This runbook applies to Dios Vivo only. Live checks, production changes and release require separate owner authorization.

Use PHP 8.3 with cURL and GD PNG support on the verified Linux runtime. The Laravel encryption key remains required for other existing encrypted application data; it is not used to retain the new Gateway project REST token.

## Configuration

| Setting | Value |
| --- | --- |
| `GATEWAY_ORIGIN` | Approved lowercase HTTPS origin, e.g. `https://gateway.example.test` (no path, query or trailing slash). With `APP_ENV=local` only, use `http://127.0.0.1:3001` for Gateway published on that local port. |
| `GATEWAY_ALLOWED_HOSTS`, `GATEWAY_ALLOWED_IPS` | Exact comma-separated host and IP pins for HTTPS, verified by the operator. Verify new pins before rotating upstream addresses. Leave them empty for the local literal loopback HTTP origin. |
| `GATEWAY_ORIGIN`, `GATEWAY_PROJECT_TOKEN` | Current project REST client configuration. Keep the single token in protected server-side deployment configuration, inject it into the centralized client as Bearer, and never commit, log or expose it to the browser; Gateway stores only its hash. Do not use the former project key/admin bearer fields. |
| `GATEWAY_LIFECYCLE_PATH` | Private persistent storage shared by all Laravel workers; defaults to `storage/app/gateway-lifecycle`. Requires `flock`, atomic rename, and file and directory `fsync`. Preserve it across deployment and cache clears. |
| `GATEWAY_MCP_AUDIENCE` | Canonical Dios Vivo HTTPS URL, e.g. `https://dios-vivo.example.test/mcp/dios-vivo`. |
| `GATEWAY_MCP_CONNECTION_ID` | Agreed external MCP connection ID, distinct from the WhatsApp channel account ID. |
| `GATEWAY_MCP_ASSERTION_KEY` | Existing HMAC actor-signing key: 32 random bytes encoded as unpadded base64url, supplied as a protected deployment secret. Keep separate from the project REST token and Sanctum PAT. |

The former seeder instructions for `GATEWAY_PROJECT_KEY` / `GATEWAY_ADMIN_BEARER` are historical and must not be used for the new REST integration. During DV-04, adapt the existing `GatewayIntegrationSeeder` only as needed to initialize the non-human Sanctum principal without old REST-auth fields; retain the model as the PAT owner and replay parent. Rebuild Laravel's configuration cache after deployment configuration changes. Do not package cached configuration or secrets into release artifacts.

The WhatsApp panel is `/admin/gateway/whatsapp`. Its server-side gate admits enabled, non-deleted users with role `1`. Select Evolution and enter the WhatsApp number to start the connection. Disconnect and reconnect require a recent password confirmation and a separate operation confirmation.

## MCP credentials and rotation

- Issue the service PAT on the persisted `GatewayIntegration` singleton with `mcp:discover` and `mcp:call`; use a bounded explicit expiry. Never issue it on a human user or with wildcard abilities. Use `GatewayIntegration::createToken()` through an authorized operator workflow.
- Sanctum returns `id|secret`; provide **only the part after `|`** through the approved secure handoff. Both forms identify the same hashed credential in Dios Vivo, but the external Gateway client rejects `|`. Never retain the issued secret in logs, chat, shell history or fixtures.
- Rotate by issuing a replacement, switching the external consumer during the authorized change window, and revoking the old PAT on its specific record. To disable MCP immediately, revoke all PATs owned by the integration. A service PAT authenticates discovery or tool transport; it does not authorize a financial actor.
- Rotate the assertion key with the external operator in a coordinated window. This implementation accepts a single active `v1` signing key; pause calls if the key cannot be switched together. Keep the configured audience and project/connection identifiers aligned. Keep replay rows through their recorded UTC expiry; do not truncate the replay table to recover an incident.

## Recovery and incident handling

- HTTPS transport uses pinned addresses, no redirects, a two-second connection timeout and six-second total REST timeout. A lost start response is reconciled only by an explicit retry with the **same number and persisted creation key**. For disconnect/reconnect, read Gateway status and generation before another mutation. Do not remove the durable pending marker or lock to force a retry.
- A QR is transient and cannot be recovered from cache or logs. Request or renew it in the panel; if a lifecycle operation is uncertain, reconcile its status first.
- MCP is stateless Streamable HTTP on `POST /mcp/dios-vivo` with profile `2025-11-25`. A lost write response must be retried with the same actor, tool, idempotency key and normalized inputs, and a fresh signed assertion/JTI. Read the original receipt or stop on `idempotency_conflict`; never use a new key just to bypass an uncertain response.
- If a result exceeds the Gateway wire budget, `list_movements` returns `result_limit`; retry with a smaller declared page. The category limit likewise returns an explicit error instead of a partial tree.
- During an incident, revoke the relevant PAT, disable outbound panel transport by clearing the approved origin/pins, and keep the application offline until state is verified. Keep only safe diagnostic events and correlation IDs. Do not copy credential values, QR, assertions, phone numbers, raw request bodies, SQL bindings or financial descriptions.
- Aggregate `gateway.rest.attempt` by its fixed operation and outcome, and observe duration and `timeout`/`unavailable` rates. Its generated correlation ID is for diagnosis, not a metric label. Tests used fake REST; the native cURL timeout path still needs the owner-run environment check.
- Count `mcp.gateway_authentication_failed`, `mcp.gateway_ability_denied` and `mcp.gateway_authentication_unavailable` separately. Group `mcp.actor_assertion_failed` by `reason` (`rejected`, `expired`, `replayed`, `unavailable`). `mcp.request_failed` can describe the same request; correlate by `mcp_correlation_id` rather than summing both events.
- Group `mcp.tool_failed` by `tool` and `reason`. Watch `idempotency_conflict`, `movement_write_unavailable`, `balance_out_of_range` and `finance_read_unavailable`. A write failure can occur before or during persistence; verify the original receipt and ledger state before retrying. Correlation IDs never identify the actor or serve as metric labels.

## Rollback and reconciliation

1. Quiesce writes and disable the affected integration locally. Revoke the technical PATs, disable outbound Gateway REST through the server configuration, and rebuild the config cache. Keep a protected database checkpoint and a separate backup of the lifecycle directory.
2. Restore the approved Dios Vivo pre-change schema **and data snapshot** into an isolated copy first. MySQL DDL is nontransactional. The money migration refuses a lossy conversion in either direction; if a downgrade would lose cents, keep the snapshot and reconcile before proceeding. Do not run a blind production rollback.
3. Reconcile active `books` totals against the singleton `businesses.saldo_total` using exact decimal arithmetic. Compare counts, verified `books.user_id` attribution, receipt state and pre-existing reconciliation differences. Never overwrite the balance just to make a comparison pass.
4. A database restore can resurrect old PAT records or discard idempotency/replay evidence created after the checkpoint. Revoke resurrected credentials before enabling access, and reconcile outstanding writes against the authoritative ledger. Restore or reconcile local lifecycle markers before enabling WhatsApp mutations. The external Gateway owner handles any corresponding side of the rollback.
5. Keep the integration disabled until the owner approves reactivation. Record local results and the separate owner-run live E2E evidence.

## Owner-run acceptance

After the external issuer supplies `externalSubject` and `jti` and the owner authorizes live checks, verify:

1. In the WhatsApp panel, an enabled role-1 user can start linking, view or renew the QR, and see status after scanning. Disconnect and reconnect require recent password and explicit confirmation.
2. Gateway discovers exactly five tools on `/mcp/dios-vivo`. Through the authorized Gateway/Gemini workflow, verify the three reads and two writes using supervised test actors and ledger data approved for the environment. Confirm each write's attribution and that a same-key retry returns the original receipt without changing the balance again.
3. Record outcomes and correlation IDs. Keep credentials, signed assertions, QR, phone numbers and financial details out of the acceptance record.
