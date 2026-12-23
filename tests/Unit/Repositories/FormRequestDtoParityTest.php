<?php

declare(strict_types=1);

use App\Http\Requests\RegisterMovementBatchRequest;
use App\Http\Requests\UserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Modules\Accounts\Application\Users\DTOs\CreateUserDTO;
use App\Modules\Accounts\Application\Users\DTOs\UpdateUserDTO;
use App\Modules\Accounts\Application\Users\DTOs\ChangeOwnPasswordDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginLinkInputDTO;
use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ShowWhatsAppPanelDTO;
use App\Modules\Gateway\Presentation\Http\Requests\DisconnectWhatsAppRequest;
use App\Modules\Gateway\Presentation\Http\Requests\ReconnectWhatsAppRequest;
use App\Modules\Gateway\Presentation\Http\Requests\ShowWhatsAppPanelRequest;
use App\Modules\Gateway\Presentation\Http\Requests\StartWhatsAppConnectionRequest;
use App\Modules\Gateway\Presentation\Http\Requests\StoreGatewayLoginContextRequest;
use App\Modules\Gateway\Presentation\Http\Requests\UpdateGatewayProjectSettingsRequest;
use Illuminate\Container\Container;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\PresenceVerifierInterface;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

function withFormRequestParityValidator(Closure $test): void
{
    $previous = Facade::getFacadeApplication();
    $container = new Container;
    $factory = new Factory(new Translator(new ArrayLoader, 'en'), $container);
    $container->instance('validator', $factory);
    ValidatorFacade::clearResolvedInstance('validator');
    Facade::setFacadeApplication($container);

    try {
        $test($factory);
    } finally {
        ValidatorFacade::clearResolvedInstance('validator');
        Facade::setFacadeApplication($previous);
    }
}

