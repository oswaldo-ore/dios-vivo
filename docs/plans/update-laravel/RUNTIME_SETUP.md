# Reusable upgrade runtime

## Scope
D01 selects the latest stable Laravel target using official release and upgrade guides, Composer constraints and supported PHP versions. D02 implements the local runtime; D03 reuses it. No production infrastructure changes or application refactoring.

## Local Docker runtime
Use Docker Engine with the Compose v2 plugin in Linux container mode. If unavailable, request approval for an equivalent local setup. Run from a dedicated checkout without production credentials or data. The build context is only `docker/` and excludes local files. The runtime defaults to PHP 8.1 CLI (Debian Bookworm) with pinned Composer 2.11.3, `pdo_mysql`, `mbstring`, `zip`, `bcmath`, `intl`, `gd`, `exif`, XML and DejaVu fonts. The exercised report code uses Dompdf; no `wkhtmltopdf` is installed for commented-out Snappy calls.

Use the commands below in PowerShell or a POSIX shell. For a later stage set `PHP_VERSION` to the approved matrix value first (`$env:PHP_VERSION = 'X.Y'` in PowerShell; `export PHP_VERSION=X.Y` in POSIX shells). Use a distinct `-p` project name for each checkout. `--env-file .env.testing.example` keeps Compose from loading the checkout's implicit `.env`; it does not inject the example into containers.

```text
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml build app
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml run --rm deps
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml up -d --wait db
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml run --rm app composer --no-plugins check-platform-reqs --lock
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml run --rm app ./vendor/bin/pest --version
```

The networked `deps` service sees only the two manifests, a vendor volume for the selected PHP stage and a download cache. Installs start with an empty vendor tree and use the lockfile without plugins or scripts. A separate Composer command generates Pest's plugin manifest with the explicitly allowlisted plugin and Composer networking disabled. The setup lane does not load Laravel or mount Composer credentials/configuration. The offline app mounts the checkout and uses a read-only vendor volume; it rejects stale manifests or a different PHP version. Re-run `deps` after any manifest or PHP change; do not share the project name or run a dependency install concurrently with tests.

For an authorized D03 dependency update, edit the constraints for the stage, then resolve against a temporary copy of the manifests in `deps`, without installing or running application code. Replace the example package and review the resulting lockfile before adopting it; discard the candidate if the command fails. Re-run the lockfile install after adoption. Do not bypass platform or security policy checks.

```text
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml run --rm -T deps sh -ec 'd=$(mktemp -d); cp composer.json composer.lock "$d/"; cd "$d"; composer update vendor/package --with-all-dependencies --no-plugins --no-scripts --no-install --no-interaction >&2; cat composer.lock' > composer.lock.candidate
```

## Database and test isolation
Compose provisions disposable MySQL Community Server 8.0.46, pinned by digest, with a project-local volume and no published ports. The committed audit (AUD-002) does not establish the production engine/version or SQL mode; MySQL 8.0.46 is a local baseline, not verified production parity. The isolated Laravel 8 connector with the committed strict/InnoDB settings reported InnoDB and session mode `ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`. Confirm parity from separately authorized sanitized metadata before treating this lane as production-equivalent.

The DB container has no network interfaces other than loopback. `app` shares only its network namespace, and MySQL listens on `127.0.0.1:3306`. No bridge, host publishing or external egress is needed. The test user can access only `dios_vivo_testing`: the pinned MySQL image escapes the underscores in the grant. Root is local-only with a random password not supplied to the app; avoid sharing the DB initialization logs. Docker isolation does not replace the guard or fail-closed transport fakes.

Prepare `.env.testing` following [TESTING_SETUP.md](TESTING_SETUP.md), keeping any existing file intact. On a new dedicated checkout, use the example's `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=dios_vivo_testing` and `DB_USERNAME=dios_vivo_test`, with `DB_PASSWORD=test_password_local` (public disposable credential). Leave URL/socket/read/write overrides unset. For `APP_KEY`, generate a local key without booting Laravel: pass `php -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'` to `docker compose … run --rm app` and put the output in the local file. Do not put real credentials into this lane.

After verifying the guard, negative cases and external transport fakes, use the following commands. The first example is an offline Artisan framework check, not a database migration. Use the `app` service for any approved framework scripts, not the networked `deps` service. Do not run database-touching Artisan commands before verifying effective configuration; never target production.

```text
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml run --rm app php artisan --version --env=testing
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml run --rm app ./vendor/bin/pest
docker compose --env-file .env.testing.example -p dios-vivo-d02 -f docker/docker-compose.yml down
```

Use `down -v` only when deliberately deleting that project's disposable schema, current-stage dependencies and download cache.

## Per-major execution (D03)
Select the compatible runtime from [D03](D03_FRAMEWORK_UPGRADE.md), build only if missing, verify PHP and extensions, and apply the applicable official guides for all crossed majors. Update dependencies and lockfile, check platform requirements, boot/routes/config/views, and run the same regression suite and affected assets. Stop on unexplained regression or incompatible dependency. Never ignore advisory or platform requirements. Preserve test assertions; change tooling only for compatibility. Record versions, commands, results and recovery point in existing task evidence/history. Final acceptance includes a clean isolated installation and full regression on the latest stable target. No automatic production deployment.
