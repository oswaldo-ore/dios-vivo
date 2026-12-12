# D01 — Audit current application

## Objective
Audit current application.

## Prerequisites
Complete D00.

Reuse [static audit](audits/laravel-upgrade.md); verify only missing or changed evidence. No runtime changes.

## Tasks
- [x] D01-01 — Verify runtime and deployment versions
  - Depends on: phase prerequisites
  - Required reading: `.opencode/skills/audit/SKILL.md`.
  - Acceptance: Effective PHP, Composer and Laravel versions evidenced; verify Docker/Compose availability, required extensions, database engine/version and baseline runtime.
  - Evidence: PHP 8.1.34 (host, Laragon), Composer 2.9.4, Laravel 8.83.18. Docker 28.2.2, Compose v2.37.1 available. Extensions present: bcmath, ctype, curl, exif, gd, intl, mbstring, openssl, PDO, pdo_mysql, pdo_sqlite, SimpleXML, tokenizer, xml, zip. DB: MySQL (127.0.0.1:3306) per .env. No existing Dockerfile in repo (only laravel/sail in vendor). Testing guard in CreatesApplication verified: requires .env.testing, uncached config, APP_ENV=testing, DB=dios_vivo_testing, user=dios_vivo_test, host 127.0.0.1/localhost.
- [x] D01-02 — Inspect dependencies and lockfile
  - Depends on: D01-01
  - Required reading: `.opencode/skills/audit/SKILL.md`.
  - Acceptance: Compatibility and security findings recorded.
  - Evidence: Direct runtime deps: laravel/framework ^8.75 (8.83.18), laravel/sanctum ^2.11 (2.15.1), barryvdh/laravel-dompdf ^2.0 (2.0.0; v3.1.2 available), barryvdh/laravel-snappy ^1.0 (1.0.0), fruitcake/laravel-cors ^2.0 (ABANDONED — replaced by Laravel 9+ built-in HandleCors), doctrine/dbal ^3.4 (3.4.5; v4.x available), guzzlehttp/guzzle ^7 (7.4.5), jenssegers/date ^4.0 (last release 2020), laravel/ui ^3.4. Dev: phpunit/phpunit ^9.5.10 (9.5.21). Key upgrade blockers by stage recorded in D01-05.
- [x] D01-03 — Inventory routes and critical flows
  - Depends on: D01-02
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/shared/HELPER.md`, `docs/architecture/artifacts/shared/BASE_DTO.md`.
  - Acceptance: Actual flows mapped to files; inventory existing DTO bases, helpers, Composer autoload files, manual includes and provider loading. Record paths, callers and compatibility risks; do not assume absence.
  - Evidence: Routes: web.php (auth, dashboard, category CRUD, book store/transfer, report/diary, close-box annual, monthly-closure, users, whatsapp, public report). API: only GET /api/user (Sanctum). No app/Modules, no DTOs, no BaseDTO, no helpers.php, no Composer autoload files beyond psr-4 App\\ and Tests\\. All business logic in Models and Controllers. app/Utils/WhatsappBussines.php and WhatsappNodeJs.php for external integration. Critical flows: (1) book.store: JSON decode → Book::addDebeHaberBooks → Business::updateSaldoTotal [AUD-004: no wrapping transaction]; (2) transfer.save: DB::beginTransaction → Book::transfer → DB::commit/rollback [AUD-005: paired entries, correct]; (3) category.destroy: DB::beginTransaction/commit but catch block returns "success" flash on rollback [AUD-007: existing defect, do not fix]; (4) report.delete.book: soft delete + saldo reversal; (5) monthly-closure flow; (6) WhatsApp: sleep(500), swallowed exceptions. BLOCKER: routes/web.php line 7 imports CloseTheBoxController which does not exist — pre-existing route load error (AUD-new).
- [x] D01-04 — Inspect migrations, fixtures and tests
  - Depends on: D01-03
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Database engine and test gaps recorded.
  - Evidence: 21 migrations, MySQL engine. Schema uses `double` for financial columns (debe, haber, saldo, total_*) — existing floating-point representation, do not change. Migrations use named classes (not anonymous) — Laravel 8 style; Laravel 9 supports both; no forced migration. Factories: BookFactory (requires seeded categories), CategoryFactory (empty definition), UserFactory, BusinessFactory. Tests: only ExampleTest.php stubs — no regression coverage. .env.testing not present (only .env.testing.example). No .env.testing.example deviations from spec.
- [x] D01-05 — Identify upgrade blockers
  - Depends on: D01-04
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`.
  - Acceptance: Version-specific findings cite files.
  - Evidence: L8→L9: (a) fruitcake/laravel-cors removed, use built-in `\Illuminate\Http\Middleware\HandleCors` [app/Http/Kernel.php]; (b) facade/ignition ^2 → spatie/laravel-ignition ^1; (c) laravel/sanctum ^2→^3; (d) anonymous migrations optional but recommended. L9→L10: PHP 8.1 OK; laravel/sanctum ^3→^3 (no major change); barryvdh/laravel-dompdf ^2→^3. L10→L11: PHP min 8.2 required (host is 8.1 — must use Docker PHP 8.2 image); app/Http/Kernel.php merged into bootstrap/app.php; app/Console/Kernel.php merged; Exception Handler merged; $routeMiddleware renamed to $middlewareAliases; laravel/sanctum ^4; app structure simplification (no Providers/ required). L11→L12: PHP 8.2+, minimal breaking changes. L12→L13: PHP min 8.3 (must use Docker PHP 8.3+ image); laravel/mcp available. Pre-existing: routes/web.php imports non-existent `CloseTheBoxController` — fix during L8→L9 to prevent route registration failure.