it('delegates shared rules and messages from data-bearing Requests to DTOs', function (): void {
    $pairs = [
        [new UserRequest, CreateUserDTO::class],
        [new UpdateUserRequest, UpdateUserDTO::class],
        [new DisconnectWhatsAppRequest, DisconnectWhatsAppDTO::class],
        [new ReconnectWhatsAppRequest, ReconnectWhatsAppDTO::class],
        [new ShowWhatsAppPanelRequest, ShowWhatsAppPanelDTO::class],
        [new UpdateGatewayProjectSettingsRequest, UpdateGatewayProjectSettingsDTO::class],
    ];

    foreach ($pairs as [$request, $dto]) {
        expect($request->rules())->toBe($dto::rules())
            ->and($request->messages())->toBe($dto::messages());
    }

    expect((new StartWhatsAppConnectionRequest)->rules())->toBe([]);

    $validated = [
        'ci' => '1', 'name' => 'n', 'last_name' => 'l', 'complement' => 'x', 'email' => 'a@b.c',
        'password' => 'secret', 'rol_id' => 2,
    ];
    $dto = CreateUserDTO::withoutValidation($validated + ['telephone' => '123']);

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

it('hydrates the same financial values from the admin Request and shared DTO', function (): void {
    $movements = [[
        'type' => 'egreso',
        'date' => '2024-01-01',
        'category_id' => 7,
        'amount' => '9999999999999999.99',
        'description' => '  café  ',
        'more_description' => [
            ['name' => '  detalle  ', 'price' => '2.125'],
            ['name' => 'exact', 'price' => '1234567890123456.000001'],
        ],
    ], [
        'type' => 'ingreso', 'date' => '2024-01-02', 'category_id' => 7, 'amount' => '0.01',
    ]];
    $form = $movements;
    $form[0]['category_id'] = '7';
    $request = RegisterMovementBatchRequest::create('/admin/book', 'POST', ['movements' => $form]);
    $user = new User;
    $user->setRawAttributes(['id' => '18446744073709551615'], sync: true);
    $request->setUserResolver(fn () => $user);
    withFormRequestParityValidator(function (Factory $factory) use ($request, $movements): void {
        $request->setValidator($factory->make($request->validationData(), $request->rules(), $request->messages()));
        $dto = $request->toDto();
        $keyed = RegisterMovementBatchDTO::from([
            'user_id' => '18446744073709551615', 'idempotency_key' => 'batch:1', 'movements' => $movements,
        ]);

        expect($request->messages())->toBe(RegisterMovementBatchDTO::messages())
            ->and($request->validated('movements.0.category_id'))->toBe('7')
            ->and($dto->user_id)->toBe($keyed->user_id)
            ->and($dto->idempotency_key)->toBeNull()
            ->and($dto->movements)->toEqual($keyed->movements)
            ->and($dto->movements[0]->type)->toBe(MovementType::Expense)
            ->and($dto->movements[0]->amount)->toBe('9999999999999999.99')
            ->and($dto->movements[0]->details[1]->price)->toBe('1234567890123456.000001');
    });
});

it('checks account presence once per request and preserves the nullable update field', function (): void {
    withFormRequestParityValidator(function (Factory $factory): void {
        $presence = Mockery::mock(PresenceVerifierInterface::class);
        $presence->shouldReceive('getCount')->once()->with('users', 'ci', '1', null, null, [])->andReturn(0);
        $presence->shouldReceive('getCount')->twice()->with('rols', 'id', 2, null, null, ['deleted_at' => 'NULL'])->andReturn(1);
        $presence->shouldReceive('getCount')->once()->with('rols', 'id', '2', null, null, ['deleted_at' => 'NULL'])->andReturn(1);
        $factory->setPresenceVerifier($presence);
        $profile = ['name' => 'n', 'last_name' => 'l', 'email' => 'updated@example.test', 'rol_id' => 2];

        $create = new UserRequest;
        $create->setValidator($factory->make($profile + [
            'ci' => '1', 'complement' => 'x', 'password' => 'synthetic', 'extra' => 'ignored',
        ], $create->rules(), $create->messages()));
        expect($create->toDto()->ci)->toBe('1');

        $update = new UpdateUserRequest;
        $update->setValidator($factory->make($profile + ['telephone' => null], $update->rules(), $update->messages()));
        expect($update->toDto()->telephone)->toBeNull();

        $direct = UpdateUserDTO::from(array_replace($profile, ['rol_id' => '2']));
        expect($direct->rol_id)->toBe(2)->and($direct->telephone)->toBeNull();
    });
});

it('rejects a scalar detail row in the structured JSON collection', function (): void {
    $request = new RegisterMovementBatchRequest;
    $user = new User;
    $user->setRawAttributes(['id' => '42'], sync: true);
    $request->setUserResolver(fn () => $user);
    $factory = new Factory(new Translator(new ArrayLoader, 'en'));
    $validator = $factory->make($request->validationData() + ['movements' => [[
        'type' => 'ingreso', 'date' => '2024-01-01', 'category_id' => 7, 'amount' => '1',
        'description' => 'memo', 'more_description' => [1],
    ]]], $request->rules(), $request->messages());

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('movements.0.more_description.0'))->toBeTrue();
});

it('normalizes accepted confirmation values when mapping WhatsApp requests', function (): void {
    withFormRequestParityValidator(function (Factory $factory): void {
        foreach ([
            [DisconnectWhatsAppRequest::class, DisconnectWhatsAppDTO::class],
            [ReconnectWhatsAppRequest::class, ReconnectWhatsAppDTO::class],
        ] as [$requestClass, $dtoClass]) {
            foreach (['yes', 'on', '1', 1, true, 'true'] as $value) {
                $input = ['confirmed' => $value];
                $request = new $requestClass;
                $request->setValidator($factory->make($input, $request->rules(), $request->messages()));
                expect($request->toDto()->confirmed)->toBeTrue()
                    ->and($dtoClass::from($input)->confirmed)->toBeTrue();
            }

            expect(fn () => $dtoClass::from(['confirmed' => false]))->toThrow(ValidationException::class);
        }
    });
});

it('falls back to WhatsApp for a removed session tab and honors a validated tab', function (): void {
    $request = new ShowWhatsAppPanelRequest;
    $session = new Store('testing', new ArraySessionHandler(1));
    $session->put('gateway_settings_tab', 'agent');
    $request->setLaravelSession($session);
    $translator = new Translator(new ArrayLoader, 'en');

    $request->setValidator(new Validator($translator, [], $request->rules()));
    expect($request->toDto()->tab)->toBe('whatsapp');

    $request->setValidator(new Validator($translator, ['tab' => 'mcp'], $request->rules()));
    expect($request->toDto()->tab)->toBe('mcp');

    withFormRequestParityValidator(function (): void {
        expect(ShowWhatsAppPanelDTO::from([])->tab)->toBe('whatsapp')
            ->and(ShowWhatsAppPanelDTO::from(['tab' => 'agent'])->tab)->toBe('whatsapp')
            ->and(fn () => ShowWhatsAppPanelDTO::from(['tab' => 'unknown']))->toThrow(ValidationException::class);
    });
});

it('maps only validated MCP settings and rejects blank credentials and query selectors', function (): void {
    $translator = new Translator(new ArrayLoader, 'en');
    $payload = ['etag' => '"mcp-2"', 'url' => 'https://gateway.example.test/mcp', '_token' => 'synthetic'];
    $request = UpdateGatewayProjectSettingsRequest::create('/admin/gateway/settings/mcp', 'PUT', $payload);
    $validator = new Validator($translator, $request->validationData(), $request->rules());
    $validator->after($request->after());
    $request->setValidator($validator);

    expect($request->toDto()->toArray())->toBe([
        'etag' => '"mcp-2"', 'url' => 'https://gateway.example.test/mcp', 'technical_credential' => null,
    ]);

    $request->request->set('technical_credential', '   ');
    $invalid = new Validator($translator, $request->validationData(), $request->rules());
    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->has('technical_credential'))->toBeTrue();

    $request->request->remove('technical_credential');
    $request->query->set('url', 'https://ignored.example.test/mcp');
    $invalid = new Validator($translator, $request->validationData(), $request->rules());
    $invalid->after($request->after());
    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->has('request'))->toBeTrue();
});

