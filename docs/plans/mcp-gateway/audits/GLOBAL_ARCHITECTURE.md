# Audit — Gateway, WhatsApp, MCP and Finance

## Objective and scope

Compare local `main` (`8b31a6f`) and `origin/main` (`a832029`) with the local branch (`d55e436` plus the index, worktree and untracked files). Trace changed integration files and directly affected consumers. Reuse the [DTO validation review](../phases/DV09_BULK_MOVEMENTS.md#dto-validation-compliance) and the [existing migration inventory](../../../audits/2026-12-20-mcp-integration/CLEANUP_INVENTORY.md#definitive-development-cleanup). Detailed subsystem dispositions are under review.

## Confirmed findings

### GA-A01 — The administrative producer causes the nested JSON parser

- **Status / disposition:** Confirmed / MODIFY the live Blade writer, Request and DTO mapping; REMOVE the retired string envelope after its consumers are settled.
- **Evidence:** `resources/views/admin/book/index.blade.php:226–292` builds draft rows and sends `JSON.stringify(libroDiario)` as the form field `books`. `app/Http/Requests/RegisterMovementBatchRequest.php:36–151` parses that string, walks nested rows and interprets numeric tokens and decimals. Directly casting a decoded legacy price such as `1234567890123456.0` produces `1.2345678901235E+15`, unlike the previous numeric JSON round trip. The report view has a second `book.store` handler at `resources/views/admin/report_book/index.blade.php:165–180`, but no `#guardar` element or `libroDiario` definition.
- **Impact:** The wire format forces a second JSON parser and makes monetary interpretation and nested validation a Request responsibility. Replacing only the backend would strand active drafts.
- **Acceptance:** Confirm router callers and report handler reachability; migrate the writer and endpoint together. Send structured rows with decimal strings, keep draft data usable, and verify one-item and mixed bulk writes, ordered details, exact net, error responses, rollback and the unchanged MCP contract.

### GA-A02 — Directory synchronization failure contaminates the shared test database

- **Status / disposition:** Confirmed / MODIFY test fixture lifetime; KEEP production fail-closed durability.
- **Evidence:** `app/Modules/Gateway/Infrastructure/Adapters/FileGatewayLifecycleLock.php:77–107,170–187` requires directory synchronization. The local Windows PHP process cannot open a directory with `fopen(..., 'rb')`. `tests/Feature/Gateway/WhatsAppLifecycleBackendTest.php` left one identified synthetic integration row after that failure, causing later singleton assertions and inserts to fail.
- **Impact:** One environmental failure hides later test results; it does not establish a DTO, credential, or finance regression. The affected Finance/MCP scope passed independently on the same test database after removal of the synthetic row.
- **Acceptance:** Exercise unsupported-host behavior explicitly and ensure fixture cleanup after failures. Preserve the durable file protocol and require compatible-host evidence for the positive durability paths.

### GA-A03 — Migration consolidation lacks rollout evidence

- **Status / disposition:** Blocked / KEEP the current migration chain.
- **Evidence:** Both comparisons list five added integration migration files: legacy credentials removal, category receipts creation, movement receipt operation extension, detail price conversion, and actor replay retirement. The replay and credential transitions are already in retained ledgers; category receipts are active and applied in a retained environment. The published original migrations and the exact local reconciliation are recorded in the existing inventory. No complete retained-environment rollout ledger is available.
- **Impact:** Rewriting the chain could omit upgrades or diverge from recorded migration entries. There is no approval to reconcile additional working databases.
- **Acceptance:** Use [the database migration standard](../../../architecture/LEGACY_MIGRATION.md#database-migrations). Revisit only with affirmative deployment and ledger evidence plus exact reconciliation approval.

### GA-A04 — Retired repository operation and unused report dependencies

- **Status / disposition:** Confirmed / REMOVE after reverse reference verification.
- **Evidence:** `BusinessRepositoryInterface::changeBalance()` and its implementation have no consumers. Net updates and stored receipt operation mappings have separate live callers. `ReportBookDiaryController` still injects the repository and imports a PDF facade it no longer uses.
- **Acceptance:** Retain both net update methods, historical receipt mapping, report range and deletion behaviors.

### GA-A05 — Administrative write errors can expose internal exception text

- **Status / disposition:** Confirmed / MODIFY at the response boundary.
- **Evidence:** `app/Http/Controllers/BookController.php:43–47` returns arbitrary exception text in both AJAX and flash errors. A synthetic persistence exception demonstrates that development SQL exceptions can include bound ledger data.
- **Acceptance:** Preserve status, redirect and intended input-validation messages. Map unexpected failures to a fixed user-facing message and test both error paths.

### GA-A06 — Transfer writes narrow unsigned actor IDs

- **Status / disposition:** Confirmed / MODIFY if admitted as an affected adjacent writer.
- **Evidence:** `app/Models/Book.php:87,99` obtains the converted Eloquent ID inside both transfer row writes. A synthetic maximum unsigned BIGINT raw ID is narrowed to signed `PHP_INT_MAX`.
- **Acceptance:** Pass the authenticated raw ID from the caller. Verify both linked rows against the actor while preserving the transfer transaction and net.

### GA-A07 — MCP middleware clears unrelated logging context

- **Status / disposition:** Confirmed / MODIFY.
- **Evidence:** `CorrelateMcpErrors` adds a shared correlation ID and clears the whole shared context on exit. Its own error logs already include the ID explicitly.
- **Acceptance:** Keep correlation in errors and responses while preserving the caller's logging context. Verify the protocol fixture and MCP server path.

### GA-A08 — DTO validation bypasses native rules and uses DTO helpers

- **Status / disposition:** Confirmed / MODIFY Finance and Gateway input rules.
- **Evidence:** `MovementDTO` contains an anonymous implicit collection rule; movement, category and search DTOs use `Rule::in()` for `MovementType`. `MovementDetailDTO` exports validation and normalization helpers. `CreateCategoryDTO` and `GatewayLoginLinkInputDTO` contain validation closures.
- **Native behavior verified:** A standalone Laravel `Rule::forEach()` can return `sometimes|array|list` for actual arrays and `sometimes|required|array|list` otherwise. The probe accepted omitted and empty lists and rejected blank strings, null and maps in both direct and nested input. For the 32-byte Gateway challenge, exhaustive verification of the 64 possible final base64url characters matched the current canonical round-trip to `AEIMQUYcgkosw048`; native regex can express the same constraint.
- **Acceptance:** Apply the [DTO rule-selection standard](../../../architecture/artifacts/application/DTO.md#rules). Preserve monetary range, Unicode treatment, canonical receipt bytes and malformed argument rejection. Add no synthetic DTOs for validated scalars.

### GA-A09 — MCP middleware reads delegated credentials directly from Eloquent

- **Status / disposition:** Confirmed / MODIFY the existing delegated Sanctum store and middleware.
- **Evidence:** `RequireGatewayMcpPrincipal::delegatedPrincipal()` performs token and user queries alongside HTTP header parsing. Technical principal resolution already uses an injected contract; delegated credential lookup, scope and user checks still depend on the database inside Presentation.
- **Acceptance:** Keep strict Authorization header parsing and protocol outcomes in middleware. Resolve the delegated credential through the existing store; preserve exact token, lifetime, purpose, ability and actor checks, and the current invalid/denied/unavailable distinctions. Verify the dual-credential, delegation and MCP server suites.

### GA-A10 — CLI token expiry is parsed inside the Action

- **Status / disposition:** Confirmed / MODIFY command and Action.
- **Evidence:** `IssueGatewayMcpTokenAction::execute()` takes the raw option and checks its timestamp syntax and calendar format before the separate future-expiry policy. Its only runtime caller is `IssueGatewayMcpTokenCommand`.
- **Acceptance:** Validate the raw expiry with the native Laravel date-format rule on a typed input DTO. Keep the future-expiry decision in the Action and preserve CLI exit codes, messages and issuance behavior.

### GA-A11 — QR projection has a single forwarding caller

- **Status / disposition:** Confirmed / MERGE the projection into the existing QR image service.
- **Evidence:** `GatewayAssistantContext::qr()` returns a two-field projection used only by `RequestWhatsAppQr::imageResult()` in production. The caller immediately consumes both values. The image service itself is reused by QR and reconnect.
- **Acceptance:** Preserve code-before-base64 selection, null QR results and encoder output, without moving Gateway response validation into the Application.

### GA-A12 — Gateway account states are repeated as string literals

- **Status / disposition:** Confirmed / MODIFY Gateway account status handling.
- **Evidence:** `GatewayAssistantResponse` validates the remote account states and the lifecycle Actions, context and file lock repeat the same finite state values. The panel fallback `UNKNOWN` is presentation state, not a verified account state.
- **Acceptance:** Represent verified account states with a backed enum, keeping existing remote and public strings and pending marker bytes. Leave `UNKNOWN` as the existing safe fallback and do not reinterpret legacy generation-based markers.

### GA-A13 — Ordinary route credential classification queries Sanctum from middleware

- **Status / disposition:** Confirmed in final audit / MODIFY.
- **Evidence:** `RejectGatewayDelegatedToken` uses the configured Sanctum model to resolve bearer tokens. This presentation-to-persistence dependency is separate from the MCP eligibility check in GA-A09.
- **Acceptance:** Classify token purpose through the existing store. Keep the configured model, retrieval callback, route exemption, pass-through, rejection and service failure semantics. Do not use MCP actor eligibility as the ordinary-route rejection criterion.

### GA-A14 — Report adapters duplicate range handling and expose internals on failure

- **Status / disposition:** Confirmed in final audit / MERGE the duplicate range handler and MODIFY error responses.
- **Evidence:** `ReportBookDiaryController::getBookRange()` and `getBookRangeV2()` are identical; both routes have callers. The range, delete and yearly endpoints return raw messages or traces on failure.
- **Acceptance:** Bind both existing routes to the shared handler. Preserve payload keys and status codes while substituting fixed public messages. Keep report results and PDF behavior.

### GA-A15 — Account role coercion bypasses structural validation

- **Status / disposition:** Confirmed in final audit / REMOVE pre-validation coercion.
- **Evidence:** Both administrative account FormRequests cast `rol_id` to integer before Laravel checks it. A synthetic invalid array was accepted as role `1` with a fake presence verifier.
- **Acceptance:** Validate the original input through the DTO's integer and presence rules. Normalize a valid value only in DTO hydration. Verify both create and update endpoints reject structured values.

### GA-A16 — Transfer links can narrow an unsigned generated book ID

- **Status / disposition:** Confirmed in final audit / MODIFY legacy persistence.
- **Evidence:** The credit row's generated ID is passed to the transfer transaction through Eloquent; Laravel's MySQL insert processor casts numeric generated IDs to PHP `int`. The raw actor fix does not address the generated link.
- **Acceptance:** Retrieve the exact generated ID on the same write connection and keep the transfer linked to the credit row. Preserve the existing lock and atomic rollback semantics.

### GA-A17 — Action results use associative arrays or scalar wrappers

- **Status / disposition:** Confirmed / MODIFY and REMOVE redundant wrappers.
- **Evidence:** Balance, category creation, movement search, yearly totals, WhatsApp lifecycle and panel, and login-context storage return associative results. `RegisterMovementResultDTO` wraps only a movement ID; `StartWhatsAppConnectionDTO` wraps only a state already represented by `WhatsAppAccountStatus`. Delete movement and cancel login return booleans that their callers ignore.
- **Acceptance:** Apply the [Action return standard](../../../architecture/artifacts/application/ACTION.md#return-contract). Preserve external payloads and stored receipts through adapter mapping. Keep existing useful booleans, enums and typed lists.

### GA-A18 — Administrative Request shape and keyed Finance policy are distinct

- **Status / disposition:** The legacy parser is removed in GA02; review the remaining native boundary.
- **Evidence:** The authorized browser writer now sends `movements` as JSON. The Request no longer declares `parseBooks()`, `parseDetails()`, `detailText()`, `ledgerAmount()` or imports Brick Math. The unkeyed DTO accepts signed/zero amounts, the ledger's wider decimal range and scale-six detail prices; keyed MCP requires positive cent amounts, a mandatory key and nonempty rows. Both construct the same typed movement, detail and Action batch values.
- **Acceptance:** Keep only the minimal JSON envelope check and validation response behavior in the Request. Do not keep an adapter to the old `books` format. Reusing keyed validation unchanged for HTTP would change financial behavior; a separate native schema is justified only by that actual policy difference.

### GA-A19 — Validation failure responses should use Laravel defaults

- **Status / disposition:** Confirmed / MODIFY movement validation and redact write-only settings input.
- **Evidence:** The movement Request overrode structural validation to return `403`. Its final implementation uses Laravel's JSON `422` or browser redirect with field errors and accepts ordinary structured form data and its CSRF field. An unrelated write-only credential sent with an invalid panel tab was also eligible for Laravel old-input flashing.
- **Acceptance:** Keep valid movement JSON responses and numeric net unchanged. Return a redacted `500` for unexpected JSON persistence failures. Exclude `technical_credential` through Laravel's native non-flashing configuration. Keep the three Gateway overrides only for the lifecycle error envelope, clean link redirect without challenge flashing, and settings redirect without flashing the write-only credential.

## Retained contract

- Single registration is a one-item batch for both web and MCP. Historic `register_income` and `register_expense` Tools shared `/mcp/dios-vivo`; their persisted receipt operation values remain. Do not restore separate Tools.
- Keep the old WhatsApp Business integration, current Gateway WhatsApp operations, both PATs, delegated login, and the token issuance command. No integration queue Job was identified.
- The draft stores display fields in `localStorage`. Submit only financial fields and keep drafts recoverable. The native JSON change must deliberately account for Laravel's trimming and null conversion on nested text.

## Verification

Use [local testing](../../../architecture/TESTING_STRATEGY.md) and the isolated database guard. Check the [DTO history](../HISTORY.md#2026-12-23--integration-dto-validation) for actual full and focused test results. No Docker provisioning, working database changes or live Gateway calls are part of this audit.

## Final audit

### Action input follow-up

- **GA-A20 — Confirmed / MODIFY:** Finance write Actions recheck actor ID syntax and unsigned range after receiving DTOs, and the movement search Action validates date syntax and calendar dates. Native Laravel rules preserve the unsigned ceiling and date formats. Keep ledger locks, ownership, existing wire errors and the business limits on movement periods.
- **GA-A21 — Confirmed / MODIFY:** The Gateway lifecycle Actions recheck values governed by the DTO's `accepted` rule. Use literal `true` in the validated contract so trusted construction fails closed too. Keep administrator, recent-password, CSRF and lifecycle checks.
- **KEEP:** The delegated login Action checks the canonical subject suffix before issuing a callback credential. It is an outbound invariant on a trusted scalar, not DTO input revalidation. Keep binding, ownership, expiry, terminal cleanup and the existing credential checks.

### Request and DTO mapping follow-up

- **KEEP distinct contracts:** `RegisterBookBatchInputDTO` accepts an empty unkeyed batch, signed and zero ledger amounts, and wider decimal detail prices. `RegisterMovementBatchDTO::from()` requires an idempotency key, nonempty list, and the keyed positive-cent rules. The Request maps the validated actor and typed movement list directly without serializing the administrative DTO. The login link envelope and normalized login context likewise have different responsibilities.
- **KEEP transport-only checks:** The book Request rejects unknown original request keys, including any caller-provided actor, while supplying the authenticated actor in `validationData()`. The JSON root check preserves a real list boundary when associative decoding would make `{}` or a numeric-key object appear to be a list. Nested structure stays in DTO rules. Gateway hooks retain strict declared fields, query-only login links, and no-flash response contracts. A missing login token is handled only by the DTO's native `required` rule.

### Shared financial input follow-up

- **GA-A22 — Confirmed precision dependency:** `resources/views/admin/book/modal-more-description.blade.php` accepts detail prices without a fractional-length limit, sums the entered prices and rounds the aggregate to two decimals for the movement amount. The browser submits the original prices and the book DTO persists them independently. Two detail prices of `0.014` produce a movement total of `0.03`; rounding each line to cents first yields `0.02`. Do not silently change this calculation or reject existing high-precision drafts without a policy decision. Earlier approval of `DECIMAL(30,6)` is not approval to restrict new administrative details to cents.
- **GA-A23 — No live dependency found:** The browser adds a movement only if its amount is positive; expenses post a positive amount with `egreso`. Saving an empty draft produces no ledger change. Reject those inputs consistently but retain optional detail lists and zero-net nonempty batches. This does not change the separate transfer route or historical reads and reversals.
- **GA-A24 — Distinct published amount ceilings:** The native administrative contract accepts exact cents through `9999999999999999.99`; MCP advertises `999999.99`. The browser can produce values above the MCP ceiling; actual operator usage and external producers were not verified. Do not silently narrow the browser limit or widen the MCP write limit.
- **GA-A25 — Authorized ceiling preflight:** Both ledger amount and balance use `DECIMAL(18,2)` and detail prices use `DECIMAL(30,6)`. Batch net uses `BigDecimal`; balance overflow must still reject the entire batch. MCP already serializes the balance as a string. The previous admin `(float)` cast serialized `9999999999999999.99` as `10000000000000000`; use a decimal string before widening the shared contract. Verify the ceiling and overflow against isolated MySQL.
- **GA-A26 — Shared contract disposition:** Both adapters hydrate `RegisterMovementBatchDTO` and its nested movement/detail DTOs. The web Request derives the exact actor from the authenticated model, normalizes form category IDs, rejects caller-supplied identity and query keys, and checks JSON list shapes lost by associative decoding. Unrelated root fields cannot reach the DTO. MCP continues to require a key and enforce its declared protocol shape. The prior administrative DTO and its exclusive rule are superseded.
- **GA-A27 — Shared write and receipt disposition:** Replays lookup the same business, actor, operation and key before category checks. New writes in either channel lock categories in order, apply the same exact balance range guard, and keep the movements, details, balance, and optional receipt in one transaction. The historical receipt format is unchanged; previously accepted prices still canonicalize to two places. Historical rows and transfers are outside this input change.
- **Existing reporting limitation:** The write responses and ledger columns preserve the ceiling exactly. The legacy category report still presents monetary fields through `Book`'s double casts and JavaScript `parseFloat`; it can display approximate values for large amounts already supported by the administrative writer. This is outside the registration contract and does not affect storage or balance updates.

### Final Request boundary audit

- **GA-A30 — Validated category hydration:** Plain Laravel `integer` accepts `true` and integral floating-point values through PHP's integer filter. Use native `integer` for compatible decimal integer strings and `integer:strict` for other values, then cast the validated category during `MovementDTO` hydration. MCP separately requires the JSON integer advertised by its transport schema.
- **GA-A31 — Transport dispositions:** The book Request adds the trusted actor to native body input, rejects original body/query actor fields, and rejects query keys that would otherwise turn a keyed write into an unkeyed write. The raw JSON check remains necessary for movement and detail lists. Gateway WhatsApp retains its protocol-specific unknown-field rejection and no-store `422`; settings retains query/unknown-field rejection and its no-flash `303`; delegated links retain query-only token validation and a no-flash redirect. These contracts cannot be expressed by flat DTO field rules alone. The panel now validates its legacy tab aliases before normalizing them, and Accounts Request validation needs no additional hook.

### Global monetary input audit

- **GA-A28 — Active input inventory:** The administrative book has one movement amount input (two fractional digits) and dynamically cloned detail price inputs (six). The transfer form has the other monetary input; its existing browser constraints are a minimum of 50 and a whole-unit step. There is no reachable movement amount editor. Reports/category search take filters, settings select a currency symbol, and closing forms take dates or a year; their amounts are outputs.
- **GA-A29 — Shared presentation behavior:** The project uses Bootstrap input styling and inline book decimal handling, with no first-party reusable monetary input. Reuse the existing styled controls and a single formatter for entry, paste, edits and programmatic updates. Keep the existing browser field constraints, backend payloads and exact book calculations. The transfer history column's legacy `DOUBLE` storage is independent of visual grouping; do not change its schema or extend its monetary contract.
- **Implementation boundary:** The shared asset operates on `data-money-scale` inputs. The movement and detail consumers use the existing BigInt ledger preview calculations, and the transfer confirms and submits one captured amount/category/CSRF snapshot. The book JSON and transfer's URL-encoded amount are ungrouped strings. Legacy reports are not formatter consumers.

- Confirmed no runtime references to the old batch parser, the keyed input helper, retired Finance factories, deleted individual MCP tools, the two scalar result DTOs, or the old QR projection.
- Reviewed the changed integration Action signatures and consumers. Categories retains its documented list, simple results use scalars or enums, unused results are `void`, and compound results use typed DTOs. HTTP Resources and MCP adapters retain the external shape; category receipt projection retains exact serialized bytes.
- Reviewed each changed FormRequest. The movement Request uses native validation responses and retains only the root wire check Laravel cannot express after associative decoding. The unkeyed administrative input DTO owns its distinct monetary policy; both channels reuse movement and batch contracts. The Gateway overrides are justified by documented response and no-flash requirements.
- Local `DV06_WRITE_CONCURRENCY=1 php artisan test --compact --do-not-cache-result --colors=never`: 663 passed, eight skipped, 4,346 assertions. PHP lint passed for 157 files; `git diff HEAD --check` passed. Protected WhatsApp Business files have no diff against `main`.
- Limitations: successful directory synchronization still needs a compatible host. There was no live Gateway/WhatsApp browser E2E, deployment-ledger reconciliation or PR update. Historical report and transfer behavior beyond the audited changes was retained.
