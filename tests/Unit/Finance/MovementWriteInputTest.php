<?php

declare(strict_types=1);

use App\Mcp\Presentation\Tools\Finance\MovementWriteInput;
use App\Mcp\Presentation\Tools\Finance\RegisterMovementsTool;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Movements\Actions\RegisterMovementBatchAction;
use App\Modules\Finance\Application\Movements\Actions\RegisterMovementAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Application\Movements\Services\MovementBatchIdempotency;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use Illuminate\Container\Container;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

function movementWriteArguments(array $changes = []): array
{
    return ['idempotency_key' => 'synthetic:batch', 'movements' => [array_replace([
        'type' => 'ingreso', 'date' => '2024-02-29', 'category_id' => 7, 'amount' => '0.10', 'description' => 'memo',
    ], $changes)]];
}

it('emits closed nested batch schemas using the installed SDK without patterns', function (): void {
    $tool = new RegisterMovementsTool(new RegisterMovementBatchAction(
        new RegisterMovementAction(Mockery::mock(BookRepositoryInterface::class)),
        Mockery::mock(BusinessRepositoryInterface::class),
        Mockery::mock(CategoryRepositoryInterface::class),
        new MovementBatchIdempotency(Mockery::mock(IdempotencyRepositoryInterface::class)),
    ));
    $entry = $tool->toArray();
    $input = $entry['inputSchema'];
    $movements = $input['properties']['movements'];
    $movement = $movements['items'];
    $details = $movement['properties']['more_description'];

    expect($entry['name'])->toBe('register_movements')
        ->and($entry['_meta']['gateway/managed-idempotency-key'])->toBeTrue()
        ->and($entry['annotations']['idempotentHint'])->toBeTrue()
        ->and($input['additionalProperties'])->toBeFalse()
        ->and($input['required'])->toBe(['idempotency_key', 'movements'])
        ->and($movements['type'])->toBe('array')
        ->and($movements['minItems'])->toBe(1)
        ->and($movement['additionalProperties'])->toBeFalse()
        ->and($movement['required'])->toBe(['type', 'date', 'category_id', 'amount'])
        ->and($movement['properties']['type']['enum'])->toBe(['ingreso', 'egreso'])
        ->and($movement['properties']['amount']['type'])->toBe('string')
        ->and($details['type'])->toBe('array')
        ->and($details['items']['additionalProperties'])->toBeFalse()
        ->and($details['items']['required'])->toBe(['name', 'price'])
        ->and($details['items']['properties']['price']['type'])->toBe('string')
        ->and($entry['outputSchema']['properties']['movement_ids']['items']['type'])->toBe('string')
        ->and($entry['outputSchema']['properties']['balance']['type'])->toBe('string')
        ->and(json_encode($entry, JSON_THROW_ON_ERROR))->not->toContain('"pattern"');
});

it('preserves ordered string amounts and optional details for the shared action', function (): void {
    $args = movementWriteArguments(['more_description' => [['name' => 'first', 'price' => '2.10'], ['name' => 'second', 'price' => '1']]]);
    $args['movements'][] = movementWriteArguments()['movements'][0];
    $body = json_encode(['params' => ['arguments' => $args]], JSON_THROW_ON_ERROR);

    expect(MovementWriteInput::decodeArguments($args, $body))->toBe($args)
        ->and(MovementWriteInput::decodeArguments($args))->toBe($args);
});

