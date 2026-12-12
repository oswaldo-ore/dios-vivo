# Directory structure

```text
app/
  Mcp/{Servers,Middleware}/
  Modules/{Module}/
    Domain/{Entities,ValueObjects,Contracts,Exceptions}/
    Application/{Context}/{Actions,DTOs}/
    Infrastructure/{Models,Repositories,Adapters}/
    Presentation/Http/{Controllers,Requests,Resources}/
    Presentation/Mcp/{Context}/Tools/
    Presentation/Jobs/
  Shared/
tests/{Unit,Feature,Integration,Architecture}/
```
Create only directories containing actual implementations. Preserve legacy directories and Laravel autoloading. Group use cases by functional context.
