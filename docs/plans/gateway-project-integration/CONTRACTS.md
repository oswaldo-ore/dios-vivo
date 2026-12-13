# Shared contracts — Gateway ↔ Dios Vivo

Parent: [Project integration master plan](README.md)

## Objective and scope

Close the cross-repository contracts before implementation. This document defines target behavior and records items that require exact agreement; it does not claim runtime support.

## Prerequisites and approval gates

- Both repository owners approve this contract revision.
- The endpoint inventory is checked against current controllers, not copied from historical examples.
- HMAC key provisioning and Sanctum token ownership are agreed before schema changes.
- No implementation or migration is authorized by contract closure alone.

## CONTRACT-01 — Project REST credential

**Direction:** Dios Vivo → Gateway.  
**Issuer:** Gateway CLI.  
**Format:** High-entropy opaque Bearer token.  
**Persistence:** Store a cryptographic hash in PostgreSQL and a secret reference/private secret material according to the approved secret-store policy. Never store the raw token in PostgreSQL. Display the token once for transfer to Dios Vivo.

One project has one active integration token shared by all project REST APIs. No per-feature tokens, scopes or separate token maps. Rotation revokes the previous credential; credential records retain revocation history.

**Open operational detail:** Decide whether Gateway truly needs to retain the raw token file after one-time delivery. Hash verification does not require retaining it; if retained, document recovery purpose, permissions, encryption and deletion/rotation policy.

## CONTRACT-02 — Project principal and isolation

Every project REST request parses exactly one Bearer credential, hashes and resolves the credential record, rejects missing/malformed/unknown/revoked credentials, resolves Project from the credential, requires Project ACTIVE on every request and attaches a trusted project principal to request context. All project data access is scoped to that principal's Project ID.

A client-supplied project key/ID must not select or override the authenticated Project. Resource identifiers such as channelAccountId are allowed only as selectors within a project-scoped lookup.

## CONTRACT-03 — Route shape

Remove redundant project selectors from project REST paths and request payloads. Proposed target shape for the documented channel-account API:

- POST /api/v1/channels/accounts
- POST /api/v1/channels/accounts/{accountId}/qr
- POST /api/v1/channels/accounts/{accountId}/qr/renew
- GET /api/v1/channels/accounts/{accountId}/status
- POST /api/v1/channels/accounts/{accountId}/disconnect
- POST /api/v1/channels/accounts/{accountId}/reconnect

Apply the same principle to project-scoped MCP administration, message send/read, conversations and other REST routes consumed by Dios Vivo. Do not change global provider-server or global administrative routes to this path family.

This is a proposed route family, not a frozen contract. Final paths, methods, DTOs, response shapes and compatibility policy must be closed after complete controller inventory.

## CONTRACT-04 — Global administration

Global administration remains on its existing global service-token path (for example provider-server registration/listing). A project integration token never grants global privileges. An invalid project token must not fall back to a global token or vice versa.

## CONTRACT-05 — MCP technical authentication

Dios Vivo issues a non-human Sanctum PAT from the existing GatewayIntegration principal with mcp:discover and mcp:call. Gateway stores the PAT in the existing McpConnection.encryptedCredential and the MCP URL in McpConnection.endpoint.

The PAT authenticates Gateway as a technical service only. It does not identify a WhatsApp user.

## CONTRACT-06 — HMAC actor assertion

Gateway attaches a short-lived signed assertion to each user tools/call. It must include iss, aud, sub, externalSubject, projectId, connectionId, sessionId, tool, scopes, executionKey, argumentsHash, iat, exp and jti.

Dios Vivo verifies original signed bytes, canonical audience, expected project/connection, tool/scope, expiry, arguments hash and UUID jti; it atomically claims jti and resolves externalSubject to an enabled Laravel user. A retry uses a new assertion/jti and the same business idempotency key/payload.

The HMAC key is independent of the project REST token and Sanctum PAT. Audience may be derived from the canonical MCP endpoint only after equality tests; connectionId must be provisioned because it is Gateway's McpConnection ID; key material must be shared securely and stored encrypted/privately on both sides.

## CONTRACT-07 — Revocation and rotation

- Project token revocation: mark credential revoked in PostgreSQL; subsequent requests fail immediately.
- Project deactivation: any credential for the project is rejected while status is not ACTIVE.
- Token rotation: create a new credential and revoke the old one with a defined atomic/compensating procedure; never leave two active credentials unless an explicit bounded overlap is approved.
- Sanctum PAT revocation: revoke/delete the PAT at Dios Vivo; MCP requests fail at the consumer.
- HMAC key rotation: version keys, define overlap and retirement windows, and fail closed for unknown key versions.
- Revoking one credential must not implicitly rotate/revoke the other credential types.

## CONTRACT-08 — Errors and security

- Missing/invalid/revoked project token: 401.
- Valid token but inactive project: 403 or agreed non-disclosing 404; use one consistent policy.
- Cross-project resource ID: non-disclosing 404.
- Global-only route called with project token: 403.
- Do not log Authorization headers, raw tokens, HMAC assertions, HMAC key, PAT, QR or raw request bodies.
- Keep TLS, endpoint allowlisting, no redirects, bounded payloads, correlation IDs, SSRF controls and AES-GCM.

## CONTRACT-09 — YAML authority

PostgreSQL is authoritative for Project identity and lifecycle. YAML cannot create Project, set Project status, reactivate an inactive project or authenticate a project. Keep YAML for prompts, actions, global/infra defaults and remaining supported declarative configuration.

## Acceptance checklist

- [ ] CONTRACT-01 — Route inventory and project-token wire format approved.
- [ ] CONTRACT-02 — Project principal and per-request status/revocation checks approved.
- [ ] CONTRACT-03 — Complete project REST route migration approved.
- [ ] CONTRACT-04 — Global administration separation approved.
- [ ] CONTRACT-05 — Sanctum owner and McpConnection storage approved.
- [ ] CONTRACT-06 — HMAC claims, key sharing, audience and connection provisioning approved.
- [ ] CONTRACT-07 — Revocation and rotation semantics approved.
- [ ] CONTRACT-08 — Error and redaction behavior approved.
- [ ] CONTRACT-09 — YAML authority boundary approved.

## Active section

Contract closure only. Do not begin implementation while any item remains unchecked.

## Blockers

- Confirm whether project token raw secret is retained after one-time delivery.
- Confirm the complete project REST route inventory and whether /api/v1/messages/send moves to a project-token path family.
- Confirm persistent Dios Vivo storage for HMAC audience, connection ID and encrypted assertion key.
- Confirm HMAC key provisioning and rotation.