it('rejects invalid actors or arguments without dispatching the write', function (array $args, string $actorId = '7', string $error = 'invalid_arguments'): void {
    $wire = json_encode(['params' => ['arguments' => $args]], JSON_THROW_ON_ERROR);
    $tool = new RegisterMovementsTool(new RegisterMovementBatchAction(
        new RegisterMovementAction(Mockery::mock(BookRepositoryInterface::class)),
        Mockery::mock(BusinessRepositoryInterface::class),
        Mockery::mock(CategoryRepositoryInterface::class),
        new MovementBatchIdempotency(Mockery::mock(IdempotencyRepositoryInterface::class)),
    ));
    $http = HttpRequest::create('/mcp/dios-vivo', 'POST', content: $wire);
    $actor = Mockery::mock(GatewayFinancialActor::class);
    $actor->shouldReceive('gatewayActorId')->andReturn($actorId);
    $http->attributes->set(GatewayFinancialActor::class, $actor);
    $previous = Facade::getFacadeApplication();
    $container = new Container;
    $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en')));
    Validator::clearResolvedInstance('validator');
    Facade::setFacadeApplication($container);
    try {
        $response = $tool->handle(new Request($args), $http);
        expect(MovementWriteInput::decodeArguments([], $wire))->toBe($args)
            ->and($response->isError())->toBeTrue()
            ->and($response->content()->toArray())->toBe(['type' => 'text', 'text' => $error]);
    } finally {
        Validator::clearResolvedInstance('validator');
        Facade::setFacadeApplication($previous);
    }
})->with([
    [movementWriteArguments() + ['actor' => 1]],
    [movementWriteArguments() + ['user_id' => '99']],
    [movementWriteArguments(['actor' => 1])],
    [movementWriteArguments(['more_description' => [['name' => 'detail', 'price' => '1', 'actor' => 1]]])],
    [movementWriteArguments(['amount' => 1])],
    [movementWriteArguments(['amount' => '+1.20'])],
    [movementWriteArguments(['type' => 1])],
    [movementWriteArguments(['type' => 'income'])],
    [movementWriteArguments(['more_description' => [['name' => 'detail', 'price' => '0.00']]])],
    [['idempotency_key' => 'valid', 'movements' => []]],
    [['idempotency_key' => 'not valid', 'movements' => movementWriteArguments()['movements']]],
    [array_diff_key(movementWriteArguments(), ['idempotency_key' => true])],
    [['idempotency_key' => ''] + movementWriteArguments()],
    [['idempotency_key' => null] + movementWriteArguments()],
    [movementWriteArguments(), '18446744073709551616', 'actor_required'],
    [movementWriteArguments(['amount' => '+1.20']), '18446744073709551616'],
]);

it('hydrates the same normalized movements with or without a supplied key and rejects an invalid supplied key', function (): void {
    $input = ['user_id' => '42'] + movementWriteArguments([
        'amount' => '9999999999999999.99',
        'description' => " \u{00A0} ",
        'more_description' => [['name' => ' detail ', 'price' => '0.123456']],
    ]);
    $unkeyed = array_diff_key($input, ['idempotency_key' => true]);
    $previous = Facade::getFacadeApplication();
    $container = new Container;
    $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en')));
    Validator::clearResolvedInstance('validator');
    Facade::setFacadeApplication($container);

    try {
        $keyed = RegisterMovementBatchDTO::from($input);
        $admin = RegisterMovementBatchDTO::from($unkeyed);
        expect($admin->idempotency_key)->toBeNull()
            ->and($admin->movements)->toEqual($keyed->movements)
            ->and($admin->movements[0]->amount)->toBe('9999999999999999.99')
            ->and($admin->movements[0]->description)->toBe('')
            ->and($admin->movements[0]->details[0]->toArray())->toBe(['name' => 'detail', 'price' => '0.123456']);
        unset($unkeyed['movements'][0]['description']);
        expect(RegisterMovementBatchDTO::from($unkeyed)->movements[0]->description)->toBe('');

        foreach ([null, '', 'bad/key'] as $key) {
            expect(fn () => RegisterMovementBatchDTO::from(['idempotency_key' => $key] + $unkeyed))
                ->toThrow(ValidationException::class);
        }
    } finally {
        Validator::clearResolvedInstance('validator');
        Facade::setFacadeApplication($previous);
    }
});

it('rejects numeric-key objects and empty objects as wire arrays even when SDK decoding loses the difference', function (): void {
    $args = movementWriteArguments(['more_description' => (object) []]);
    $body = json_encode(['params' => ['arguments' => $args]], JSON_THROW_ON_ERROR);
    expect(MovementWriteInput::decodeArguments(json_decode($body, true)['params']['arguments'], $body))->toBeNull();

    $args['movements'] = (object) movementWriteArguments()['movements'];
    $body = json_encode(['params' => ['arguments' => $args]], JSON_THROW_ON_ERROR);
    expect(MovementWriteInput::decodeArguments(json_decode($body, true)['params']['arguments'], $body))->toBeNull();

    $args = movementWriteArguments(['more_description' => []]);
    $body = json_encode(['params' => ['arguments' => $args]], JSON_THROW_ON_ERROR);
    expect(MovementWriteInput::decodeArguments([], $body))->toBe($args);

    $args['movements'][0]['more_description'] = [['detail', '0.10']];
    $body = json_encode(['params' => ['arguments' => $args]], JSON_THROW_ON_ERROR);
    expect(MovementWriteInput::decodeArguments([], $body))->toBeNull();

    $args['movements'][0]['more_description'] = null;
    $body = json_encode(['params' => ['arguments' => $args]], JSON_THROW_ON_ERROR);
    expect(MovementWriteInput::decodeArguments([], $body))->toBeNull();
});
