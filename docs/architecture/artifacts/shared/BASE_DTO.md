# BASE DTO

## Quick Contract

- **Layer / location:** Shared DTO foundation / `app/Shared/DTOs/BaseDTO.php`.
- **Purpose:** Provide the common construction and shallow serialization contract for Application DTOs.
- **Consumers:** New concrete Application DTOs extend this abstract readonly base.
- **Required API:** `from(array): static` and `toArray(): array`.
- **Allowed:** Exact constructor-name mapping, defaults, explicit nullable values and shallow public-property extraction.
- **Forbidden:** Unknown/missing fields, incompatible types, implicit coercion, recursive hydration, business validation, framework/service resolution or raw-request mass assignment.
- **Special:** Keep this intended contract aligned with the actual implementation; nested DTOs are constructed explicitly.
- **Naming:** Follow the Naming Convention section below.

## Location
`app/Shared/DTOs/BaseDTO.php`

## Naming Convention

- **File / class:** `BaseDTO.php` / abstract `BaseDTO`.
- **Namespace:** `App\\Shared\\DTOs`.
- **Public API:** Preserve the exact static `from(array $data): static` and instance `toArray(): array` method names.
- **Concrete DTOs:** Follow [DTO](../application/DTO.md): `{Feature}DTO.php`, matching class, snake_case promoted properties and matching constructor parameters.

## Rules
- All new application DTOs extend this abstract readonly base. One concrete DTO per use case.
- from(array) maps exact constructor parameter names regardless of order. Reject unknown keys, missing required keys and incompatible types; honor defaults and explicit nullable values. No implicit coercion or recursive hydration.
- Use validated, explicitly normalized data and trusted actor identity only. No mass assignment from raw requests. No business validation, framework dependency or service resolution.
- toArray returns initialized public properties shallowly; do not expose it directly as an API Resource. Never include secrets in logs.
- Implemented at `app/Shared/DTOs/BaseDTO.php`; this document describes the intended shared runtime contract. Keep behavior aligned with the implementation.

## Example
```php
<?php
declare(strict_types=1);
namespace App\Shared\DTOs;

use InvalidArgumentException;
use ReflectionClass;

abstract readonly class BaseDTO
{
    final public static function from(array $data): static
    {
        $parameters = (new ReflectionClass(static::class))
            ->getConstructor()?->getParameters() ?? [];
        $allowed = [];
        foreach ($parameters as $parameter) {
            $name = $parameter->getName();
            $allowed[$name] = true;
            if (!array_key_exists($name, $data) && !$parameter->isOptional()) {
                throw new InvalidArgumentException('Missing DTO field: '.$name);
            }
        }
        if (array_diff_key($data, $allowed) !== []) {
            throw new InvalidArgumentException('Unknown DTO fields.');
        }
        return new static(...$data);
    }

    final public function toArray(): array
    {
        return get_object_vars($this);
    }
}
```

Concrete DTOs must use public promoted typed properties, non-variadic constructors and no private state. Strict PHP constructor invocation enforces types (PHP permits int to float widening); normalize numeric strings explicitly at boundaries. Nested DTOs are constructed explicitly. Test unordered keys, defaults, null, missing/unknown keys, wrong types, inheritance and round trip.
