<?php

declare(strict_types=1);

namespace App\Shared\DTOs;

use ArgumentCountError;
use Error;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use SensitiveParameter;

abstract readonly class BaseDTO
{
    public static function rules(): array
    {
        return [];
    }

    public static function messages(): array
    {
        return [];
    }

    final public static function from(#[SensitiveParameter] array $data): static
    {
        $rules = static::rules();
        if ($rules !== []) {
            $data = Validator::make($data, $rules, static::messages())->validate();
        }

        return static::withoutValidation($data);
    }

    public static function withoutValidation(#[SensitiveParameter] array $data): static
    {
        foreach (array_keys($data) as $key) {
            if (! is_string($key)) {
                throw new InvalidArgumentException('DTO fields must be named.');
            }
        }

        try {
            return new static(...$data);
        } catch (ArgumentCountError) {
            throw new InvalidArgumentException('Missing DTO fields.');
        } catch (Error $error) {
            if (str_starts_with($error->getMessage(), 'Unknown named parameter $')) {
                throw new InvalidArgumentException('Unknown DTO fields.');
            }

            throw $error;
        }
    }

    final public static function nestedRules(string $path): array
    {
        return self::prefixKeys($path, static::rules());
    }

    final public static function nestedMessages(string $path): array
    {
        return self::prefixKeys($path, static::messages());
    }

    private static function prefixKeys(string $path, array $entries): array
    {
        if ($path === '') {
            return $entries;
        }

        $nested = [];
        foreach ($entries as $key => $value) {
            $nested[$path.'.'.$key] = $value;
        }

        return $nested;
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
