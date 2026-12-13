<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Accounts\Domain\Enums\UserRole;

it('preserves the persisted admin role ID', function () {
    expect(UserRole::Admin->value)->toBe(1)
        ->and(json_encode(UserRole::Admin, JSON_THROW_ON_ERROR))->toBe('1');
});

it('recognizes only the canonical admin role ID', function (mixed $roleId, bool $isAdmin) {
    $user = new User(['rol_id' => $roleId]);

    expect($user->isAdmin())->toBe($isAdmin);
})->with([
    'admin' => [1, true],
    'legacy string admin' => ['1', true],
    'role 2' => [2, false],
    'role 3' => [3, false],
    'null role' => [null, false],
    'numeric prefix' => ['1abc', false],
    'decimal string' => ['1.0', false],
    'exponent string' => ['1e0', false],
    'whitespace' => [' 1', false],
    'boolean' => [true, false],
    'float' => [1.0, false],
]);
