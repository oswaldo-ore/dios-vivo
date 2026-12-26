# Data ownership and migration

## Existing data — preserve

- users and related roles/permissions: same real identities; no new user table or copies of business users. Existing login remains the user authentication boundary.
- gateway_integrations: project/account binding and WhatsApp lifecycle remain. Retire MCP-only token capabilities only after proven reference audit.
- personal_access_tokens (Sanctum): identify the exact legacy gateway-technical and gateway-mcp PATs and owners; rehearse revocation of only obsolete credentials in disposable fixtures after independent replacement proof, never unrelated tokens. Real revocation requires separately authorized production cutover after affected consumers are ready. Verify API/user and ordinary web behavior first.
- MCP idempotency records, finance movements/categories and existing business data: unchanged.

## New data — Passport native

Use Passport's own supported migrations for registered OAuth clients, authorization codes and access/refresh token records (plus only package-required metadata). D01 records exact tables, fields, indexes, relationships, key management, token persistence/expiry and package versions; do not duplicate Passport tables, create custom token store, store channel identities or persist a catalog in Dios Vivo. If native resource binding requires additional storage, document the smallest proven change and obtain approval before migration.

OAuth client registration is specific to the issuer and exact redirect URIs; store no OAuth secrets in source, logs or view. Keys stay in deployment secret storage. API tokens must be valid for the MCP resource only, scoped to the authenticated user, and not accepted by unrelated web/REST routes.

## Migration and rollback gates

Package install and schema migration are D02 actions after D01 compatibility/owner acceptance. Inventory old and new schema, verify upgrade/rollback in disposable MySQL, no production execution. Do not delete historical migrations or drop the shared Sanctum token table. Rehearse legacy credential retirement on disposable data in D03/D04. Revoke real legacy credentials only during separately authorized production retirement after affected consumers are ready; credentials are not restored from backups. If rollback is required, restore only owned code/schema within the approved window and reissue credentials explicitly if needed; no unverified dual-auth fallback. Retain security logs without secrets.
