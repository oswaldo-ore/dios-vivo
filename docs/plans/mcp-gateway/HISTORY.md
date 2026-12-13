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

## 2026-12-12 — DV01 execution

- DV01-02 accepted: the injected Gateway REST client covers the six audited routes with bounded, pinned HTTPS and redacted errors. Targeted Pest passed 72 tests / 461 assertions; see [DV01 verification](phases/DV01_WHATSAPP_INTEGRATION.md#dv01-02-verification).
- DV01-01 remains unchecked: the exact singleton migration and isolated verification are ready, and the read-only [preflight](phases/DV01_WHATSAPP_INTEGRATION.md#dv01-01-preflight) passed. DDL was not executed; the migration requires the owner's explicit approval.
- DV01-01 accepted after exact owner approval: isolated MySQL 8.0.46 apply/rollback/reapply and singleton, encryption, empty state and preservation checks passed (1 test / 29 assertions). The test cleaned up its schema changes and fixture.
- DV01-02 revalidated after owner-authorized, read-only Gateway DTO inspection: corrected the QR state enum and E.164 lower bound; targeted Pest passed 75 tests / 477 assertions. No Gateway service was run.
- DV01-03 accepted: dedicated administrator panel, role/enablement gate, real CSRF verification and recent password plus explicit confirmation for disconnect and reconnect. Isolated panel/HTTP verification passed 42 tests / 175 assertions.
- DV01-04 and phase accepted locally: start, status polling, transient QR and renewal, disconnect/reconnect and durable reconciliation verified. Isolated full Pest regression passed 301 tests / 1,438 assertions (2 documented skips); final panel/HTTP rerun passed 42 tests / 175 assertions. See [DV01 verification](phases/DV01_WHATSAPP_INTEGRATION.md#dv01-04-verification). Live activation and E2E remain separate; DV02 is paused at the owner's WhatsApp stopping point.
- DV01 administrator follow-up accepted: the owner confirmed role `1` for WhatsApp administration and future MCP configuration. `UserRole::Admin` centralizes the existing ID; isolated role, WhatsApp, account and MCP regression passed 68 tests / 273 assertions. No migration or MCP endpoint change.

## 2026-12-13 — DV01 migration revision accepted

- The approved Schema Builder revision passed apply, rollback and reapply in fresh isolated MySQL 8.0.46 (1 test / 29 assertions), including encryption, singleton enforcement and preservation of unrelated data. DV01 is closed locally; DV02 starts next.

## 2026-12-13 — DV02 technical identity

- DV04-01 accepted: the canonical MCP route requires a dedicated persisted Sanctum PAT and separates discovery from calls; the targeted offline suites passed 28 tests.
- The owner approved aligning the MCP architecture note and phase links with the existing contract. The SDK wire probe confirmed metadata preservation before dispatch; actor verification now proceeds in DV02.
- DV04-03 accepted: existing enabled users resolve without unsigned primary-key precision loss. Isolated resolver Pest passed 2 tests / 19 assertions, reusing the previously verified parser suite (23 tests / 32 assertions).
- DV04-02, DV04-04 and DV04-05 accepted: strict assertion verification, persistent replay protection and request-scoped actor dispatch. Native isolated MCP HTTP passed 47 tests / 353 assertions; migration rehearsal passed 1 / 15 and two-session contention passed 1 / 10. Pure verifier passed 29 / 127.
- DV02 accepted locally: the offline Linux full regression passed 409 tests / 1,922 assertions with four documented skips. DV03 starts next; live Gateway claim parity remains external.

## 2026-12-13 — DV03 finance reads

- DV05-01 accepted: bounded, deterministic `list_categories` read through the dedicated application/repository boundary; native and isolated Linux Pest passed 5 tests / 46 assertions. Catalog registration remains DV06-05.
- DV05-02 accepted: `get_balance` preserves stored currency and does not create a business. Native MySQL SDK suite passed 11 tests / 61 assertions with the production binding.
- DV05-03 accepted: `list_movements` uses MCP-only date, category, ordering and pagination rules; native MySQL Pest passed 7 tests / 94 assertions with the production binding.
- DV06-01–04 accepted: approved receipt and exact-money migrations rehearsed in native isolated MySQL; both write Tools persist atomically with explicit actor attribution and durable idempotency. Native write tests passed 25 / 230, concurrent process scenarios 3 / 37 and Finance/Reports regression 56 / 193.
- DV06-05 accepted: all five real finance Tools are registered and `smoke_test` removed. The native canonical-route catalog suite passed 2 tests / 96 assertions with synthetic signed calls and actual ledger attribution.
- DV03 accepted locally: final MCP auth/protocol regression passed 47 / 358; Finance/Reports passed 56 / 193. DV04 starts next.

## 2026-12-13 — DV04 protocol compatibility

- DV04 local fixture acceptance: canonical header/negotiation, unprefixed Sanctum Bearer, actor claims, compatible schema and bounded responses passed. Native protocol/catalog/actor passed 26 / 738, concurrent HTTP writes 3 / 37, and offline large-page wire coverage 8 / 104. Gateway still omits signed `externalSubject` and `jti`; live parity remains blocked. DV05 local tasks proceed.

## 2026-12-13 — DV05 local operations

- DV08-01 accepted: the [Dios Vivo runbook](RUNBOOK.md) records secure server-only configuration, credential rotation, non-blind reconciliation, disablement and restore procedures. Live E2E and release remain separately gated.
- DV08-03 accepted: isolated MySQL snapshot restoration recovered the prior schema and reconciled two attributable movements at `-8.15`. REST disablement and MCP PAT revocation were verified; the restored PAT was revoked again.
- DV08-02 accepted: safe event counters cover REST timing and availability and MCP authentication, replay/expiry, reads, idempotency and write failures. Targeted REST passed 77 / 616, MCP telemetry passed 84 / 980, and the signed failed read returned a fixed error without logging the underlying exception.
- DV07-05 accepted: offline Linux Pest passed 507 / 3,218, with eight guarded cases verified separately and one optional codec skip. Dependency checks and the targeted security recheck passed. DV05 local acceptance is complete; Gateway claim parity, owner-run live E2E and release authorization remain open.

## 2026-12-13 - WhatsApp provider ownership

- [WPO-01-03 accepted locally](WHATSAPP_PROVIDER_OWNERSHIP.md): Gateway owns provider infrastructure; Dios Vivo selects Evolution and uses the stable channel account. Verified all six compiled API operations against the Laravel client and the final development schema in disposable MySQL. No live traffic or working database changes.

## 2026-12-13 - Finance Action responsibilities

- [Local Finance follow-up verified](phases/DV03_FINANCIAL_WRITES.md#action-responsibility-follow-up): the register Actions own the transaction and write sequence. Pest Unit passed 182 tests / 574 assertions; isolated MCP and rollback checks passed with unchanged ports and adapters. Native MySQL write/concurrency feature tests were not rerun.

## 2026-12-13 - Channel-independent Finance

- [Channel-independent Finance verified](phases/DV03_FINANCIAL_WRITES.md#channel-independent-finance-follow-up): neutral actor and operation types, responsibility-specific persistence, and unchanged historic receipt keys. Unit and final focused checks passed; disposable MySQL verified cross-channel replay, concurrent same-key writes, rollback, precision and business isolation. The schema and working database were untouched. Repository implementations now use resource names only (`BookRepository`, `BusinessRepository`, `CategoryRepository`) with no ORM prefix; historical audit records keep the names from the state they audited. [Repository naming audit](../../audits/repository-naming/AUDIT.md) found no remaining violations.

## 2026-12-13 - Shared ledger transaction simplification

- Finance Actions own the use case and call `BusinessRepositoryInterface::run()`; the generic boundary lives in `BaseRepository::run()`. `BusinessRepository` selects and locks the first active business by id (single shared business) and keeps the balance update, precision and range guards. `BusinessLedgerTransactionInterface`, `MySqlBusinessLedgerTransaction`, `requireSingleton` and the ambiguity branch were removed. Focused Unit passed 59 / 285 and the full Unit suite 183 / 623. A disposable MySQL 8.0.40 run verified the shared transaction, historical and cross-channel replay, concurrent same-key deduplication, rollback, first-business selection, exact decimals, range rollback and missing-business error. No schema changes and no working database access.
