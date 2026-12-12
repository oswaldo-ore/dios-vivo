# TEST

## Responsibility
Verify behavior reproducibly.

## Location
tests/{Unit,Feature,Integration,Architecture}/

## Rules
- Characterize critical legacy flows before upgrade.
- Use isolated database with production-equivalent engine and synthetic fixtures.
- Test new Actions and tools, permissions, isolation and write idempotency.
- Never weaken assertions to hide regressions.
- Record commands and results.

## Testing
Run relevant suites; Inspector supplements automated MCP tests.
