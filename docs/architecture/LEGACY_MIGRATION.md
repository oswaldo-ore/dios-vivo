# Legacy migration

1. Locate existing implementation and consumers.
2. Characterize behavior with regression tests.
3. Extract or reuse logic through an Action and necessary repositories.
4. Adapt original consumers when necessary; never duplicate rules.
5. Test Action and original consumer.

Only migrate functionality required by the active task. Framework upgrades do not mandate restructuring. Record unrelated defects separately.

## Database migrations

- Use Laravel Schema Builder and Blueprint when they provide equivalent database behavior. Preserve exact money, identifiers, defaults, constraints and indexes.
- Consolidate development-only migrations only when rollout evidence shows that their original entries were never applied to production or retained external databases. Prefer a direct final schema for a new database when that condition is met.
- Preserve applied migration files and data. An existing local ledger or schema may be changed only with an exact reconciliation, a verified scope and separate authorization. Verify both a fresh schema and supported upgrades using the [testing strategy](TESTING_STRATEGY.md).
