# Gateway ↔ Dios Vivo delegated authentication refactoring

**Status:** A00, G01–G07, revised D02, D03, D04, I02, I03 and I05 are accepted locally. I03 joined Gateway C03/MCP to Dios Vivo Sanctum/MCP over HTTP literal loopback. G07 verified the contraction on disposable PostgreSQL and retained the dependencies required by independent REST. I05 verified both projects with isolated databases and simulated services. The live HTTPS seam and owner-run O05 remain open.

**Current Dios Vivo status:** The delegated browser handoff and callback client were retired. This plan records the historical delivery. WhatsApp, ordinary login and the existing MCP credential checks are independent. New work replaces the dual credential through the [standard MCP OAuth migration](../mcp-oauth/README.md); the existing contract stays active until the validated cutover. Do not restore the historical handoff.

**Owner:** Dios Vivo coordinates this cross-repository plan; Gateway owns its runtime tasks. Each repository implements the same [shared contract](CONTRACTS.md). PRs [Gateway #2](https://github.com/oswaldo-ore/gateway/pull/2) and [Dios Vivo #5](https://github.com/oswaldo-ore/dios-vivo/pull/5) are evidence baselines, not merge prerequisites. The documentation branches remain at the pinned PR heads; local execution branches are recorded in A00.

| Repository | PR base | Current / PR head |
| --- | --- | --- |
| Gateway | `a992533619a8b0a0f5238465d6c97c4af255c6a9` | `743a1376671ee96a29afb3a277d6111a13478881` |
| Dios Vivo | `a83202931fb4f5cf3a45c1fdc197171fcd2c4e5a` | `c28a62b26dcb1c08242695d87d92bf04dde85ab0` |

## Decision and first milestone

One human login: Dios Vivo authenticates through its existing web login and issues `gateway-mcp`, a Sanctum PAT owned by the real user with only `mcp:execute`. The backend hands off the complete PAT against a ten-minute one-use challenge using the existing project REST token. Gateway encrypts the PAT on its absolute 24-hour session and forwards it unchanged as Bearer alongside the separate technical credential on every MCP RPC. The PAT expires no later than the session and is never renewed automatically. Dios Vivo resolves the user through Sanctum and applies existing finance rules; no new roles or permissions. This decision supersedes earlier identity assertions and signed login callbacks. Current end-to-end acceptance uses `get_balance` and an exact-confirmed `register_movements` batch in an isolated ledger.

The Dios Vivo panel exposes only **WhatsApp and MCP configuration**. C01 also describes Gateway REST capabilities for login configuration, cached catalog and agent configuration; Dios Vivo no longer presents them as tabs. The panel and lifecycle are tracked in the [WhatsApp integration plan](../whatsapp-integration/README.md); this plan remains authoritative for login/PAT handoff and MCP credentials. Gateway persists editable login, MCP and agent fields in one typed `ProjectConfig` per project; channel accounts, shared provider servers, credentials, sessions and execution evidence retain independent lifecycles. Evolution and Gemini are fixed; project clients cannot choose providers or models.

## Plan navigation

| Phase | Authoritative checklist | Exit evidence |
| --- | --- | --- |
| 00 — Audit and plan | [Scope and audit](audits/AUDIT.md), [disposition](REMOVAL_INVENTORY.md), [design](ARCHITECTURE.md), [contracts](CONTRACTS.md) | Pinned sources, traceable findings, reconciled contracts, explicitly listed gaps. |
| 01 — Gateway foundation | [Gateway](gateway/README.md#phase-01--gateway-foundation) | Typed `ProjectConfig`, scoped settings REST, fixed providers, no YAML sync; disposable PG/Redis evidence and API/worker parity. |
| 02 — One external login | [Gateway](gateway/README.md#phase-02--one-external-login), [Dios Vivo](dios-vivo/README.md#phase-02--consumer-login-and-callback) | Local boundary/contract evidence for real web login and scoped persisted session, old strategy routes unreachable; owner can manually exercise login seam once authorized. |
| 03 — Delegated PAT and MCP | [Gateway](gateway/README.md#phase-03--delegated-pat-and-mcp), [Dios Vivo](dios-vivo/README.md#phase-03--protected-mcp) | Full Bearer preserved, dual-credential acceptance and cross-route rejection proven; owner-approved protected HTTPS seam. |
| 04 — Panel and cleanup | [Gateway](gateway/README.md#phase-04--retire-superseded-code), [Dios Vivo](dios-vivo/README.md#phase-04--clean-up-the-integration) | Historical five-tab delivery and cleanup; current Dios Vivo panel scope is defined above. |
| 05 — Functional acceptance | [Verification](VERIFICATION.md) | Repository regression evidence + separately authorized owner manual end-to-end acceptance, before release signoff. |

## Dependencies and checkpoints

| Tasks | Must already be accepted | Parallel work and evidence boundary |
| --- | --- | --- |
| A00 | Phase 00 evidence reviewed; owner explicitly authorizes implementation | The panel, consolidation and delegated-PAT contract are documented; runtime work remains unchecked. Record environmental/migration permissions and preserve historical baselines, static YAML and internal behavior when retiring older administrative routes. |
| G01 | A00 | Gateway state and project-token foundation; migration approvals apply. |
| G02, D02 | G02 requires G01; D02 requires A00 | Separate repositories and DBs. Dios Vivo can implement callback against offline fixture while Gateway builds DB-owned configuration. |
| G03 | G02 | Keeps Gateway transport changes separate from configuration writes. |
| G04 | G02, G03 | Gateway identity/challenge cutover; merge bindings in one composition write set. |
| I02 | G04, D02 | Joint local parity and owner checkpoint for Phase 02; no live traffic by workers. |
| D03, G05 | I02 | Independent MCP receiver and client changes; orchestrator owns dual-credential fixture manifest. |
| G06 | G05, D03 | Gateway catalog/execution cutover and parity with the actual consumer SDK contract. |
| I03 | G06 | Local joined fixtures and owner-approved HTTPS/real protected MCP checkpoint. |
| G07, D04 | I03; D04 also consumes G01/G02/G03/G06 contracts transitively | Gateway retires redundant storage/REST after reference checks and separate approval; Dios Vivo builds the five-tab panel against tested C01 endpoints and retires its old assertion path. |
| I05, O05 | I05 needs G07 and D04; O05 needs I05 and owner authorization | Local regression first; full live WhatsApp-to-ledger E2E by owner. |

Each checkbox lives in one file. Before starting a task, the orchestrator identifies current eligible ID, baseline and permitted write set; record command/outcome, migration revision, artifacts and limits inline when accepted and update the phase checkpoint here after phase exit. Leave blocked steps unchecked with a reason and next action; after three reasonable failed attempts ask the orchestrator. Use two Luna Low/Medium workers at most, only for disjoint write sets, and the `execute-plan` skill after authorization. No secrets in evidence. No commit/push, merge or deployment implied.

### Phase 00 checklist

- [x] **A00-01 — Pin and contrast the actual branches and PRs.** Evidence: GitHub metadata, local HEADs and base-to-head diff statistics in the [audit](audits/AUDIT.md#scope-baselines-and-evidence). Scope is static comparison, not PR acceptance.
- [x] **A00-02 — Trace current Gateway and Dios Vivo auth, REST, worker and MCP flows.** Evidence: per-repository code and cross-agent contrast in the [audit](audits/AUDIT.md), with model and reference decisions in the [disposition matrix](REMOVAL_INVENTORY.md).
- [x] **A00-03 — Produce the shared wire contract and executable plans.** Evidence: [final delegated-PAT contract](CONTRACTS.md), [data and sequence](ARCHITECTURE.md), both task checklists and [test matrix](VERIFICATION.md). Documentation checkpoint only.
- [ ] **A00-04 — Reconcile the original GAT-01–GAT-13 report.** Blocked: no matching report in accessible refs/docs/search. Next action: obtain original report from its owner and annotate finding lineage. This evidence gap does not prevent approval of the independently source-backed design or mandate rerunning this audit.
- [x] **A00 — Authorize execution and normative alignment.** Owner accepted the aligned documentation and authorized continuous local execution on 2026-12-14. A00-04 remains open and does not gate G01 or D02. No runtime changes in A00.

  **2026-12-14 preflight.** Both local `feature/gateway-delegated-authentication` branches were created with no upstream, proving local branch write access. `git rev-parse HEAD` matches each pinned SHA above; before branching, `git rev-list --left-right --count '@{upstream}...HEAD'` was `0 0` against each locally stored tracking ref. Base-to-head `git diff --shortstat` reproduced 95 changed files in Gateway and 41 in Dios Vivo, as recorded in the audit. The working trees already had documentation-only changes (Gateway: 10 modified files and one untracked handoff; Dios Vivo: 13 staged paths); those changes were carried over without changing the index. `Get-FileHash -Algorithm SHA256` for the current `CONTRACTS.md`: `29e6c196d4f2fb661e58e0bc80ab5481d8340778dace7a46a7b9587284bba2e9`. The original GAT-01–GAT-13 report is still unavailable; retain the independent audit findings.

  **Execution controls.** Use both repositories' agent rules and Dios Vivo's `execute-plan` in continuous local mode for the named tasks. A00 gates G01 and D02; later dependencies remain as listed above. G01 scope backfill and tenant checks, G02/G03 config import and ciphertext/ID preservation, G04 session cutover and G06 recovery constraints need clean and upgrade fixtures, preflight and rollback evidence on isolated PostgreSQL/Redis. Dios Vivo verification uses isolated MySQL with existing Sanctum storage. G07 physical contraction requires separate migration approval after I03 and reference/history checks; a physical drop of Dios Vivo replay storage is future separately authorized work. No working databases, real service traffic, commit, push, merge or deployment. The protected live HTTPS seam and owner-run O05 require separate authorization.

  **Owner decisions.** The first-party browser exception is recorded in [Gateway `docs/standards/SECURITY.md`](../../../../gateway/docs/standards/SECURITY.md) (COD-29) and [C03 browser handoff](CONTRACTS.md#browser-and-delivery-details). The owner confirmed one project-authenticated callback: Dios Vivo issues the PAT after normal login and local checks; Gateway validates and consumes the challenge in that callback. Exact retries return the original 204 without further writes; Dios Vivo retries timeouts with the same PAT and request, and revokes on definitive rejection or unresolved delivery. Contract SHA-256 at A00 acceptance: `5d45936015434eea18e80340a7ca4e10065bd084a172fad3415efe5cb6ba51e7`. Later decisions are in [execution history](HISTORY.md).

  **Final handoff revision:** the owner approved the limited `/gateway/link?token=…` exception, removed pre-validation and accepted the artefact inventory. The GET validates format only; the callback is the only check of challenge state. See the [scoped D02/G04 audit](audits/LOGIN_HANDOFF_REVISION.md) and [current contract](CONTRACTS.md#c03--browser-start-callback-and-session). D02 can proceed with a fake Gateway; G04 retains its Gateway prerequisites.
