# Directory structure

```text
app/
  Mcp/Presentation/
    {Servers,Middleware}/
    Tools/{Context}/
  Modules/{Module}/
    Domain/{Entities,Aggregates,ValueObjects,Contracts,Services,Events,Specifications,Exceptions,Enums}/
    Application/
      {Context}/{Actions,DTOs}/
      {Contracts,Services,Workflows,Exceptions}/
    Infrastructure/{Models,Repositories,Mappers,Adapters,Clients,Providers,Cache,Queue,Authorization}/
    Presentation/
      Http/{Controllers,Requests,Resources,Middleware,Rules}/
      {Jobs,Listeners}/
      Console/Commands/
  Shared/{DTOs,Helpers}/
tests/{Unit,Feature,Integration,Architecture}/
```
Example: app/Modules/Finance/Application/Expenses/Actions/CreateExpenseAction.php. Context is a functional grouping, not necessarily a separate bounded context. One Action, Request and DTO per feature; resource Controller may expose multiple methods, each invoking one Action. Shared contracts may be extended only when semantically substitutable. Create only used directories. Keep existing routes, migrations, seeders and factories in conventional Laravel locations.

Shared/DTOs/BaseDTO.php is the common DTO base. Shared/Helpers/helpers.php is optional, pending legacy audit. See NAMING_CONVENTIONS.md.

MCP is a centralized presentation adapter, not a business module. Group tools by functional context; consume public module Actions and DTOs. No financial Models or Repositories under Mcp.
