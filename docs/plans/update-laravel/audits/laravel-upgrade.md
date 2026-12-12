# Partial static audit
Source main 4259e971b99e1ae164084f66329ea743108e2b01. No runtime verification. Reuse these findings; inspect missing edges only.
| ID | Evidence | Risk / action |
|---|---|---|
| AUD-001 | composer.json; app/Http/Kernel.php | Laravel 8, PHP constraints, Fruitcake CORS; resolve locked dependencies and official upgrade guides. |
| AUD-002 | Book::getDetailsOfBooksByYear; MonthlyClosure::saveCloseBoxByRangeDate; CloseBox::saveCloseBoxByYear | MySQL DATE_FORMAT/IF/decimal SQL; confirm production engine/version/sql_mode. |
| AUD-003 | phpunit.xml | Original DB overrides commented; verify prepared guard and dedicated DB before tests. |
| AUD-004 | BookController::store; Book::addDebeHaberBooks; Business::updateSaldoTotal | No visible encompassing transaction; characterize partial failures, no unsolicited fix. |
| AUD-005 | BookController::transferSave; Book::transfer | Paired entries and Transaction; global balance unchanged; rollback. |
| AUD-006 | MonthlyClosureController::closeManagementConfirm; MonthlyClosure::validRangeDate | Invalid range returns without explicit rollback; characterize boundaries. |
| AUD-007 | CategoryController::destroy | Catch returns success flash; record existing defect. |
| AUD-008 | ReportBookDiaryController::deleteBook | Soft delete and signed balance reversal. |
| AUD-009 | WhatsappBussines::getImageQr; WhatsappNodeJs::sendRequest | sleep(500), JSON/PNG and swallowed exceptions; deterministic fake, no real waits. |
| AUD-010 | BusinessController::index; MonthlyClosureController::sendBooksByRangePdf | Implicit WhatsApp calls and media send; fake transport. |
| AUD-011 | BusinessController::showReportPublic; app/Console/Kernel.php | Repeated flag and daily expiry command; verify command. |
| AUD-012 | package.json; report controllers | Mix 6, DomPDF; Snappy usage inventory before removal. |
| AUD-013 | WhatsappBussines::sendTextMessage; WhatsappNodeJs::__construct | Implicit nullable parameter and direct env access; PHP 8.4/config cache risks. |
Remaining: runtime, lockfile, migrations/factories, auth policies, frontend callers, scheduler, providers/helpers, other entry points, exact package compatibility and line references. Record evidence in this report; do not duplicate. No defects fixed without approval.

## D03 dependency audit

### Objective and scope

Find the earliest installable upgrade sequence from the accepted Laravel 8 baseline to Laravel 13. Candidate Composer resolves run against temporary manifests with the security policy and platform requirements enabled. They prove dependency resolution only; the application stays on Laravel 8 until a complete candidate route is verified.

### Entry points, dependencies and impact

| Existing contract | Compatibility checks for an upgrade |
| --- | --- |
| `routes/web.php` uses `Auth::routes()` and `routes/api.php` protects `/api/user` with `auth:sanctum` | Keep compatible Laravel UI and Sanctum and retain the existing auth, profile, routing and token assertions. Check the Sanctum migration loading strategy before a clean install. |
| `app/Http/Kernel.php` registers Fruitcake CORS | Use Laravel's built-in CORS middleware if required, preserving `config/cors.php`. The [Laravel 11 guide](https://laravel.com/docs/11.x/upgrade#application-structure) explicitly supports the existing application structure; do not migrate kernels or providers merely to match a new skeleton. |
| Report controllers use Dompdf, and the test guard controls the HTTP client and Dompdf resolver | Verify local PDF images, MIME, filenames and WhatsApp media. Preserve fail-closed HTTP behavior, including swallowed failures, when adapting the test bootstrap to the new framework. |
| `2022_10_12_015021_change_email_to_businesses_table.php` alters `businesses.email` | Verify fresh MySQL migrations and retained column modifiers before removing or changing DBAL. Verify closure, balance and report queries under the existing strict session mode. |

### Verification

