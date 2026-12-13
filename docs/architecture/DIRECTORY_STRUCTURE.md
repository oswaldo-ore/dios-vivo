# Directory structure

```text
app/
  Mcp/Presentation/
    {Servers,Middleware}/
    Tools/{Context}/
  Modules/{Module}/
    Domain/{Entities,Aggregates,ValueObjects,Contracts,Services,Events,Specifications,Exceptions,Enums}/
    Application/
      {Context}/{Actions,DTOs,Services}/
      {Contracts,Services,Workflows,Exceptions}/
    Infrastructure/{Models,Repositories,Mappers,Adapters,Clients,Providers,Cache,Queue,Authorization}/
    Presentation/
      Http/{Controllers,Requests,Resources,Middleware,Rules}/
      {Jobs,Listeners}/
      Console/Commands/
  Shared/
    {SharedModule}/
      Domain/{Entities,ValueObjects,Contracts,Services,Events,Exceptions,Enums}/
      Application/{Actions,DTOs,Contracts,Services,Workflows,Exceptions}/
      Infrastructure/{Models,Repositories,Mappers,Adapters,Clients,Providers,Cache,Queue,Authorization}/
      Presentation/{Http/{Controllers,Requests,Resources,Middleware,Rules},Jobs,Listeners,Console/Commands}/
tests/{Unit,Feature,Integration,Architecture}/
```
Example: app/Modules/Finance/Application/Expenses/Actions/CreateExpenseAction.php. Context is a functional grouping, not necessarily a separate bounded context. One Action, Request and DTO per feature; resource Controller may expose multiple methods, each invoking one Action. Shared contracts may be extended only when semantically substitutable. Create only used directories. Keep existing routes, migrations, seeders and factories in conventional Laravel locations.

## Shared module organization

Shared is organized into **independent shared modules**, grouped by cohesive capability or responsibility. It is not a flat global namespace and must not become a dumping ground. Each shared module owns only the layers it actually needs:

- **Domain:** shared domain concepts, invariants, contracts and domain services when the capability has genuine domain meaning.
- **Application:** shared use cases, DTOs, orchestration and technical ports when the capability requires them.
- **Infrastructure:** implementations, persistence mechanics and external-system adapters.
- **Presentation:** an adapter only when the shared capability genuinely exposes a transport-facing interface.

The module boundary comes first; layers are organized inside that module. Do not create every layer mechanically. Do not create empty directories, speculative modules or artificial abstractions. A class belongs in Shared only when its responsibility is genuinely reusable across modules and its semantics are stable; having multiple consumers by itself is insufficient. Shared modules must not depend on business modules. Preserve the inward dependency direction: Domain has no outer-layer dependencies; Application depends on Domain and its own ports; Infrastructure implements inner contracts; Presentation invokes Application. Follow [dependency rules](DEPENDENCY_RULES.md).

Illustrative organization for future/shared capabilities (not an instruction to create these directories now):

```text
app/Shared/
  {SharedModule}/
    Domain/          # only if the capability has domain concepts
    Application/     # only if it has shared use cases/ports/DTOs
    Infrastructure/  # only if it needs technical implementations
    Presentation/    # only if it exposes a transport adapter
```

## Existing Shared inventory

The currently documented Shared classes are mapped to capability modules and their appropriate architectural layers below. These are **logical classifications**, not file moves or claims that the target directories already exist.

| Existing class | Current path (unchanged) | Shared module / capability | Layer | Responsibility |
|---|---|---|---|---|
| `BaseDTO` | `app/Shared/DTOs/BaseDTO.php` | `DataTransfer` | Application | Common, framework-independent DTO construction and shallow serialization |
| `BaseRepository` | `app/Shared/Infrastructure/Repositories/BaseRepository.php` | `Persistence` | Infrastructure | Reusable Eloquent persistence mechanics |
| `BaseSearchRepository` | `app/Shared/Infrastructure/Repositories/BaseSearchRepository.php` | `Persistence` | Infrastructure | Reusable registered search/filter/sort/pagination mechanics |

The existing physical paths remain unchanged in this documentation-only task. The table records the module/layer ownership that should guide future work; it does not authorize moving or creating files. If a later approved implementation task reorganizes these existing classes, it must do so explicitly and update namespaces, bindings, references and tests in that separate scope.

Keep module-specific DTOs, repositories, business rules, models and workflows inside their owning business module; do not promote them to Shared merely because multiple modules consume them. Shared infrastructure may use Laravel/Eloquent for reusable mechanics but must not depend on a business module. Shared DTOs and pure helpers remain framework-independent. The optional `Shared/Helpers/helpers.php` remains pending legacy audit; do not assume it is an existing confirmed runtime helper or assign it to a shared module before that audit.

MCP is a centralized presentation adapter, not a business module. Group tools by functional context; consume public module Actions and DTOs. No financial Models or Repositories under Mcp. HTTP, MCP and Job adapters all call the same Application Action; transport-specific adapters and validation stay in Presentation.
