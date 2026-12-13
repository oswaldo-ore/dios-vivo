# DV00-03 audit — Dios Vivo accounts and finance

## Objective and scope

Verify the existing account, administration and shared-ledger boundaries that CONTRACT v1.0 must preserve. Sources and targeted tests are from `feature/mcp` at `dc456e9`. Gateway and the live integrations were outside this audit.

## Current implementation and functional flows

| Flow | Verified behavior and source |
| --- | --- |
| Web login and session | `routes/web.php:34–35,108–109` places `Auth::routes()` under `/admin`. `app/Http/Controllers/Auth/LoginController.php:45–68,82–96` authenticates by `ci` and password with `is_enabled = 1`; logout invalidates the session and regenerates CSRF. `config/auth.php:38–43` configures the web session guard. |
| Registration and accounts | `app/Http/Controllers/Auth/RegisterController.php:50–71` supplies only name, email and password; the initial users migration also requires `last_name`, `ci` and `telephone`, and makes `ci` and email unique. `database/migrations/2022_09_03_033716_add_rol_id_to_user_table.php:16–19` adds a nullable role FK and `is_enabled` defaulting to true. `app/Http/Controllers/UserController.php:89–96` toggles enabled status. |
| Sanctum and binding | `config/sanctum.php:34,47` uses the web guard and sets no global token expiry. `app/Models/User.php:13–16` uses `HasApiTokens`. `routes/api.php:17–19` and `routes/ai.php:7–8` use `auth:sanctum`; the MCP route has no delegated actor or enabled-account check beyond Sanctum. No WhatsApp identity mapping is established by these paths. |
| Administration | `app/Models/User.php:71–73` defines `isAdmin()` as `rol_id == 1`; `resources/views/layout/parts/aside-menu.blade.php:72,169` gates selected links. `routes/web.php:34–35,78–106` groups the business/user/WhatsApp routes under authentication; these route declarations do not enforce an admin role. |
| Categories | `routes/web.php:41–45` declares authenticated CRUD and a state-changing GET. `app/Http/Requests/CategoryRequest.php:14–29` allows authenticated users and requires a name. `app/Http/Controllers/CategoryController.php:32–72,80–99` persists create/update/state changes and wraps balance reversal and category/associated book soft deletes in a transaction. |
| Book entry | `routes/web.php:48–52` exposes authenticated entry and transfer routes. `app/Http/Controllers/BookController.php:31–45` calls `Book::addDebeHaberBooks()` and then updates the balance without an encompassing transaction. `app/Models/Book.php:33–85` writes entries and details, attributes entries to the signed-in user and returns the signed net amount. |
| Reports and balance | `app/Http/Controllers/ReportBookDiaryController.php:24–54,60–75` reads the shared ledger, defaults to the start of the month 12 months earlier through tomorrow, and wraps book deletion and balance reversal in a transaction. `app/Models/Business.php:20–36` creates a business when absent and updates balance by reading and adding; `app/Providers/AppServiceProvider.php:34–42` calls it while rendering views. |

## Persistence and findings

- **DV00-A01 — Account and privilege boundary (confirmed gap).** Login checks enabled status; the audited Sanctum route does not establish an enabled end-user or a distinct service identity. Blade visibility does not establish server-side admin access. DV00-04 must approve stable subject mapping, the active-user check for each delegated call, and the server-side administrator rule. Cover disabled accounts, identity isolation and non-admin denial in the owning tasks.
- **DV00-A02 — Web registration compatibility (unverified).** The registration controller omits required legacy columns. No targeted Pest test exercises web registration. The selected WhatsApp flow uses existing accounts; it does not depend on changing registration.
- **DV00-A03 — Shared-ledger integrity (confirmed legacy behavior).** `database/migrations/2022_06_27_051708_create_books_table.php:16–26` defines the category FK, date, description, `ingreso|egreso` enum and `double(8,2)` amounts; `2022_07_24_034712_add_user_id_to_books.php:16–18` adds the user FK with default `1`. `2022_08_17_041918_add_saldo_to_books_table.php:16–18` and `2022_08_17_043036_add_saldo_total_to_business_table.php:16–18` use floating-point balances. The reviewed schema has no idempotency or singleton uniqueness constraint; the legacy balance can go negative. Approve missing-business behavior, a bounded MCP report default and exact write precision, serialization and rollback rules before changing these flows. Verify read purity, legacy compatibility and distinct-key concurrency in their owning phases.

## Tests and verification

`php vendor/bin/pest tests/Feature/Auth/AuthenticationTest.php tests/Feature/Auth/UserManagementTest.php tests/Feature/Finance/CategoryTest.php tests/Feature/Finance/BookStoreTest.php tests/Feature/Reports/ReportFilterTest.php` passed **44 tests, 122 assertions** with the isolated testing database and the unmatched-HTTP guard in `tests/CreatesApplication.php`. This covers existing login/logout and Sanctum behavior, account management, category operations, income/expense batch entries, and report filters/soft deletes. It does not establish active-user enforcement on an existing token, admin authorization for the integration, Gateway binding, or concurrency behavior.
