<?php

declare(strict_types=1);

namespace App\Shared\DTOs;

use InvalidArgumentException;
use ReflectionClass;
use SensitiveParameter;

abstract readonly class BaseDTO
{
    final public static function from(#[SensitiveParameter] array $data): static
    {
        $parameters = (new ReflectionClass(static::class))->getConstructor()?->getParameters() ?? [];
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
        return array_filter(
            get_mangled_object_vars($this),
            static fn (string $name): bool => !str_starts_with($name, "\0"),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
