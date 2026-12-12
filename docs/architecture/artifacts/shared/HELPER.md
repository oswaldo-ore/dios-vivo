# GLOBAL HELPER

## Location
Optional `app/Shared/Helpers/helpers.php`; register in Composer autoload.files only if needed after audit.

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
