# Reusable upgrade runtime

## Scope
D01 selects the latest stable Laravel target using official release and upgrade guides, Composer constraints and supported PHP versions. D02 implements the local runtime; D03 reuses it. No production infrastructure changes or application refactoring.

## Implementation (D02-01)
- Verify Docker Engine and Compose availability. If unavailable, stop and request approval for an equivalent local multi-PHP setup.
- Create one development/testing Dockerfile with a PHP_VERSION build argument, one Compose configuration and a dedicated test database service matching the audited engine/version and SQL mode. Use only the PHP versions required by the matrix; no six separate Dockerfiles. Pin compatible Composer and extensions per runtime, including PDF/system dependencies when required. Keep production configuration untouched.
- Mount the checkout; isolate dependency artifacts by stage or reinstall from the current lockfile when switching PHP. Never reuse incompatible vendor binaries or caches. Cache Composer downloads, not credentials. Use a dedicated test volume and restricted account; verify effective DB host, name and credentials against the guard before migrations. If Compose uses a service hostname, explicitly validate a narrowly scoped guard change and negative cases. No production credentials or data.
- Provide a small cross-platform command interface or documented Compose commands for selecting/building PHP, Composer install/update, platform checks, Artisan and the regression suite. Use the same commands at every stage. Allow dependency downloads only during setup; deny external egress during tests and fail unexpected mocked transport calls.
- Record baseline PHP/Composer/extensions, DB identity and negative isolation checks. Do not tick D02-01 until verified.

## Per-major execution (D03)
Select the compatible runtime from D01, build only if missing, verify PHP and extensions, follow that major's official guide, update dependencies and lockfile, check platform requirements, boot/routes/config/views, run the same regression suite and affected assets. Use targeted failure output, not repeated full logs. Stop on unexplained regression or incompatible dependency; do not skip major stages or ignore platform requirements. Preserve test assertions; change test tooling only for compatibility. Record versions, commands, results and recovery point in existing task evidence/history. Reuse valid evidence on resume. Final acceptance includes a clean isolated installation and full regression on the latest stable target. No automatic production deployment.
