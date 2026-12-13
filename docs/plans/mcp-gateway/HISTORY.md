# MCP/Gateway plan history

## Imported historical evidence — D04 (accepted in old upgrade plan)
The following entries are copied from docs/plans/update-laravel/HISTORY.md at PR #4, feature/mcp commit bc1e9c40. These are **prior recorded results**, not tests rerun during this documentation migration.

- D04-01: Installed and audited the official Laravel MCP SDK 1.4.0 on PHP 8.3/Laravel 13. SDK provider and generator classes registered.
- D04-02: Registered single HTTP endpoint /mcp/dios-vivo with Sanctum; verified authenticated discovery and guest denial (2 tests, 11 assertions).
- D04-03: Added purpose metadata and correlated/redacted error handling; four feature tests passed (49 assertions) at previous execution.
- D04-04: Registered temporary read-only smoke_test; HTTP and SDK API execution passed without external/DB side effects.
- D04-05: Reported five MCP tests (60 assertions) and MCP Inspector 2.13.0 initialize/tools-list/tools-call, disposable test runtime and token removed.
- D04 accepted: Infrastructure only; current catalogue still only smoke_test, not the five finance tools.

The accepted D04 results above are the retained historical evidence summary; the former detailed task document was removed after its current infrastructure invariants and reuse decisions were captured in the active contract, DV00 discovery evidence and PR4 audit. Upgrade D00–D03 history remains in update-laravel/HISTORY.md.

## 2026-12-12 — Documentation migration
- Reviewed PR #4 and current D04–D08/MCP_SERVER_PLAN docs statically.
- Created new independent MCP/Gateway plan with DV00–DV08 phases, versioned proposed contract, companion Gateway plan, execution preflight and audit.
- Archived historical D04–D08/MCP_SERVER_PLAN under legacy/, removed them from active update-laravel scope, and moved prior D04 historical summary here.
- No application code changed, no tests rerun, no Gateway local directory inspected, no implementation tasks completed and no production actions.


## 2026-12-12 — Joint authentication contract alignment

- Applied the user's selected Option A: Dios Vivo login link + separate six-digit code, followed by a signed server-to-server callback.
- Aligned DV00–DV08, the companion Gateway plan, contract v0.2 and MCP architecture notes around Gateway-owned channel binding and fixed 24-hour session; Dios Vivo remains IdP and financial authorization authority.
- Replaced the proposed opaque per-user delegated grant with Gateway's existing per-call HMAC actor assertion plus the planned signed externalSubject claim. Technical MCP Bearer remains service identity only.
- Recorded five-minute challenge expiry, five-attempt lockout, protected code verifier, callback replay/idempotency rules and request-scoped Laravel actor resolution.
- Documentation only: no runtime code, migrations, credentials, external calls or tests changed; no implementation task marked complete. Local Gateway directory was not accessed.


## 2026-12-12 — MVP scope refinement

- Confirmed the URL challenge and six-digit code share a **10-minute** single-use expiry, with a maximum of five incorrect code attempts. This supersedes the earlier five-minute target recorded above; the observed Gateway baseline already uses a 10-minute challenge expiry.
- Deferred the per-user binding/session administration panel, listings and individual revoke controls from the MVP. Internal security/operations revocation and per-call account-disable checks remain in scope.
- No new phase or runtime work was added; this is a bounded correction to the existing contract and task acceptance.

## 2026-12-12 — DV00 discovery started

- DV00-01 accepted: PR #4 source/test inventory still matches `dc456e9`; the existing registry exposes only `smoke_test`. Recorded the [reuse matrix](phases/DV00_DISCOVERY.md#dv00-01-reuse-evidence) and verified the isolated MCP feature suite (5 tests, 60 assertions).
- DV00-03 accepted: recorded the [account and finance audit](audits/DV00_ACCOUNT_FINANCE.md) with binding, administrator and ledger constraints for DV00-04. Isolated Auth, Finance and Reports feature suites passed (44 tests, 122 assertions).
- DV00-02 accepted: inspected Gateway `faaef6b` read-only and linked the [observed vs. proposed comparison](audits/DV00_GATEWAY_CONTRACT.md) with endpoint/DTO evidence and joint decisions. Gateway remained unchanged; F00–F08 evidence is historical, and no Gateway runtime checks were run. DV00-04 remains open.


## 2026-12-12 — Consolidated delivery roadmap

- Applied the repository `create-plan` skill and planning checklist. Consolidated the eight active DV01–DV08 phase files into five delivery-section checklists while retaining the original task IDs and acceptance intent.
- Kept DV00 discovery, CONTRACT, EXECUTION, audits, references and HISTORY as distinct sources because they serve separate normative/evidence purposes.
- The five sections are: WhatsApp + technical integration; read Tools + Gemini fixtures; isolated financial writes; end-user authentication LAST + guarded Tool registration; joint acceptance + operations.
- No new subplan tree or standalone module-layout document was added. The Laravel Gateway module structure and per-artifact responsibilities are included in the WhatsApp/integration section and root constraints.
- This is documentary consolidation only. CONTRACT v1.0 was not changed; no runtime code, migrations, Gateway files, tests or live external calls were changed/run. DV00-04 remains open.


## 2026-12-12 — Superseded plan removal

- Reviewed all six files formerly under `legacy/` against the five active delivery phases, CONTRACT.md, DV00 discovery, PR4 audit and this retained D04 history.
- Removed the superseded D04–D08 task documents and original MCP_SERVER_PLAN. Current task requirements are represented in DV01–DV05; shared protocol/tool/auth decisions live in CONTRACT.md; completed D04 evidence remains summarized above and in PR4_AUDIT.md.
- Old D05's token-owner authentication model and old D07/D08's independent-MCP-before-Gateway sequence were deliberately not copied because they conflict with the approved delegated-actor and WhatsApp-first architecture.
- No runtime code, migrations, Gateway files or tests changed/run. CONTRACT.md remains unchanged; DV00-04 remains open.


## 2026-12-12 — Dios Vivo scope and delivery order confirmed

- Applied the repository `create-plan` skill and planning checklist. Reused DV00 audits; no new audit or new plan tree was created.
- Confirmed Dios Vivo scope: six WhatsApp administration functions only; then a Laravel-side Gateway actor assertion verifier/user resolver; then all five finance Tools fully functional, including persisted income/expense writes; then MCP compatibility fixtures for the external Gateway/Gemini client; then acceptance/operations.
- Clarified the boundary: Gateway owns Evolution, webhook, WhatsApp sender authentication/link/code, 10-minute challenge, fixed 24-hour session, conversation and Gemini. Dios Vivo assumes Gateway provides the signed actor assertion and verifies it locally; no Gateway code or plan is modified.
- Kept `books.user_id` non-nullable. MCP writes must explicitly use the enabled existing Laravel user's ID resolved from canonical `externalSubject`; no null/fake/default/technical-token-owner attribution.
- Replaced the previous ordering that postponed actor verification and write Tools until after user-auth implementation. No user linking, challenge, code or 24-hour session implementation is in the Dios Vivo plan.
- No runtime code or migration was changed/run. No Gateway repository was modified. Existing test evidence remains historical and was not rerun.


- Renamed the consolidated identity and MCP compatibility phase files so their filenames match their actual Dios Vivo scope; updated the roadmap links. Original WhatsApp login/code/session tasks are explicitly external Gateway responsibilities, not Dios Vivo implementation tasks.
