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
  Shared/{DTOs,Helpers,Infrastructure/Repositories}/
tests/{Unit,Feature,Integration,Architecture}/
```
Example: app/Modules/Finance/Application/Expenses/Actions/CreateExpenseAction.php. Context is a functional grouping, not necessarily a separate bounded context. One Action, Request and DTO per feature; resource Controller may expose multiple methods, each invoking one Action. Shared contracts may be extended only when semantically substitutable. Create only used directories. Keep existing routes, migrations, seeders and factories in conventional Laravel locations.

## Shared capability inventory and placement

Shared is not a general-purpose dumping ground. A class belongs here only when its responsibility is genuinely cross-module and its contract is stable and semantically reusable; multiple consumers alone do not justify promotion. Organize shared capabilities by responsibility and keep technical layers explicit. Add only layers/capability directories that have real responsibilities; never create empty or speculative directories.

| Existing class | Current path | Responsibility / capability | Classification |
|---|---|---|---|
| `BaseDTO` | `app/Shared/DTOs/BaseDTO.php` | Common, framework-independent DTO construction and shallow serialization | Shared DTO foundation |
| `BaseRepository` | `app/Shared/Infrastructure/Repositories/BaseRepository.php` | Reusable Eloquent persistence mechanics | Shared persistence infrastructure |
| `BaseSearchRepository` | `app/Shared/Infrastructure/Repositories/BaseSearchRepository.php` | Reusable registered search/filter/sort/pagination mechanics | Shared search infrastructure |

These are the complete classes currently inventoried under `app/Shared`. Their placement is justified by generic framework/persistence or DTO mechanics, not simply by their consumer count. Keep module-specific DTOs, repositories, business rules, models and workflows inside their owning module. Shared infrastructure may use Laravel/Eloquent for reusable mechanics but must not depend on a module. Shared DTOs and pure helpers remain framework-independent. No Domain or Presentation Shared layer is currently evidenced; do not create one until a real cross-module capability requires it. The optional `Shared/Helpers/helpers.php` remains pending legacy audit and is not an existing confirmed runtime helper.

No code is moved or directory layout changed by this documentation rule. If a future inventory identifies a cohesive capability that needs further separation, document its responsibility and layer before proposing a path; do not impose a module/layer hierarchy without evidence.

`Shared/DTOs/BaseDTO.php` is the common DTO base. `Shared/Infrastructure/Repositories/` contains `BaseRepository` and `BaseSearchRepository`; it may depend on Laravel/Eloquent but not modules. Specialized repositories such as `CategorySearchRepository` live in their module's `Infrastructure/Repositories/`; their DTOs and Actions use the existing Application grouping. `Shared/Helpers/helpers.php` is optional, pending legacy audit. See [naming](NAMING_CONVENTIONS.md).

MCP is a centralized presentation adapter, not a business module. Group tools by functional context; consume public module Actions and DTOs. No financial Models or Repositories under Mcp. HTTP, MCP and Job adapters all call the same Application Action; transport-specific adapters and validation stay in Presentation.
