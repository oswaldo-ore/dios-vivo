# Integration architecture review

## Scope and sequence

Review the integration against local `main` and `origin/main`, including staged, unstaged and untracked files. Reuse accepted DTO evidence in [DV09](DV09_BULK_MOVEMENTS.md#dto-validation-compliance). This phase coordinates cross-module changes; the [WhatsApp plan](../../whatsapp-integration/README.md) and [delegated authentication plan](../../gateway-delegated-authentication/README.md) remain the owners of their contracts. Retain both WhatsApp flows, dual credentials, delegated login, and the existing ledger, receipt and concurrency semantics.

Findings and supporting evidence: [integration audit](../audits/GLOBAL_ARCHITECTURE.md).

- [x] **GA01 — Source audit and inventory.** Compared both main references with staged, unstaged and untracked integration files. Traced Finance, Gateway, WhatsApp, MCP and direct consumer flows; recorded confirmed findings and dispositions in the audit and existing inventories.
- [x] **GA02 — Simplify movement submission.** Migrated the sole live administrative producer and `POST /admin/book` to structured `movements` JSON. Removed the nested JSON-string parser and retained the same route, drafts, numeric net, status/redirect behavior and ledger policy. Admin and transfer use the shared `LedgerAmount` invariant. Local Finance, reports, route, DTO and concurrent MCP tests passed 226 tests / 1,027 assertions.
- [x] **GA03 — Correct remaining confirmed integration violations.** Completed the audited slices below while preserving protocol, authorization, provider and ledger boundaries.
  - [x] **GA03-F — Finance precision and unused balance operation.** Restored legacy numeric detail precision until the transport cutover supersedes it and removed the unreferenced `changeBalance()` contract and implementation. Local parity, book storage, locking and channel-independence tests passed 22 tests / 155 assertions.
  - [x] **GA03-G — Dead report code and logging context.** Removed unreachable report submission and obsolete dependencies. MCP warnings retain explicit correlation context without clearing other logging fields. Local report and MCP tests passed 24 tests / 499 assertions.
  - [x] **GA03-T — Lifecycle test isolation.** Separated lifecycle behavior from filesystem durability and tied cleanup to the inserted fixture. Windows verified fail-closed behavior; successful directory sync remains capability-gated. The combined Finance and lifecycle run passed 75 tests / 501 assertions with one capability skip.
  - [x] **GA03-E — Administrative error and identity boundaries.** Preserved movement input error responses and redacted unexpected failures. The authenticated raw ID reaches both transfer rows and their transaction link; the shared balance is unchanged. The combined Finance and lifecycle run covered both corrections.
  - [x] **GA03-M — Delegated credential persistence boundary.** The injected Sanctum store resolves delegated credentials. Middleware retains the strict protocol and request identity handling. Local dual-credential, protocol, server and delegated-login tests passed 55 tests / 749 assertions.
  - [x] **GA03-C — Console input boundary.** Native date validation and typed timestamp hydration replaced Action parsing. Future expiry remains an application policy. Local CLI and link checks passed 4 tests / 47 assertions.
  - [x] **GA03-Q — QR projection ownership.** Merged the single-use projection into the image service; retained encoder, fallback and both entry points. Local Gateway unit tests passed 37 tests / 150 assertions.
  - [x] **GA03-S — Gateway account states.** Typed observed account states with a backed enum and preserved outbound strings and durable marker values. The local Gateway lifecycle, panel, client and Unit run passed 204 tests / 1,479 assertions with one capability skip.
  - [x] **GA03-R — Final adapter findings.** Ordinary-route delegated token classification uses the existing store. Both report range URLs use the same handler and failures are redacted. The full local suite after these fixes passed 657 tests / 4,310 assertions with eight skips.
  - [x] **GA03-I — Final validated and generated identifiers.** Removed pre-validation account role coercion and preserved the exact generated transfer credit ID. Local account and transfer feature tests passed 19 tests / 80 assertions.
- [x] **GA04 — Re-audit and verify.** Re-audited the admitted changes, resolved confirmed findings, and ran the final local suite with concurrency enabled: 663 passed, eight skipped, 4,346 assertions. PHP lint passed for 157 files and the final diff check passed. PR publication remains separate.

### Validation architecture correction

- [x] **GA-V01 — Finance DTO rules.** Replaced inline validation with native enum and optional-list rules and focused named Rules for exact monetary and Unicode text checks. Removed shared DTO helpers. Local Finance validation, receipt and schema checks passed 92 tests / 310 assertions.
- [x] **GA-V02 — Gateway DTO rules.** Replaced the login closure with equivalent native regex validation, verified over all 64 final challenge characters. Local link parity passed 1 test / 19 assertions. Reviewed the remaining Gateway, WhatsApp and administrative DTO rules.
- [x] **GA-V03 — Final validation audit.** Rechecked the integration DTOs and consumers against the [DTO rule-selection standard](../../../architecture/artifacts/application/DTO.md#rules). Verified the optional-list, enum, monetary, nested, actor and receipt regressions locally.

### Action returns and Request boundaries

- [x] **GA-RT01 — Finance Action return contracts.** Removed the single-ID wrapper, retained exact string IDs, and used `void` for deletion. Balance, category creation, movement search and annual totals use typed compound results. Existing typed category lists remain. Local Finance/MCP/report features passed 64 tests / 488 assertions; search parity and repository unit tests passed 14 / 56 when isolated from prior framework bootstrap.
- [x] **GA-RT02 — Gateway Action return contracts.** Removed the start-state wrapper and reused the enum. Disconnect returns a scalar, login-context storage returns a boolean and cancellation returns `void`. QR, status and panel use compound DTOs mapped by Resources. Local Gateway features and units passed 271 tests / 2,063 assertions with three skips.
- [x] **GA-RQ01 — Request boundary acceptance.** Reviewed the changed FormRequests. Removed the retired JSON-string envelope and monetary parser in GA02; the remaining shallow JSON envelope check preserves the root list contract. The separate native administrative DTO owns the actual unkeyed policy and builds the shared movement DTOs. Gateway MCP settings now delegates messages and hydrates only validated fields. Local Request/Finance input tests passed 30 tests / 183 assertions.
- [x] **GA-RQ02 — Native validation responses.** Movement validation uses native JSON 422 field errors or a browser redirect. Unexpected JSON persistence failures return a redacted 500. The Request accepts body data and the CSRF field, rejects actor spoofing and keeps only the JSON root/list distinction that Laravel loses. Gateway keeps the three justified response overrides and uses native no-flash configuration for write-only settings. Local Request, movement and Gateway panel/settings checks passed.
- [x] **GA-RT03 — Final return and Request audit.** Traced changed result consumers and FormRequests. Verified scalar string BIGINT IDs, receipt replay, Resources, the native validation response and both WhatsApp flows in the final suite. The [audit](../audits/GLOBAL_ARCHITECTURE.md#final-audit) records remaining verification limits.

### Action input validation

- [x] **GA-IV01 — Finance input contracts.** DTO rules validate canonical unsigned actor IDs and calendar dates. The web Request validates the authenticated raw ID without accepting a body actor. Finance Actions retain the semantic period, balance, locking, category and receipt checks. Receipt fingerprints and MCP error codes remain unchanged.
- [x] **GA-IV02 — Gateway input contracts.** Removed the repeated confirmation checks and made literal `true` a DTO construction requirement. The login subject's outbound invariant and all authorization and lifecycle checks remain. Local Gateway features and units passed 274 tests / 2,104 assertions with three skips.
- [x] **GA-IV03 — Final audit and local verification.** Re-audited the 21 changed Actions and their input consumers. The full local suite with concurrency enabled passed 675 tests / 4,415 assertions, with eight skips.

### DTO mapping and transport follow-up

- [x] **GA-IV04 — Review existing Request mappings.** Kept the genuinely distinct unkeyed and keyed contracts and mapped typed values directly. Removed the repeated required check from the login link hook; retained original-field, JSON root-list and no-flash controls that native DTO validation does not express. Verified in the final local suite.

### Shared financial input

- [x] **GA-FC01 — Verify existing business dependencies.** Traced the sole in-repository browser producer and the MCP tool. No movement workflow uses an empty batch or a nonpositive row. The administrative detail modal does use sub-cent prices to calculate a cent total; its current amount range also exceeds the published MCP range. See GA-A22.
- [x] **GA-FC02 — Apply verified common invariants.** Web and MCP require nonempty batches and positive movement amounts. The browser does not send empty drafts and accepts direct cent increments. Zero-net nonempty batches still persist both directions. Full local verification with concurrency enabled passed 682 tests / 4,444 assertions with eight skips.
- [x] **GA-FC03 — Consolidate the authorized financial contract.** The shared DTO handles positive movement amounts in cents through `9999999999999999.99` and details with up to six fractional digits. Admin uses the DTO directly and returns the exact net as a string. The modal sums before rounding; idempotency is mandatory for MCP and optional for administration. Removed the duplicate DTO and its exclusive rule.
- [x] **GA-FC04 — Verify the complete shared contract locally.** Isolated MySQL verified the ceiling, scale, overflow rollback and cross-channel replay. The full local concurrency suite passed 695 tests / 4,466 assertions with eight skips; PHP lint and the final diff check passed.

### Final Request simplification

- [x] **GA-FC05 — Audit and simplify integration Requests.** Native body selection and actor injection are the only work in the book Request's `validationData()`. Native integer rules validate categories before DTO hydration; MCP preserves its JSON integer type. The audit records the reason for each retained hook. Local units passed 159 / 540 and guarded Finance/MCP/Gateway features passed 100 / 682.

### Global monetary input formatting

- [x] **GA-MF01 — Inventory and unify monetary input presentation.** The shared formatter covers every active monetary input, with comma grouping, point decimals and ungrouped string payloads. Chrome passed 12 editing and lifecycle checks; route smoke tests and exact book/transfer handler probes passed. The full local concurrency suite passed 723 tests / 4,544 assertions with eight skips. The [Input standard](../../../architecture/artifacts/presentation/INPUT.md) records the requirement for future fields.
  - Audit scope: book amount, dynamically added detail prices, and transfer amount. The [input inventory](../audits/GLOBAL_ARCHITECTURE.md#global-monetary-input-audit) records why reporting, closing and settings fields are excluded.

## Gates

- Keep historical migrations. The verified [cleanup inventory](../../../audits/2026-12-20-mcp-integration/CLEANUP_INVENTORY.md#definitive-development-cleanup) records applied entries and missing rollout evidence. No local data, schema or migration ledger reconciliation is authorized by this phase.
- The previous full Windows run could not verify directory synchronization for the WhatsApp lifecycle. Preserve its fail-closed behavior. Follow the [local testing standard](../../../architecture/TESTING_STRATEGY.md); do not provision an alternative environment without authorization.
- No changes to AI Gateway, legacy WhatsApp Business, live connections, or deployment. A PR update has one commit and must exclude unrelated pre-existing changes.
