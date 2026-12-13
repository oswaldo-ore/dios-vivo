# DV04 — End-user WhatsApp authentication and guarded finance activation (LAST)

Parent: [Roadmap](../README.md). Status: pending. **This is the final implementation section before joint acceptance.** Depends on completed DV01–DV03 and explicit contract/schema approvals. Complexity: high; authentication and actor isolation are serial security work.

## Objective
Only after WhatsApp administration, MCP configuration, read Tools/Gemini fixtures and isolated write Tools are complete, implement existing-user WhatsApp linking and per-call signed actor identity. Then, and only then, register finance Tools behind the verified actor boundary.

## Tasks — user linking and fixed session (original DV03 IDs)
- [ ] **DV03-01 — Confirm identity ownership and minimal persistence.** Gateway owns channel identity, login challenge, identity link and authenticated session. Dios Vivo reuses existing web login and only approved schema. No redundant user-binding/grant/session tables in Dios Vivo.
- [ ] **DV03-02 — Receive login link safely.** Store proof in encrypted server-side session state, redirect to clean URL, reuse existing login, obtain verified sender context from signed Gateway fixture. No proof in browser storage, logs or referrer.
- [ ] **DV03-03 — Six-digit code entry after login.** Existing enabled Dios Vivo user only; paired code shares the 10-minute challenge expiry, single-use and maximum five incorrect attempts. Preserve leading zeroes, CSRF, rate limits and explicit user confirmation. Gateway stores keyed verifier, never plaintext or unkeyed six-digit hash.
- [ ] **DV03-04 — Signed Gateway callback.** Use exact raw body/header canonicalization in CONTRACT; server-held proofs, verified phone and replay-safe submission. Test wire bytes, retry and redaction.
- [ ] **DV03-05 — Fixed 24-hour Gateway session.** Gateway owns atomic challenge consumption and absolute 24-hour session expiry, no sliding renewal. Dios Vivo issues no second session/grant. Verify expiry boundary.
- [ ] **DV03-06 — Disablement, collision and revocation.** Only existing enabled users; bind the callback to the originating verified sender; prevent identity collision. Check account status on every MCP call. Keep internal revocation; no per-user admin UI.
- [ ] **DV03-07 — Shared auth fixtures.** Freeze synthetic challenge, callback, subject and failure vectors for both projects.

## Tasks — signed actor assertion and request isolation (original DV04 IDs)
- [ ] **DV04-01 — SDK metadata and wire verification.** Verify raw `tools/call.params._meta["gateway/actor-assertion"]`, canonical bytes and protocol against synthetic fixtures.
- [ ] **DV04-02 — Verify assertion and resolve actor.** Verify signature, issuer, audience, project/connection/session, expiry, scopes, arguments hash, `externalSubject` and `jti`; atomically reject replay. Never use Gateway internal `sub` as Laravel user ID or accept caller-selected actor fields.
- [ ] **DV04-03 — Request-scoped actor.** Inject resolved enabled Laravel user into Tool → DTO → Action; never mutate global Auth or cache actor on singleton/session. Prove concurrent calls cannot leak identity.
- [ ] **DV04-04 — Negative security, errors and limits.** Reject forged, missing, expired, wrong-project, wrong-connection, replayed and unsafe assertions; keep correlation/redaction and per-integration/user throttles.
- [ ] **DV04-05 — Revocation and bounded lifetime.** Recheck user enabled/revoked state on every call; define residual validity of issued 60-second assertions and Gateway revocation behavior.

## Tasks — guarded MCP Tool registration (original DV05/DV06 IDs)
- [ ] **DV05-04 — Register and verify three read Tools.** Depends DV03/DV04 actor boundary. Register exactly `list_categories`, `get_balance`, `list_movements` in the sole native McpServer; retire `smoke_test`. Prove authenticated initialize/list/call and denial with synthetic actors.
- [ ] **DV06-05 — Register and verify two write Tools.** Register `register_income` and `register_expense` only behind approved actor guard. Test two synthetic users under one technical token, confirmation-bound fixtures, duplicate delivery, same/distinct-key races, payload conflict, rollback, stale account and bad category. Success only after commit.

## Hard stop
No real-user financial execution until this section passes and joint acceptance is complete. No shortcut using technical-token owner, Gemini-selected identity, caller-supplied user IDs, a fixed administrator actor or disabled security controls.

## Exit criteria
Link/code/callback/session, signed assertion, replay prevention, request-scoped actor, account disablement and all five guarded Tools pass isolated tests and independent security review. Gateway parity remains subject to joint acceptance in DV05.
