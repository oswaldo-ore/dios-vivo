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
**Persistence — decision closed:** Store only a cryptographic hash in PostgreSQL. Do not store a raw token, encrypted token copy, secret file or secret reference in Gateway. Display the raw token exactly once for transfer to Dios Vivo; discard it after successful one-time output. Gateway verifies later requests by hashing the presented token and resolving the credential record.

One project has one active integration token shared by all project REST APIs. No per-feature tokens, scopes or separate token maps. Rotation revokes the previous credential; credential records retain revocation history. If the token is lost, issue a replacement and configure it in Dios Vivo; the old token is revoked according to the approved rotation procedure.

**Operational behavior to verify:** CLI output failure, database failure and partial provisioning must fail safely without persisting the raw token or leaving an ACTIVE Project with incomplete credential/MCP state.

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

The HMAC key is independent of the project REST token and Sanctum PAT. Persist the HMAC actor-verification configuration in association with the existing GatewayIntegration principal. Keep the HMAC key encrypted and logically/cryptographically separate from the Sanctum PAT; do not reuse Sanctum token storage or project REST credential storage for the HMAC key. Audience may be derived from the canonical MCP endpoint only after equality tests; connectionId must be provisioned because it is Gateway's McpConnection ID; key material must be shared securely and stored encrypted/privately on both sides. The logical ownership decision is closed: the persistent HMAC actor configuration must be associated with the existing GatewayIntegration principal and remain separate from Sanctum PAT identity/storage. The schema/consumer audit will determine the safest physical representation (principal-owned fields or a dependent one-to-one configuration record), but must not introduce an unrelated second integration identity. Provisioning protocol and key-version rotation workflow remain pending evidence and approval.

## CONTRACT-07 — Revocation and rotation

- Project token revocation: mark credential revoked in PostgreSQL; subsequent requests fail immediately.
- Project deactivation: any credential for the project is rejected while status is not ACTIVE.
- Token rotation: create a new credential and revoke the old one with a defined atomic/compensating procedure; never leave two active credentials unless an explicit bounded overlap is approved.
- Sanctum PAT revocation: revoke/delete the PAT at Dios Vivo; MCP requests fail at the consumer.
- HMAC key rotation: version keys, define overlap and retirement windows, and fail closed for unknown key versions.
- Revoking one credential must not implicitly rotate/revoke the other credential types.

## CONTRACT-08 — Errors and security

- Missing/invalid/revoked project token: 401.
- Valid token but inactive project: 403. The credential has been authenticated, but its Project is not permitted to operate while inactive.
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

- Verify CLI output, database-failure and partial-provisioning behavior under the hash-only/no-secret-file decision.
- Complete the source-backed inventory of all Gateway controllers/endpoints, classify project-scoped versus global routes, and decide whether /api/v1/messages/send remains at its current path with project-token auth or moves to a keyless route family.
- Confirm the exact GatewayIntegration-associated HMAC configuration persistence shape, secure key handoff and key-version rotation.

- Confirm HMAC key provisioning and rotation.
