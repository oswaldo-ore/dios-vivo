# Artifact documentation preservation matrix

## Scope and verification method

Baseline: `main` at `8b31a6f3d4f95ce72715c362f6eabe90200496fa`.

For each artifact specification listed below, the intended change is insertion of a `## Quick Contract` immediately after the document title. The original body remains after that insertion: existing headings, normative rules, exceptions, examples, code blocks, cross-references and testing criteria are retained. The Quick Contract is a compact navigation summary, not a new normative source. Read the complete specification for exceptions and implementation details.

## Per-document preservation matrix

| Original document | Updated document | Content retained after insertion |
|---|---|---|
| `application/ACTION.md` | Same path | Complete rules, Finance write constraints, transaction/idempotency details, examples, review criteria and tests |
| `application/DTO.md` | Same path | Complete DTO rules, Finance actor rules, search DTO mapping/validation examples and tests |
| `application/APPLICATION_CONTRACT.md` | Same path | Complete port rules, transaction boundary details, business-row behavior, example and tests |
| `application/APPLICATION_EXCEPTION.md` | Same path | Complete exception rules, example and failure-mapping test guidance |
| `application/APPLICATION_SERVICE.md` | Same path | Complete service boundaries, review criteria, correct/incorrect examples and tests |
| `application/WORKFLOW.md` | Same path | Complete orchestration, ordering/failure/retry rules, review criteria, example and tests |
| `domain/ENTITY.md` | Same path | Complete identity/invariant rules, example and tests |
| `domain/VALUE_OBJECT.md` | Same path | Complete immutability, validation and monetary precision rules, example and tests |
| `domain/REPOSITORY_CONTRACT.md` | Same path | Complete persistence-port boundaries, search-port placement exception, example and tests |
| `domain/AGGREGATE.md` | Same path | Complete consistency-boundary rules, example and tests |
| `domain/DOMAIN_SERVICE.md` | Same path | Complete purity, capability boundary, review criteria, prohibited responsibilities, example and tests |
| `domain/DOMAIN_EVENT.md` | Same path | Complete past-fact and after-commit dispatch rules, example and tests |
| `domain/SPECIFICATION.md` | Same path | Complete reusable-predicate rules, example and tests |
| `domain/DOMAIN_EXCEPTION.md` | Same path | Complete invariant exception rules, example and tests |
| `domain/ENUM.md` | Same path | Complete backed-enum and persisted-value compatibility rules, example and tests |
| `infrastructure/MODEL.md` | Same path | Complete schema/model boundaries and legacy idempotency mapping rule, example and tests |
| `infrastructure/REPOSITORY.md` | Same path | Complete persistence, Finance, connection, search registry, filtering, sorting, pagination, result cap, examples and tests |
| `infrastructure/MAPPER.md` | Same path | Complete mapping/no-query/no-data-loss rules, example and tests |
| `infrastructure/ADAPTER.md` | Same path | Complete port implementation/error translation rules, example and tests |
| `infrastructure/CLIENT.md` | Same path | Complete endpoint, timeout, response, credential and retry rules, example and tests |
| `infrastructure/PROVIDER.md` | Same path | Complete container registration rules, example and binding tests |
| `infrastructure/CACHE_ADAPTER.md` | Same path | Complete TTL, key scope, invalidation and authorization-cache rules, example and tests |
| `infrastructure/QUEUE_DISPATCHER.md` | Same path | Complete dispatch-port and after-commit rules, example and tests |
| `infrastructure/AUTHORIZATION_ADAPTER.md` | Same path | Complete business permission and Gateway actor-authentication boundary, example and tests |
| `presentation/CONTROLLER.md` | Same path | Complete endpoint/Action rules, Finance transport example, illustrative caveats and tests |
| `presentation/REQUEST.md` | Same path | Complete validation, trusted actor, DTO delegation, search and HTTP flow rules, example and tests |
| `presentation/RESOURCE.md` | Same path | Complete output contract, legacy compatibility and sensitive-data/lazy-loading rules, example and tests |
| `presentation/MIDDLEWARE.md` | Same path | Complete transport-only middleware rules, example and tests |
| `presentation/VALIDATION_RULE.md` | Same path | Complete reusable transport validation rules, example and tests |
| `presentation/TOOL.md` | Same path | Complete SDK, actor mapping, Finance write, Gateway boundary, examples and tests |
| `presentation/MCP_SERVER.md` | Same path | Complete server identity, SDK, route, namespace, registration and testing rules |
| `presentation/JOB.md` | Same path | Complete serialization, trusted execution context, retry/idempotency, examples and tests |
| `presentation/CONSOLE_COMMAND.md` | Same path | Complete CLI delegation/fail-closed rules, example and tests |
| `presentation/LISTENER.md` | Same path | Complete event-handling, duplicate side-effect and after-commit rules, example and tests |
| `shared/BASE_DTO.md` | Same path | Complete runtime contract, exact field mapping, errors, type behavior, example and test cases |
| `shared/HELPER.md` | Same path | Complete optional/legacy-audit status, purity/autoload restrictions, example and test guidance |
| `testing/TEST.md` | Same path | Complete Pest, database isolation, synthetic fixture, coverage and evidence requirements, example |
| `testing/MOCK.md` | Same path | Complete mock subject/interaction guidance and strategy reference |
| `testing/FAKE.md` | Same path | Complete fake transport, fail-closed external request and assertion guidance |
| `testing/FIXTURE.md` | Same path | Complete synthetic data, worker isolation and production-data restrictions |

## Additional documentation changes

| File | Change | Existing content |
|---|---|---|
| `AGENTS.md` | Added selective Quick Contract/specification lookup and conflict escalation under Context economy | Existing startup, navigation, authority, safety, orchestration and economy instructions retained |
| `artifacts/README.md` | Added artifact reading policy | Existing artifact navigation links and authority caveats retained |
| `DIRECTORY_STRUCTURE.md` | Added evidence-based Shared capability inventory and placement rules | Existing directory layout and prior guidance retained; no runtime paths moved |
| `ARCHITECTURE.md` | Linked this matrix | Existing architecture description and links retained |
| This matrix | Added preservation record | New documentation; no existing content replaced |

## Shared inventory decision

The baseline `app/Shared` inventory contains exactly three classes:

| Class | Existing path | Capability | Decision |
|---|---|---|---|
| `BaseDTO` | `app/Shared/DTOs/BaseDTO.php` | Framework-independent DTO construction/serialization foundation | Keep in Shared DTO foundation |
| `BaseRepository` | `app/Shared/Infrastructure/Repositories/BaseRepository.php` | Reusable Eloquent persistence mechanics | Keep in Shared persistence infrastructure |
| `BaseSearchRepository` | `app/Shared/Infrastructure/Repositories/BaseSearchRepository.php` | Reusable registered search/filter/sort/pagination mechanics | Keep in Shared search infrastructure |

These are generic cross-module technical foundations, not module-specific business behavior promoted merely because they have multiple consumers. Shared infrastructure may depend on Laravel/Eloquent but not on modules; Shared DTOs/pure helpers remain framework-independent. No evidence currently justifies Shared Domain or Presentation layers or a further module hierarchy. The optional helper file remains pending legacy audit. No code or directory was moved.

## Limits and pending checks

The preservation record is based on retaining each original artifact body after inserting its Quick Contract. Link-target validation, Markdown/whitespace checks and a final diff review must pass on the resulting branch before acceptance. Do not claim complete preservation if any source body differs beyond the documented insertion.
