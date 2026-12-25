# MCP/Gateway plan history

## 2026-12-23 — Reusable movement Actions audit

- DV09-R01 traced the web `books` request and numeric net response, the MCP keyed batch and typed result, and receipt hashing, category locks and same-connection persistence. Git history and `BookStoreTest.php` confirmed that the web continues to update the shared ledger (`6 passed / 14 assertions`, isolated MySQL). The existing missing-business exception is limited to the legacy administrative request.
- Added the Finance `MovementType` backed enum and derived MCP schema values from it, preserving `ingreso` and `egreso` in their existing order. Offline `MovementWriteInputTest.php` passed `4 tests / 29 assertions`; PHP lint passed.

## 2026-12-23 — Typed movement registration

- DV09-R02: added typed movement, detail, single-write and batch contracts. The batch calls `RegisterMovementAction` inside the existing transaction, applies the net once, and keeps receipt decisions in `MovementBatchIdempotency`. The new keyed input mapper and DTO factories remove parsing and format validation from the Action. The dead `BookRepositoryInterface::insertMovement()` wrapper was removed. Offline `RegisterMovementBatchActionTest.php`, `RegisterMovementPersistenceTest.php`, `MovementAmountTest.php` and `FinanceChannelIndependenceTest.php` passed 65 tests / 217 assertions, including `BaseDTO::from()` and a fixed historical fingerprint digest.
- DV09-R03: web decodes its legacy `books` JSON once and preserves numeric net, coercions and legacy errors. MCP preserves nested JSON object/list distinctions, trusted actor, ordered IDs and stored string balance. `DV06_WRITE_CONCURRENCY=1 php vendor/bin/pest tests/Feature/Finance tests/Feature/Reports tests/Feature/Mcp/GatewayDualCredentialTest.php tests/Feature/Mcp/GatewayProtocolFixtureTest.php tests/Feature/Mcp/FinanceMcpCatalogTest.php tests/Feature/Mcp/FinanceWriteToolsTest.php tests/Feature/Mcp/FinanceWriteConcurrencyTest.php --do-not-cache-result --colors=never --compact` passed 119 tests / 1,069 assertions in offline MySQL 8.0.46. No working database, new REST route or migration was needed.
- DV09-R04: `php vendor/bin/pest tests/Unit/Finance tests/Unit/Repositories/FormRequestDtoParityTest.php tests/Unit/Repositories/RepositoryArchitectureTest.php --do-not-cache-result --colors=never --compact` passed 85 tests / 364 assertions with no network. The final diff check and reverse reference search passed; the disposable MySQL lane was removed.

## 2026-12-23 — Integration DTO validation