- [x] D01-06 — Verify official MCP requirements
  - Depends on: D01-05
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/MCP.md`.
  - Acceptance: Official compatibility evidence recorded.
  - Evidence: laravel/mcp documented at laravel.com/docs/mcp under Laravel 13.x. Requires Laravel 13 and PHP 8.3+. Install: `composer require laravel/mcp`. Publish routes: `php artisan vendor:publish --tag=ai-routes` → routes/ai.php. SDK generates server in app/Mcp/Servers/ by default. `make:mcp-server` and `make:mcp-tool` artisan commands. Servers extend Laravel\Mcp\Server; tools extend Laravel\Mcp\Server\Tool with handle(Request $request): Response and schema(JsonSchema $schema): array. Web servers: `Mcp::web('/path', ServerClass::class)->middleware([...])`. Sanctum auth supported natively. Architecture doc's module-nested Presentation/Mcp layout is compatible with PSR-4 App\\ autoload.
- [x] D01-07 — Confirm target and regression matrix
  - Depends on: D01-06
  - Required reading: `.opencode/skills/audit/SKILL.md`, `docs/architecture/LEGACY_MIGRATION.md`, `docs/architecture/artifacts/testing/TEST.md`.
  - Acceptance: Latest stable Laravel target and compatible supported PHP selected from official sources; record a minimal PHP/Composer/extension matrix for every major upgrade, reusing runtimes where compatible. Extend D03 with stable task IDs if newer majors are required. Target and [regression matrix](REGRESSION_MATRIX.md) approved; Pest compatibility checked without runtime dependency changes.
  - Evidence: Target: **Laravel 13** (released 2026-03-17, PHP 8.3–8.6, bug fixes Q3 2027). PHP/stage matrix: L8→L9=PHP 8.1; L9→L10=PHP 8.1; L10→L11=PHP 8.2; L11→L12=PHP 8.2; L12→L13=PHP 8.3. D03 tasks D03-02 through D03-06 cover all 5 major upgrades — no additional task IDs needed. Pest: pestphp/pest ^3 compatible with PHPUnit 11 (Laravel 11+); install Pest after L11 upgrade; use PHPUnit 9 for L8/L9 stages and PHPUnit 10 for L10. Regression matrix R01–R15 confirmed applicable and approved.

## Acceptance
All required tasks verified and evidence recorded; approved exclusions documented.

## Blockers
None recorded.
