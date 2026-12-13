# Naming conventions

- Classes and filenames: PascalCase (CreateExpenseAction.php, BaseDTO.php).
- PHP methods, variables and properties: camelCase, except DTO properties which are snake_case.
- DTO constructor parameter names match snake_case properties exactly. Request input, Resource output, MCP schema keys and database columns use snake_case.
- Constants: UPPER_SNAKE_CASE. Existing external contracts and legacy names are preserved until explicitly migrated.
- Map between DTO snake_case and domain camelCase explicitly. Use typed values and avoid implicit coercion.
- Search artifacts use `{Resource}SearchDTO`, `{Resource}SearchRepository`, `{Resource}SearchRepositoryInterface`, `{Resource}SearchRequest`, and `Search{PluralResource}Action` (for example, `IncomeSearchDTO` and `SearchIncomesAction`).
- General repositories retain `{Resource}Repository` and `{Resource}RepositoryInterface`. The shared bases are `BaseRepository` and `BaseSearchRepository`. New interfaces use the `Interface` suffix; preserve established legacy and external names unless explicitly migrated.
- Name repository implementations after the resource (`BookRepository`, `CategoryRepository`, `BusinessRepository`), never after the ORM. Use `MySql{Resource}Repository` only for technical-table SQL repositories.