- DTO01: compared local `main` and `origin/main` with the index and worktree, including untracked DTOs, and traced all existing `BaseDTO` callers. The shared base now validates raw input through Laravel, constructs from validated data, and prefixes nested rules and messages. Rule-free DTOs retain typed named construction and its legacy exception types, without reflection.
- DTO03: delegated the login-link input rules to `GatewayLoginLinkInputDTO`; the internal context no longer declares wire rules. The WhatsApp confirmation and panel Requests, Gateway project settings Request, and both administrative account Requests now hydrate validated data without repeating validation. Internal/output Gateway DTOs do not need input rules.
- Local PHP 8.3.24, Composer 2.9.4, Pest 4.7.8 and MySQL 8.0.40 are available. The test guard and server confirmed the dedicated `dios_vivo_testing` database and an account with privileges only on that database. The existing schema reached 31 migration entries through the test runner. Docker inspection was read-only; the previous resource inventory is in [DV09](phases/DV09_BULK_MOVEMENTS.md#previous-docker-test-resources).
- The first broad Gateway run reported 227 passed, 39 failed and 2 skipped. Two DTO exceptions were corrected; the other failures originated in the Windows directory-synchronization path and a synthetic integration singleton left by the failed run. Only that identified fixture was removed from the test database. The local follow-up covering `GatewayRestAssistantClientTest.php`, `GatewayProjectSettingsTest.php`, `WhatsAppPanelTest.php` and `tests/Unit/Gateway` passed 179 tests / 1,296 assertions. The focused BaseDTO and Request parity run passed 10 tests / 86 assertions.
- Local `UserManagementTest.php`, `GatewayLoginContextTest.php` and `GatewayLoginDelegationTest.php` passed 38 tests / 255 assertions.
- DTO02: `RegisterMovementBatchDTO`, `MovementDTO`, `MovementDetailDTO`, `CreateCategoryDTO`, `CategorySearchDTO`, and `MovementSearchDTO` share Laravel validation and typed construction. `RegisterBookBatchInputDTO` owns the web envelope rule; parsing the legacy values retains its existing error boundary. Removed `KeyedMovementBatchInput`, `unkeyed()`, `fromKeyedInput()` and the two Finance `fromValidated()` wrappers. The web entry point owns the opt-in to missing-business behavior; keyed writes continue to require a business. The local DTO/Finance/SearchInput unit run passed 87 tests / 300 assertions. Local Finance and selected MCP features (catalog, write, concurrency, protocol fixture and dual credential) passed 101 tests / 998 assertions with `DV06_WRITE_CONCURRENCY=1`.
- DTO04: `DV06_WRITE_CONCURRENCY=1 php artisan test --compact --do-not-cache-result --colors=never` reported 546 passed, 71 failed and 7 skipped (3,068 assertions). `FileGatewayLifecycleLock` could not open a directory for `fsync()` on Windows; the synthetic singleton left by the failed lifecycle test affected later Gateway and MCP tests. Removed only that verified synthetic row. The final focused run of `tests/Unit/{DTO,Finance,Repositories}`, `tests/Feature/Finance` and the MCP catalog, write, concurrency, protocol, dual credential and server files passed 221 tests / 1,581 assertions locally, with concurrency enabled. No Docker resource or development database was changed.

## 2026-12-23 — Global integration architecture review

- Recorded confirmed findings, runtime consumers, including single registration as a one-item batch, and migration dispositions in the [cross-module audit](audits/GLOBAL_ARCHITECTURE.md). The global phase remains open pending full audit and acceptance.
- GA03-F: preserved exact integral numeric JSON detail prices and removed `BusinessRepositoryInterface::changeBalance()` and its unused implementation. The focused parity and Finance unit run passed 45 tests / 194 assertions. Local `BookStoreTest.php`, `LedgerWriteLockTest.php`, `FormRequestDtoParityTest.php` and `FinanceChannelIndependenceTest.php` passed 22 tests / 155 assertions, including exact persisted detail price.
- GA03-G: removed dead report write code and dependencies. MCP correlation logs no longer mutate unrelated shared context. `ReportBookDeleteTest.php`, `ReportFilterTest.php`, `McpServerTest.php`, `GatewayProtocolFixtureTest.php` and `CorrelateMcpErrorsTest.php` passed 24 tests / 499 assertions.
- GA03-E/T: added write-failure redaction and passed the authenticated raw actor to both book rows and the transaction record. Isolated WhatsApp behavior tests from directory sync, retained real lock verification, and tied cleanup to each test fixture. Local `BookStoreTest.php`, `TransferTest.php`, `LedgerWriteLockTest.php`, both lifecycle Feature files and `FileGatewayLifecycleLockTest.php` passed 75 tests / 501 assertions with one successful-directory-sync test skipped on this host.
- GA-V02: replaced the login link's validation closure with native regex. A local comparison matched the previous canonical check for every possible final base64url character; link parity passed 1 test / 19 assertions.
- GA-V01: native enums and list validation preserve strict scalar type, optional empty collections, nested messages, exact monetary limits and the historical receipt fingerprint. Reused `MovementAmount` and the historical Unicode whitespace behavior in named rules. Focused local tests passed 92 tests / 310 assertions.
- GA03-M/C: moved delegated authentication persistence into the injected Sanctum store without changing authorization, token lifetime, protocol errors or request scope. Local dual-credential, protocol, server and login suites passed 55 tests / 749 assertions. The technical-token command now validates and maps its timestamp through a DTO; local CLI and link checks passed 4 tests / 47 assertions.
- GA03-Q/S: merged QR projection into its encoder-facing service and made observed account states a backed enum. Public responses, the safe fallback and persisted markers retain their existing values. Local Gateway lifecycle, panel, client and Unit tests passed 204 tests / 1,479 assertions with one successful-directory-sync capability skip.
- GA02: coordinated the only active browser writer and `POST /admin/book` on a native `movements` collection. The browser submits exact amounts and detail prices as strings and retains local drafts on failure. The Request checks only the JSON envelope, delegates nested validation and maps the authenticated actor. Malformed envelopes return the fixed `Monto inválido.` message under the existing AJAX 403 contract. Admin and transfer reuse `LedgerAmount`; MCP retains its stricter constraints. With `DV06_WRITE_CONCURRENCY=1`, local Finance, reports, routing, MCP write/concurrency and Finance/Request units passed 226 tests / 1,027 assertions.
- GA03-R/I: moved ordinary-route credential classification into the delegated token store, merged duplicate report handlers and redacted report errors. `DV06_WRITE_CONCURRENCY=1 php artisan test --compact --do-not-cache-result --colors=never` passed 657 tests / 4,310 assertions with eight skips. After the identifier corrections, the focused account and transfer feature run passed 19 tests / 80 assertions.
- GA-RQ01: checked every changed FormRequest and removed the remaining redundant Gateway settings input filtering. The native administrative movement DTO is required by the distinct unkeyed monetary policy, not by the retired JSON string. Local Request/Finance input coverage passed 30 tests / 183 assertions.
- GA-RT01: removed `RegisterMovementResultDTO`; the individual Action returns the exact string ID. Deletion returns `void`, and compound Finance results are mapped at presentation boundaries. The category receipt projection preserves exact JSON bytes. Local Finance/MCP/report features passed 64 tests / 488 assertions. Query-only search and repository units passed 14 / 56 in a separate command; the manually ordered mixed invocation exposed stale Laravel request resolution across fixtures.
- GA-RT02: removed `StartWhatsAppConnectionDTO`; the Action returns `WhatsAppAccountStatus`. Used a scalar disconnect outcome, a boolean login-context storage result, `void` cancellation and typed QR, status and panel results. Local Gateway features and units passed 271 tests / 2,063 assertions with three skips, including the successful directory-sync case on this host.
- GA-RQ02: Laravel now sends 422 field errors or a browser validation redirect for movement input. Unexpected JSON writes return a redacted 500. Kept the root JSON list check, accepted the normal form CSRF control, and excluded the Gateway technical credential from old-input flashing. Local movement/routing/concurrency tests passed 36 tests / 192 assertions; the final focused movement and Gateway panel/settings run passed 69 tests / 479 assertions.
- GA04/GA-RT03: completed the final [architecture audit](audits/GLOBAL_ARCHITECTURE.md#final-audit). With `DV06_WRITE_CONCURRENCY=1`, `php artisan test --compact --do-not-cache-result --colors=never` passed 663 tests / 4,346 assertions with eight skips. PHP lint passed for 157 files and `git diff HEAD --check` passed. No local development schema or migration ledger, Docker resources, commit or remote PR changed.

## Action input validation follow-up

- Audited changed Actions against local `main` and `origin/main`. Identified duplicate actor ID, calendar and confirmation checks; retained authorization, business state, ownership and the delegated login outbound subject invariant. See [GA-IV](phases/GLOBAL_ARCHITECTURE_REVIEW.md#action-input-validation).
- GA-IV01/02: native DTO rules validate unsigned identifiers and dates, and the WhatsApp confirmation DTOs require literal `true`. Finance retains its period, authorization and persistence checks. Local focused Finance tests passed 95 / 424; Gateway features and units passed 274 / 2,104 with three skips.
- GA-IV04: kept the distinct native book and keyed batch policies, mapped the actor and typed movements directly, and left the login token's required check solely to its DTO. Documented when DTO mapping is justified and why the remaining transport checks are needed.
- GA-IV03: `DV06_WRITE_CONCURRENCY=1 php artisan test --compact --do-not-cache-result --colors=never` passed 675 tests / 4,415 assertions with eight skips. Rechecked changed Actions and their callers; `git diff HEAD --check` passed. No Docker execution, migration change, commit or PR update was made for this follow-up.

## Shared financial input follow-up

- GA-FC01: traced the administrative writer, its detail modal, and the MCP tool. No in-repository producer intentionally writes negative or zero movement rows. Empty saves are no-ops. The modal does use sub-cent detail prices before rounding the aggregate; an actual calculation probe produced `0.03` for two `0.014` prices versus `0.02` if each price were rounded first. The two published amount ceilings also differ. No production data was inspected.
- GA-FC02: aligned nonempty batches and positive movement amounts, prevented empty browser saves, and used cent increments in the direct amount control. A nonempty zero-net batch still persists both movements. Detail prices, transfer parsing, current ceilings and MCP receipt behavior remain unchanged. `DV06_WRITE_CONCURRENCY=1 php artisan test --compact --do-not-cache-result --colors=never` passed 682 tests / 4,444 assertions with eight skips; lint and `git diff HEAD --check` passed. GA-FC03 remains blocked on the detail precision and amount ceiling decisions.
- GA-FC03/04: implemented the owner's precision and ceiling decisions in the shared registration contract. Isolated MySQL and the HTTP/MCP tests verified exact boundary values, overflow rollback and cross-channel replay. The modal probe verified aggregate rounding and large values; the full concurrency suite passed 695 / 4,466 with eight skips. PHP lint passed for 160 files and `git diff HEAD --check` passed. No Docker, migrations, staging or publication.
- GA-FC05: removed category coercion from the Request and validated category forms before DTO hydration; MCP retains JSON integer input. Reviewed Gateway hooks and moved retired panel-tab normalization after validation. Local units passed 159 tests / 540 assertions, and spoofing, input parity and selected Gateway features passed 100 / 682.
- GA-MF01: unified the book amount, dynamic detail price and transfer inputs under one visual formatter. Chrome passed 12 checks for entry, caret, paste, precision, prefilled values, reset and dynamic inputs; Node probes verified aggregate rounding and ungrouped book and transfer payloads. The local concurrency suite passed 723 / 4,544 with eight skips, the final route smoke passed 12 / 46, and PHP/JavaScript syntax and diff checks passed. No Docker or publication.

## 2026-12-22 — Trusted user ID and Request mapping

- Removed the Finance identity wrapper. Web `toDto()` reads the authenticated session user; MCP supplies the delegated user already verified by middleware. Finance receives a string and keeps its existing authorization and ledger behavior.
- Data-bearing FormRequests in the PR now construct their input DTOs in `toDto()`. The architecture guides record the updated conventions. The focused unit run passed (132 tests, 576 assertions), as did the disposable MySQL feature run covering MCP credentials and finance, web ledger, user management, and Gateway routes (198 tests, 1,391 assertions).

## 2026-12-21 — Authorized bulk movement extension

- Added DV09 to the existing MCP finance plan. Its source review found a reusable web batch Action, a two-member receipt enum and `DOUBLE` detail prices. The plan retains web behavior and existing tables while staging exact detail prices and a distinct batch receipt scope. No DDL or live Gateway work is authorized.
- DV09-02: prepared and linted both additive forward migrations and the guarded rehearsal fixture. The exact migration hashes and disposable MySQL preflight are recorded in the phase; no DDL was run.
- Owner approved the two exact migration hashes for apply/rollback/reapply and synthetic regression on disposable MySQL only.
- The first disposable rehearsal reached both rollout and rollback refusal checks. Its schema snapshot differed only in explicit versus inherited charset rendering. The owner requested Laravel migration APIs; DV09-02 was reopened and the former approval does not transfer.
- The Laravel Builder rehearsal passed (125 assertions) and restored the disposable historical schema. The owner then specified that `precio` must be converted in place. The second-column migration and its approval are superseded; the receipt migration is unchanged.
- The in-place `precio` migration and final shared Action passed lint and pure verification (70 Finance/Request parity tests, 289 assertions). The MCP registration and compatibility fixtures are ready for review. Only the final price hash still requires disposable DDL approval; revised integration verification has not run.
- Owner approved the in-place conversion hash. DV09-04/05/06 passed on offline disposable MySQL: 77 tests, 1,067 assertions, including both approved migrations, the SDK contract, dual credential checks, concurrent replay, and the web ledger regression. The disposable environment was removed. Live Gateway acceptance and release remain open.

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
