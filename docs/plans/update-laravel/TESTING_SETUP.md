# Local testing setup

Follow [RUNTIME_SETUP.md](RUNTIME_SETUP.md) for locked dependency installation, runtime and database provisioning, and Pest commands. Pest is required for the Laravel 8 baseline; it uses compatible PHPUnit underneath.

- Copy `.env.testing.example` to `.env.testing` only if it does not exist. Use a locally generated, testing-only `APP_KEY` and test database password; never commit either or inherit production environment variables. Use synthetic fixtures only.
- Keep the dedicated database on `127.0.0.1:3306` **from the PHP runtime**, with database `dios_vivo_testing` and a least-privilege account `dios_vivo_test` restricted to it. The Docker runtime can share the test database service's network namespace. Do not point this listener at a production server or proxy, or re-use a production volume. `localhost`, sockets, database URLs, read/write splits, and alternate ports are not supported.
- Laravel feature tests load only the repository's standalone `.env.testing`. The bootstrap rejects application-base overrides, `--env`, config caching/redirects, and unsafe effective DB configuration before configured providers or test traits run. It exposes only the guarded MySQL connection. Run guard-only tests before any database-backed suite. Do not run a destructive Artisan command to verify the guard: it applies to the test bootstrap, not to standalone Artisan. Do not use parallel database testing.
- Tests must deny external egress. Use URL-specific `Http::fake([...])` stubs for Laravel HTTP calls. The test bootstrap rejects unmatched requests and also fails teardown if application code catches the rejection. Do not use a blanket fake to hide unexpected requests. Dompdf remote assets are disabled; local assets remain available. Laravel HTTP fakes do not cover SDKs, direct Guzzle/cURL calls, or other transports; fake those independently as required by the [testing strategy](../../architecture/TESTING_STRATEGY.md).

## Pest compatibility

Use `./vendor/bin/pest` for Unit, Feature, Integration and Architecture tests. Laravel Feature tests extend the guarded `Tests\TestCase` through `tests/Pest.php`. Keep `phpunit.xml` for Pest's underlying engine; PHPUnit is a transitive dependency and has no separate suite.

| Stage | PHP | Pest and Laravel plugin |
| --- | --- | --- |
| Laravel 8.83.18 | 8.1 | Pest 1.23.1 and plugin 1.2.0 are locked and installed. Plugin 1.3.0 requires Laravel 8.83.23 or later, so it would change the framework baseline. |
| Laravel 9–11 | 8.1/8.2 | Not installed. Composer rejects the framework candidates under its advisory policy, including without Pest. |
| Laravel 12.77.0 | 8.2 | Full temporary application solve and locked audit passed with Pest 3.8.7 and plugin 3.2.0. Verify and accept on the real runtime in D03-05 before starting Laravel 13. |
| Laravel 13.46.0 | 8.3 | Full temporary application solve and locked audit passed with Pest 4.7.8 and plugin 4.1.0. Verify on the real runtime in D03-06. Pest 5 requires PHP 8.4 or later. |

Sources: [Pest package constraints](https://packagist.org/packages/pestphp/pest) and [Laravel plugin constraints](https://packagist.org/packages/pestphp/pest-plugin-laravel). This replaces the earlier runner recommendation in D01.
