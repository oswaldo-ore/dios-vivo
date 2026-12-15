# DOMAIN CONTRACT

## Quick Contract

- **Layer / location:** Domain / `app/Modules/{Module}/Domain/Contracts/`.
- **Purpose:** Describe a domain capability or role that does not define persistence.
- **Dependencies:** Domain types and framework-free PHP only.
- **Special:** Persistence interfaces follow [Repository Contract](REPOSITORY_CONTRACT.md); use-case technical ports follow [Application Contract](../application/APPLICATION_CONTRACT.md).
- **Naming:** Follow the Naming Convention section below.

## Naming Convention

- **File / interface:** Name a new interface `{DomainCapability}Interface.php` / `{DomainCapability}Interface`. Preserve established legacy or external names until explicitly migrated.
- **Namespace:** `App\Modules\{Module}\Domain\Contracts`.
- **Methods:** Use camelCase names that express the domain capability.

## Rules

Keep the contract independent of Laravel, persistence and transport. A contract that identifies an actor does not by itself grant authorization.
