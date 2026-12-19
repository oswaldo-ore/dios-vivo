# Naming conventions

- Classes and filenames: PascalCase (CreateExpenseAction.php, BaseDTO.php).
- PHP methods, variables and properties: camelCase, except DTO properties which are snake_case.
- DTO constructor parameter names match snake_case properties exactly. Request input, Resource output, MCP schema keys and database columns use snake_case.
- Constants: UPPER_SNAKE_CASE. Existing external contracts and legacy names are preserved until explicitly migrated.
- Map between DTO snake_case and domain camelCase explicitly. Use typed values and avoid implicit coercion.
- Search artifacts use `{Resource}SearchDTO`, `{Resource}SearchRepository`, `{Resource}SearchRepositoryInterface`, `{Resource}SearchRequest`, and `Search{PluralResource}Action` (for example, `IncomeSearchDTO` and `SearchIncomesAction`).
- General repositories retain `{Resource}Repository` and `{Resource}RepositoryInterface`. The shared bases are `BaseRepository` and `BaseSearchRepository`. New interfaces use the `Interface` suffix; preserve established legacy and external names unless explicitly migrated.
- Name repository implementations after the resource (`BookRepository`, `CategoryRepository`, `BusinessRepository`), never after the ORM. Use `MySql{Resource}Repository` only for technical-table SQL repositories.

## Persistence and data naming clarification
Use snake_case for plural table names, columns, persisted Eloquent attributes, DTO fields, validated request fields and owned API resource keys. Use camelCase for methods and local variables; preserve external contracts and map explicitly. Use Eloquent ORM and Laravel Schema Builder for models, relationships, queries, transactions and migrations. Repositories own persistence; Actions and Controllers must not query models directly. Prefer Eloquent/query builder; raw SQL requires a documented technical reason and parameter binding. Never concatenate untrusted input into SQL.

```php
Schema::create('channel_accounts', function (Blueprint $table): void {
    $table->uuid('id')->primary();
    $table->uuid('project_id');
    $table->timestamps();
});
```
Illustrative naming example, not authorization to add a table or feature.
