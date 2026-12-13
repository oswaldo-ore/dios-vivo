# Audit — Action and Service responsibilities

Scope: Dios Vivo only. Finance registration is the authorized correction. Other modules were reviewed for the same pattern; their findings are follow-up work.

## Existing standards and gaps

`ARCHITECTURE.md` assigns use cases to Application. `ACTION.md` calls for one Action and public `execute` per feature, with injected contracts, trusted actor and domain rules, and transaction ports. It allows private methods or cohesive collaborators. `APPLICATION_SERVICE.md` allows cohesive reusable collaboration without direct persistence or transport. `DOMAIN_SERVICE.md` restricts Domain Services to pure business behavior. `WORKFLOW.md` describes coordinating related operations and retry semantics. Repository artifacts assign persistence mechanics to Infrastructure behind framework-free contracts. `ARCHITECTURE.md` specifies general PHP quality conventions; no separate quality or quantitative metrics standard was found.

The existing Action and Service standards did not explicitly distinguish delegating a capability from delegating an entire use case. They gave no review criterion for identifying the coordinator, choosing private methods before new collaborators, or distinguishing legitimate single-port reads from forwarding to a second orchestrator.

## Findings

| ID | Severity | Evidence and disposition |
| --- | --- | --- |
| AS-01 | Critical | `RegisterExpenseAction::execute` and `RegisterIncomeAction::execute` forward to `RegisterLedgerMovement::execute`. The latter decides actor checks, transaction scope, receipt replay/conflict, category locking, insertion, balance update, and receipt storage. Authorized correction: put the sequence in the Actions and share only invariant checks and data preparation. |
| AS-02 | Critical | Local Gateway's `DisconnectWhatsAppAction` and `ReconnectWhatsAppAction` forward to `ChangeWhatsAppConnection::execute`, which owns generation validation, lifecycle locking and retries. `ShowWhatsAppQrAction` and `RenewWhatsAppQrAction` forward to `RequestWhatsAppQr::execute`, which owns lock scope, pending-state checks and provider dispatch. Documented only. |
| AS-03 | Important | `GatewayAssistantContext` combines configuration selection, remote status retrieval, mapping, and client failure handling; review cohesion separately. `VerifyGatewayActorAssertion` provides a cohesive verification capability rather than owning the endpoint workflow. |
| AS-04 | Minor | `GetBalanceAction` and `SearchCategoriesAction` are thin reads of existing ports without an intervening coordinator. Their length alone is not a defect. No direct Eloquent, DB facade, or SQL use was found in the audited Actions. |

The staged working baseline included 207 paths, with no unstaged or untracked changes at entry. The staged whitespace check passed; staged diff fingerprint: `90cb477882d5c841e5f19e7e4f71e90ec4966bee`.
