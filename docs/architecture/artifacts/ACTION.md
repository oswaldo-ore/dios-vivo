# ACTION

## Responsibility
Execute one use case.

## Location
Application/{Context}/Actions/

## Rules
- One file per functionality; expose execute.
- Inject dependencies.
- Never query Models, Eloquent or DB directly; use repositories.
- Enforce authorization and invariants.
- Coordinate transactions and idempotency as needed.
- Split complex logic into focused methods.
- Remain transport-independent.

## Testing
Test success, failures, permissions and relevant transactional behavior.
