<?php

declare(strict_types=1);

use App\Http\Requests\UserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Modules\Accounts\Application\Users\DTOs\CreateUserDTO;
use App\Modules\Accounts\Application\Users\DTOs\UpdateUserDTO;
use App\Modules\Accounts\Application\Users\DTOs\ChangeOwnPasswordDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\StartWhatsAppConnectionDTO;
use App\Modules\Gateway\Presentation\Http\Requests\DisconnectWhatsAppRequest;
use App\Modules\Gateway\Presentation\Http\Requests\ReconnectWhatsAppRequest;
use App\Modules\Gateway\Presentation\Http\Requests\StartWhatsAppConnectionRequest;

it('delegates rules and messages from all data-bearing Requests to DTOs', function (): void {
    $pairs = [
        [new UserRequest, CreateUserDTO::class],
        [new UpdateUserRequest, UpdateUserDTO::class],
        [new StartWhatsAppConnectionRequest, StartWhatsAppConnectionDTO::class],
        [new DisconnectWhatsAppRequest, DisconnectWhatsAppDTO::class],
        [new ReconnectWhatsAppRequest, ReconnectWhatsAppDTO::class],
    ];

    foreach ($pairs as [$request, $dto]) {
        expect($request->rules())->toBe($dto::rules())
            ->and($request->messages())->toBe($dto::messages());
    }

    $validated = [
        'ci' => '1', 'name' => 'n', 'last_name' => 'l', 'complement' => 'x', 'email' => 'a@b.c',
        'password' => 'secret', 'rol_id' => 2,
    ];
    $dto = CreateUserDTO::from($validated + ['telephone' => '123']);

    expect($dto->toArray())->toBe([
        'ci' => '1', 'name' => 'n', 'last_name' => 'l', 'complement' => 'x',
        'email' => 'a@b.c', 'password' => 'secret', 'rol_id' => 2,
        'telephone' => '123',
    ])->and(UpdateUserDTO::rules())->toBe([
        'name' => 'required|string',
        'last_name' => 'required|string',
        'email' => 'required|email',
        'telephone' => 'nullable|string',
        'rol_id' => 'required|integer|exists:rols,id,deleted_at,NULL',
    ])
        ->and(UpdateUserDTO::messages())->toBe([])
        ->and(ChangeOwnPasswordDTO::rules())->toBe([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'max:72'],
        ])->and(ChangeOwnPasswordDTO::messages())->toBe([]);
});
