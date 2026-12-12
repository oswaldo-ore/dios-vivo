# D05 — Secure Laravel MCP MVP

## Objective
Protect MCP requests and financial operations using Dios Vivo's existing identity and business authorization.

## Prerequisites
D04 accepted; read MCP_SERVER_PLAN.md.

## Tasks
- [ ] D05-01 — Configure route authentication
  - Prefer existing supported token authentication (Sanctum only if already installed); no new OAuth/Passport system without approval.
  - Acceptance: unauthenticated requests denied; valid test identity resolved.
- [ ] D05-02 — Enforce business identity and authorization
  - Derive principal and business scope server-side; reject caller-supplied identity overrides; reuse existing authorization.
  - Acceptance: cross-user and cross-business access denied.
- [ ] D05-03 — Implement write idempotency
  - Persistent key scoped by principal/business, Tool and key; canonical payload match; concurrency-safe uniqueness; atomic mutation/result; replay same result; conflict on changed payload.
  - Reuse an existing safe implementation or approve minimum persistence change.
  - Acceptance: retry, concurrency, payload conflict and rollback tests pass.
- [ ] D05-04 — Add rate limits and safe logging
  - Acceptance: limits tested; no credentials, tokens or sensitive financial payloads in logs/errors.
- [ ] D05-05 — Run negative security tests
  - Acceptance: missing/invalid credentials, forged identity, forbidden business, invalid payload, replay and concurrency cases pass.

## Exclusions
No duplicate ACL, per-Tool approval, public unauthenticated endpoint or production exposure.

## Acceptance
All tasks verified with evidence.
