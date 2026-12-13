# Cross-repository acceptance subplan

Parent: [Project integration master plan](../README.md)

## Objective and scope

Verify the complete Gateway ↔ Dios Vivo contract after both repository subplans pass local acceptance. This subplan owns the cross-repository checklist only.

## Prerequisites and approval gates

- CONTRACT-01–09 closed.
- GW-01–GW-05 and DV-01–DV-04 accepted with evidence.
- Disposable Gateway PostgreSQL/Redis and Dios Vivo MySQL; synthetic tokens and users.
- Owner separately authorizes any real WhatsApp/Gemini E2E.

## Sections / child index

### INT-01 — Project provision and REST authentication

- [ ] Create a project through Gateway CLI.
- [ ] Generate one project token; verify the hash is persisted and raw token is not in PostgreSQL.
- [ ] Configure Dios Vivo with GATEWAY_BASE_URL and GATEWAY_PROJECT_TOKEN.
- [ ] Verify all project REST operations use the same Bearer and keyless route contract.
- [ ] Verify missing, malformed, unknown and revoked token return agreed errors.
- [ ] Verify INACTIVE and ARCHIVED projects are rejected on every request.
- [ ] Verify a resource ID belonging to another project cannot be read or mutated.
- [ ] Verify project token cannot access global provider-server administration.
- [ ] Verify global admin token cannot be used as a project integration token.

**Allowed write set:** test fixtures and acceptance evidence only, after both subplans accepted.  
**Dependencies:** GW-01/GW-02/GW-04 and DV-01.  
**Verification:** cross-repository contract/integration tests with disposable databases.

### INT-02 — MCP Sanctum and HMAC identity

- [ ] Generate a non-human Sanctum PAT in Dios Vivo with only mcp:discover and mcp:call.
- [ ] Provision the PAT into Gateway McpConnection.encryptedCredential; verify endpoint and SSRF checks.
- [ ] Discover Dios Vivo tools using the PAT.
- [ ] Execute a synthetic tools/call with a valid HMAC actor assertion.
- [ ] Verify HMAC binds externalSubject, project, connection, session, tool, scopes, execution key, arguments hash, iat/exp and jti.
- [ ] Verify wrong audience, project, connection, scope, subject, expiry, argument hash and replay are rejected.
- [ ] Verify Dios Vivo resolves the enabled Laravel user and the financial Action receives only that trusted actor.
- [ ] Revoke PAT and verify MCP requests fail; rotate HMAC key and verify approved overlap/retirement behavior.

**Allowed write set:** cross-repository fixtures and tests only.  
**Dependencies:** GW-03 and DV-02/DV-03.  
**Verification:** shared contract fixture plus both repositories' integration tests.

### INT-03 — Lifecycle, YAML and operational recovery

- [ ] Disable Project in Gateway and verify new REST calls fail immediately.
- [ ] Re-enable only through approved administrative lifecycle; YAML reload must not change status.
- [ ] Rotate/revoke project token and verify old credential rejection.
- [ ] Restart Gateway and verify Project, credential hash, secret reference and MCP connection persist.
- [ ] Verify secret-store failure and partial provisioning recovery.
- [ ] Verify QR, WhatsApp lifecycle and owner-run E2E only when separately authorized.
- [ ] Verify all old token-map and admin_bearer consumers are removed before schema cleanup.
- [ ] Verify final documentation, indexes and operational handoff.

**Allowed write set:** acceptance evidence and test fixtures; production config or data changes excluded.  
**Dependencies:** INT-01 and INT-02.  
**Verification:** integration regression, focused E2E and manual owner checklist.

## Active section

INT-01 through INT-03 planned and unchecked.

## Blockers

- Live WhatsApp and Gemini E2E require separate owner authorization.
- No production access or deployment is included.
