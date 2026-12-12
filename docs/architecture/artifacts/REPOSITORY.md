# REPOSITORY

## Responsibility
Encapsulate persistence.

## Location
Infrastructure/Repositories/

## Rules
- Implement domain contracts where needed.
- Own queries and writes.
- Reuse legacy models.
- Do not decide business permissions.

## Testing
Test queries, isolation and writes in isolated database.
