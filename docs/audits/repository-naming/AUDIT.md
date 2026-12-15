# Audit — Repository and persistence naming

## Objective and scope

Verify that repository artifacts across `app/Modules` and `app/Shared` follow [repository contract naming](../../architecture/artifacts/domain/REPOSITORY_CONTRACT.md#naming-convention), [repository implementation naming](../../architecture/artifacts/infrastructure/REPOSITORY.md#naming-convention) and [directory structure](../../architecture/DIRECTORY_STRUCTURE.md).

In scope: files under `app/**/Repositories/` and `app/**/Domain/Contracts/` related to persistence. Out of scope: non-repository contracts and runtime behavior; no application code was modified by this audit.

## Expected behavior

- General repositories: `{Resource}Repository` and `{Resource}RepositoryInterface`.
- Search repositories: `{Resource}SearchRepository` and `{Resource}SearchRepositoryInterface`, extending the shared search base.
- Shared bases: `BaseRepository` and `BaseSearchRepository`.
- Implementations are named after the resource, never after the ORM; `MySql{Resource}Repository` is reserved for technical-table SQL repositories.
- Contracts live in `Domain/Contracts/` (or `Application/Contracts/` for use-case-specific search ports); implementations live in `Infrastructure/Repositories/`.
- Existing legacy or external names are preserved until explicitly migrated.

## Current implementation and entry points

| File | Declaration | Location | Naming |
| --- | --- | --- | --- |
| `Shared/Infrastructure/Repositories/BaseRepository.php` | `abstract class BaseRepository` | Shared base | Compliant |
| `Shared/Infrastructure/Repositories/BaseSearchRepository.php` | `abstract class BaseSearchRepository extends BaseRepository` | Shared base | Compliant |
| `Finance/Domain/Contracts/BookRepositoryInterface.php` | `interface BookRepositoryInterface` | Domain contract | Compliant |
| `Finance/Domain/Contracts/BusinessRepositoryInterface.php` | `interface BusinessRepositoryInterface` | Domain contract | Compliant |
| `Finance/Domain/Contracts/CategoryRepositoryInterface.php` | `interface CategoryRepositoryInterface` | Domain contract | Compliant |
| `Finance/Domain/Contracts/CategorySearchRepositoryInterface.php` | `interface CategorySearchRepositoryInterface` | Domain contract | Compliant |
| `Finance/Domain/Contracts/MovementSearchRepositoryInterface.php` | `interface MovementSearchRepositoryInterface` | Domain contract | Compliant |
| `Finance/Domain/Contracts/IdempotencyRepositoryInterface.php` | `interface IdempotencyRepositoryInterface` | Domain contract | Compliant |
| `Finance/Infrastructure/Repositories/BookRepository.php` | `final readonly class BookRepository implements BookRepositoryInterface` | Infrastructure | Compliant |
| `Finance/Infrastructure/Repositories/BusinessRepository.php` | `final class BusinessRepository extends BaseRepository implements BusinessRepositoryInterface` | Infrastructure | Compliant |
| `Finance/Infrastructure/Repositories/CategoryRepository.php` | `final readonly class CategoryRepository implements CategoryRepositoryInterface` | Infrastructure | Compliant |
| `Finance/Infrastructure/Repositories/CategorySearchRepository.php` | `final class CategorySearchRepository extends BaseSearchRepository implements CategorySearchRepositoryInterface` | Infrastructure | Compliant |
| `Finance/Infrastructure/Repositories/MovementSearchRepository.php` | `final class MovementSearchRepository extends BaseSearchRepository implements MovementSearchRepositoryInterface` | Infrastructure | Compliant |
| `Finance/Infrastructure/Repositories/MySqlIdempotencyRepository.php` | `final readonly class MySqlIdempotencyRepository implements IdempotencyRepositoryInterface` | Infrastructure | Compliant (technical table `mcp_idempotency_records`) |
| `Accounts/Domain/Contracts/GatewayFinancialActorRepositoryInterface.php` | `interface GatewayFinancialActorRepositoryInterface` | Domain contract | Compliant |
| `Accounts/Infrastructure/Repositories/GatewayFinancialActorRepository.php` | `final class GatewayFinancialActorRepository extends BaseRepository implements GatewayFinancialActorRepositoryInterface` | Infrastructure | Compliant |
| `Gateway/Domain/Contracts/GatewayIntegrationRepositoryInterface.php` | `interface GatewayIntegrationRepositoryInterface` | Domain contract | Compliant |
| `Gateway/Domain/Contracts/GatewayActorReplayRepositoryInterface.php` | `interface GatewayActorReplayRepositoryInterface` | Domain contract | Compliant |
| `Gateway/Infrastructure/Repositories/GatewayIntegrationRepository.php` | `final class GatewayIntegrationRepository extends BaseRepository implements GatewayIntegrationRepositoryInterface` | Infrastructure | Compliant |
| `Gateway/Infrastructure/Repositories/MySqlGatewayActorReplayRepository.php` | `final readonly class MySqlGatewayActorReplayRepository implements GatewayActorReplayRepositoryInterface` | Infrastructure | Compliant (technical table `mcp_actor_replays`) |

The former `EloquentBusinessRepository`, `EloquentCategoryRepository`, `EloquentGatewayFinancialActorRepository`, `EloquentGatewayIntegrationRepository`, `EloquentBusinessBalanceReadRepository`, `EloquentFinanceMovementWriteRepository` and the read/write `Eloquent*` readers no longer exist. No repository implementation carries an ORM prefix.

## Functional flows

Repository names are resolved only through `AppServiceProvider` bindings and constructor injection; there is no string-based or dynamic repository resolution. Every contract has exactly one implementation bound:

- `BookRepositoryInterface` → `BookRepository`
- `BusinessRepositoryInterface` → `BusinessRepository`
- `CategoryRepositoryInterface` → `CategoryRepository`
- `CategorySearchRepositoryInterface` → `CategorySearchRepository`
- `MovementSearchRepositoryInterface` → `MovementSearchRepository`
- `IdempotencyRepositoryInterface` → `MySqlIdempotencyRepository`
- `GatewayFinancialActorRepositoryInterface` → `GatewayFinancialActorRepository`
- `GatewayIntegrationRepositoryInterface` → `GatewayIntegrationRepository`
- `GatewayActorReplayRepositoryInterface` → `MySqlGatewayActorReplayRepository`

## Dependencies and consumers

Actions depend on contracts, not implementations. The only composition point is `app/Providers/AppServiceProvider.php`. Renaming files requires no route, MCP schema, migration or serialization changes; the naming is internal to wiring and class references.

## Impact analysis

- No contract method, SQL, transaction boundary, table, column or response shape changes.
- Renames are source-compatible for all entry points (HTTP, MCP, Jobs) because adapters resolve interfaces.
- Historical records that reference old file names remain accurate for the revision they describe and are explicitly marked as historical where needed.

## Architecture and security

Naming rules are satisfied without changing layer boundaries. No repository is referenced from Domain/Application by concrete class. Contracts remain framework-free; only implementations import `Illuminate` persistence types.

## Persistence and transactions

Renames did not alter persistence behavior. `BookRepository`, `BusinessRepository`, `CategoryRepository` and `MySqlIdempotencyRepository` keep their connection usage; the follow-up transaction refactor moved generic transaction handling to `BaseRepository::run()`.

## Tests and verification

- Inventory generated from `app/**/*Repository*.php` with namespace and declaration extraction.
- `rg -n 'Eloquent[A-Za-z]*Repository' app tests` → no matches.
- File name vs. declared type checked for every repository artifact; all match.
- `php vendor/bin/pest tests/Unit --compact --colors=never` → **183 passed, 619 assertions**.
- `git diff --check` and documentation link checks passed.

Static inspection is the primary evidence; the suite confirms wiring and class references resolve.

## Findings

### AUD-001 — ORM-prefixed repository implementations removed

- Severity: informational
- Status: resolved
- Current rule: [Repository § Naming Convention](../../architecture/artifacts/infrastructure/REPOSITORY.md#naming-convention).
- Affected flows: container wiring, Finance and Gateway persistence.
- Observed: implementations were previously named `Eloquent{Resource}Repository`.
- Expected: `{Resource}Repository` (or `MySql{Resource}Repository` for technical tables).
- Root cause: historical adoption of an ORM-first naming pattern.
- Impact: naming-only; no behavioral change.
- Evidence: repository inventory above; no such class remains in `app` or `tests`.
- Recommended correction: none; the convention is now documented.
- Required regression tests: architecture test asserting interface → implementation bindings (existing `RepositoryArchitectureTest`).

### AUD-002 — Non-repository class stored in `Infrastructure/Repositories/`

- Severity: low
- Status: resolved
- File and line: (removed) `app/Modules/Finance/Infrastructure/Repositories/MySqlBusinessLedgerTransaction.php`
- Affected flows: Finance write transaction lifecycle.
- Observed: `MySqlBusinessLedgerTransaction` was a transaction collaborator, not a repository, and lived in the repositories directory.
- Expected: repository directories hold repositories; transaction collaborators should be named for their role and, if the structure allows, stored separately.
- Root cause: the transaction port was introduced alongside repository work.
- Impact: no naming violation (`*Repository` is not claimed), but the directory was not homogeneous.
- Evidence: the class and `BusinessLedgerTransactionInterface` were removed; `BaseRepository::run()` now provides the transaction boundary.
- Recommended correction: none; already removed in the transaction simplification follow-up.
- Required regression tests: `RepositoryArchitectureTest` and the Finance action tests.

### AUD-003 — Contracts outside repository scope omit the `Interface` suffix

- Severity: low
- Status: risk (out of repository scope)
- File and line: `app/Modules/Accounts/Domain/Contracts/GatewayFinancialActor.php`; `app/Modules/Gateway/Application/Contracts/{GatewayAssistantClient,GatewayLifecycleLock,GatewayQrEncoder}.php`
- Affected flows: actor binding, Gateway assistant/lifecycle/QR ports.
- Observed: these interfaces do not use the `Interface` suffix.
- Expected: [Application Contract § Naming Convention](../../architecture/artifacts/application/APPLICATION_CONTRACT.md#naming-convention) and [Domain Contract § Naming Convention](../../architecture/artifacts/domain/DOMAIN_CONTRACT.md#naming-convention) require the `Interface` suffix for new interfaces; established legacy names are preserved until migrated.
- Root cause: role-named ports introduced before or alongside the naming rule.
- Impact: naming inconsistency only; no dependency or runtime effect.
- Evidence: declarations are `interface` types without the suffix.
- Recommended correction: decide explicitly whether these are established names (document the exception) or migrate them; do not mix both.
- Required regression tests: none for naming; class references would be updated with any rename.

## Risks and unknowns

- Historical audit and completed-step records still contain `Eloquent…Repository` names. They describe past revisions and are not current implementation names.
- No Git history was inspected; the audit covers the working tree only.

## Recommendations and conclusion

All repository artifacts now follow `{Resource}Repository`, `{Resource}SearchRepository` and `MySql{Resource}Repository` conventions, live in the expected layers, and resolve through explicit bindings. No repository naming fix is required. The only open naming question is the non-repository port suffix (AUD-003), which needs a product/architecture decision rather than a mechanical rename.
