# GLOBAL HELPER

## Quick Contract

- **Layer / location:** Optional Shared helper / `app/Shared/Helpers/helpers.php`.
- **Purpose:** Host pure, generic functions only when existing PHP/Laravel utilities are insufficient.
- **Dependencies:** Framework-free PHP.
- **Allowed:** Deterministic, side-effect-free generic transformations with project-prefixed global names.
- **Forbidden:** Database, Models, authorization, business logic, service locator or side effects.
- **Special:** Optional and pending legacy audit; do not create/load during D00 or modify Composer without authorization.
- **Naming:** Follow the Naming Convention section below.

## Location
Optional `app/Shared/Helpers/helpers.php`; register in Composer autoload.files only if needed after audit.

## Naming Convention

- **File:** `app/Shared/Helpers/helpers.php` (lowercase filename is the documented PHP global-helper convention; this file remains optional and pending audit).
- **Functions:** Use unique `dios_vivo_{verb}_{subject}` names in snake_case (for example, `dios_vivo_normalize_whitespace`).
- **Namespace:** Global functions have no PHP namespace; prefix every function to avoid collisions.
- **Rule:** No class or class namespace is prescribed for this helper file.

## Current evidence
Project composer.json has no autoload.files entry. Default-branch search found framework helpers in composer.lock, not a confirmed custom global PHP helper. Manual loading remains unverified; D01 must inspect includes, providers and callers.

## Rules
Pure generic functions only; no database, models, authorization, business logic, service locator or side effects. Prefer existing PHP/Laravel utilities. Use unique project-prefixed names and snake_case for global functions. Preserve legacy behavior.

## Example
```php
<?php
declare(strict_types=1);

function dios_vivo_normalize_whitespace(string $value): string
{
    return trim(preg_replace('/\\s+/', ' ', $value) ?? $value);
}
```

Test deterministic behavior and autoloading. Do not create runtime helper or modify Composer during D00.