it('preserves the order of the validated Gateway link fields in the DTO', function (): void {
    $request = new StoreGatewayLoginContextRequest;
    expect($request->messages())->toBe(GatewayLoginLinkInputDTO::messages());
    $ids = [
        '11111111-1111-4111-8111-111111111111',
        '22222222-2222-4222-8222-222222222222',
        '33333333-3333-4333-8333-333333333333',
        '44444444-4444-4444-8444-444444444444',
    ];
    $challenge = str_repeat('A', 43);
    $token = implode('.', ['gw1', ...$ids, $challenge]);
    $request->query->set('token', $token);
    $translator = new Translator(new ArrayLoader, 'en');
    $validator = new Validator($translator, $request->validationData(), $request->rules());
    $validator->after($request->after());
    $request->setValidator($validator);

    $dto = $request->toDto();

    expect([$dto->project_id, $dto->integration_id, $dto->challenge_id, $dto->channel_identity_id])->toBe($ids)
        ->and($dto->challenge)->toBe($challenge)
        ->and(GatewayLoginContextDTO::rules())->toBe([]);

    $request->query->set('extra', 'unused');
    $modified = new Validator($translator, $request->validationData(), $request->rules());
    $modified->after($request->after());
    expect($modified->fails())->toBeTrue();

    withFormRequestParityValidator(function () use ($token, $ids): void {
        $prefix = implode('.', ['gw1', ...$ids]).'.';
        $lastCanonical = $prefix.str_repeat('_', 42).'8';
        expect(GatewayLoginLinkInputDTO::from(['token' => $token])->token)->toBe($token)
            ->and(GatewayLoginLinkInputDTO::from(['token' => $lastCanonical])->token)->toBe($lastCanonical);

        foreach ([
            substr($token, 0, -1).'B',
            substr($lastCanonical, 0, -1).'9',
            substr($token, 0, -1),
            $token.'=',
            'gw2'.substr($token, 3),
            str_replace($ids[0], 'not-a-uuid', $token),
        ] as $invalid) {
            expect(fn () => GatewayLoginLinkInputDTO::from(['token' => $invalid]))
                ->toThrow(ValidationException::class, 'Invalid link.');
        }
    });
});