The required behavioral reference is the [123-test Pest baseline](../D02_REGRESSION_TESTS.md), with the guarded isolated database and no external requests. Apply all intervening [9.x](https://laravel.com/docs/9.x/upgrade), [10.x](https://laravel.com/docs/10.x/upgrade), [11.x](https://laravel.com/docs/11.x/upgrade), [12.x](https://laravel.com/docs/12.x/upgrade) and [13.x](https://laravel.com/docs/13.x/upgrade) guide checks relevant to any skipped major, even when that major cannot be installed separately.

### Findings

- **AUD-014 (confirmed, blocking the Laravel 9 stage):** A clean Composer dry run on platform PHP 8.1.34 with Laravel `^9.0`, Pest `^1.23.1`, its Laravel plugin `^1.4` and Laravel-Dompdf `^3.1` rejected Laravel 9 through `9.52.24` and advisory-affected Carbon 2 candidates. The compatible Dompdf wrapper removes the earlier Dompdf 2 constraint but does not make Laravel 9 resolvable. Command: `composer update --dry-run --no-plugins --no-scripts --no-interaction --with-all-dependencies` in the temporary manifest directory. Do not use the rejected stage as an install target.
- **AUD-015 (confirmed, blocking the Laravel 10 stage):** Composer 2.9.4 exited `2` with the same dry-run command and platform PHP 8.1.34, both with Pest 1/plugin 1.4 and with Laravel alone. Laravel candidates through `10.50.5` were rejected by advisories including `PKSA-t3j2-z489-s8s7` and `PKSA-3hwq-8887-7jyg`. Removing Pest did not remove the blocker.
- **AUD-016 (confirmed, blocking the Laravel 11 stage):** The same command exited `2` on platform PHP 8.2.0, both with Pest 3/plugin 3 and with Laravel alone. The available Laravel 11 candidates through `11.57.2` were rejected by advisories including `PKSA-q46n-4fdk-zjr4` and `PKSA-qzrn-rnz3-85w1`. Preserve the guide's migration checks without installing that major.
- **AUD-017 (confirmed, Carbon compatibility):** `composer.json` requires `jenssegers/date ^4.0`; version 4.0.0 depends on Carbon 2. Laravel 12+ requires Carbon 3. Eight Blade templates use the legacy formatter in PDFs, annual report fragments and dashboard statistics. Replace those calls with per-instance Carbon locale and translated formatting, preserving Spanish content and avoiding global locale mutation. Verify generated PDFs, report data/HTML and dashboard output with the Pest baseline.
- **AUD-018 (confirmed, Sanctum migration):** The existing `2019_12_14_000001_create_personal_access_tokens_table.php` does not define `expires_at`. [Sanctum 4.5.0 token creation](https://github.com/laravel/sanctum/blob/v4.5.0/src/HasApiTokens.php) always writes it, including when no expiry was supplied. Add the nullable indexed column in a new migration so existing tokens and fresh installs use the same schema. Verify token issuance and `/api/user` with the Pest baseline.
- **AUD-019 (verified solver candidate, Laravel 12):** The full application candidate resolved Laravel 12.77.0, Pest 3.8.7/plugin 3.2.0, Carbon 3.15.2, UI 4.6.4, Sanctum 4.5.0, Dompdf wrapper 3.1.2/Dompdf 3.1.6, Snappy wrapper 1.0.5 and Tinker 2.11.1 on simulated PHP 8.2.0. The temporary manifest removed Fruitcake CORS, Jenssegers Date and optional Facade Ignition, let Pest select Collision 8.9.6, and raised the framework, UI, Sanctum and PDF constraints. `composer update --no-install --no-scripts --no-plugins --no-interaction --with-all-dependencies` exited `0`; `composer audit --locked --format=json` exited `0` with zero advisories and zero abandoned packages. Candidate directory: `%LOCALAPPDATA%/Temp/opencode/d03-full-dependency-audit/laravel12`. No application install, boot or regression was run.
- **AUD-020 (verified solver candidate, Laravel 13):** With the same compatibility changes and Tinker `^3.2` (Tinker 2 caps Illuminate at 12), the full candidate resolved Laravel 13.46.0, Pest 4.7.8/plugin 4.1.0, Tinker 3.2.0, UI 4.6.4, Sanctum 4.5.0, Dompdf wrapper 3.1.2 and Snappy wrapper 1.0.5 on simulated PHP 8.3.0. The same update and audit commands exited `0`, with zero advisories and zero abandoned packages. Candidate directory: `%LOCALAPPDATA%/Temp/opencode/d03-full-dependency-audit/laravel13`. No application install, boot or regression was run.

### Recommendation

The approved path is **Laravel 8.83.18/PHP 8.1 → Laravel 12.77.0/PHP 8.2 → Laravel 13.46.0/PHP 8.3**. Apply the relevant Laravel 9–12 guide checks in the first jump and the Laravel 13 guide in the second. Require a clean real-runtime install, audited lockfile, schema and boot checks and all 123 accepted Pest cases plus applicable compatibility checks at each stage.
