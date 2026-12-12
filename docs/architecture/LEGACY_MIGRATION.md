# Legacy migration

1. Locate existing implementation and consumers.
2. Characterize behavior with regression tests.
3. Extract or reuse logic through an Action and necessary repositories.
4. Adapt original consumers when necessary; never duplicate rules.
5. Test Action and original consumer.

Only migrate functionality required by the active task. Framework upgrades do not mandate restructuring. Record unrelated defects separately.
