<?php

declare(strict_types=1);

use App\Http\Requests\RegisterMovementBatchRequest;
use App\Mcp\Presentation\Tools\Finance\MovementWriteInput;
use App\Http\Middleware\TrimStrings;
use App\Modules\Finance\Application\Balances\DTOs\GetBalanceDTO;
use App\Modules\Finance\Application\Categories\DTOs\CategorySearchDTO;
use App\Modules\Finance\Application\Categories\DTOs\CreateCategoryDTO;
use App\Modules\Finance\Application\Movements\DTOs\MovementDTO;
use App\Modules\Finance\Application\Movements\DTOs\MovementSearchDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchResultDTO;
use App\Modules\Finance\Domain\Enums\MovementType;
use Illuminate\Container\Container;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->previousDtoValidationApp = Facade::getFacadeApplication();
    $container = new Container;
    $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en')));
    Validator::clearResolvedInstance('validator');
    Facade::setFacadeApplication($container);
});

afterEach(function (): void {
    Validator::clearResolvedInstance('validator');
    Facade::setFacadeApplication($this->previousDtoValidationApp);
});

it('hydrates search criteria without treating pagination or the trusted ID as filters', function (): void {
    expect(CategorySearchDTO::from(['user_id' => '42'])->filters)->toBe([])
        ->and(CategorySearchDTO::from(['user_id' => '42', 'include_disabled' => false])->filters)->toBe(['include_disabled' => false])
        ->and(MovementSearchDTO::from(['user_id' => '42', 'category_id' => 0, 'type' => 'egreso', 'page' => 2])->toArray())
        ->toBe(['user_id' => '42', 'filters' => ['category_id' => 0, 'type' => 'egreso'], 'page' => 2, 'per_page' => 25])
        ->and(fn () => CategorySearchDTO::from(['user_id' => '42', 'include_disabled' => '0']))
        ->toThrow(ValidationException::class)
        ->and(fn () => MovementSearchDTO::from(['user_id' => '42', 'page' => '2']))
        ->toThrow(ValidationException::class);
});

it('normalizes category names before the action and rejects invalid type, key and name', function (): void {
    $input = ['user_id' => '42', 'name' => " \u{00A0}Alimentación  ", 'type' => 'egreso', 'idempotency_key' => 'category:1'];
    expect(CreateCategoryDTO::from($input)->toArray())->toBe(array_replace($input, ['name' => 'Alimentación', 'type' => MovementType::Expense]))
        ->and(fn () => CreateCategoryDTO::from(['type' => 'income'] + $input))
        ->toThrow(ValidationException::class, 'Type must be ingreso or egreso.')
        ->and(fn () => CreateCategoryDTO::from(['idempotency_key' => 'bad key'] + $input))->toThrow(ValidationException::class)
        ->and(fn () => CreateCategoryDTO::from(['name' => "valid\u{200B}invalid"] + $input))
        ->toThrow(ValidationException::class, 'The category name must contain 1 to 255 characters after trimming and no control characters.')
        ->and(fn () => CreateCategoryDTO::from(['name' => "valid\tinvalid"] + $input))->toThrow(ValidationException::class)
        ->and(fn () => CreateCategoryDTO::from(['name' => str_repeat('ñ', 256)] + $input))->toThrow(ValidationException::class);
});

function movementInputValidationData(array $overrides = []): array
{
    return $overrides + [
        'type' => 'ingreso', 'date' => '2026-12-23', 'category_id' => 7,
        'amount' => '00001.2', 'description' => 'memo',
    ];
}

function movementBatchValidationData(array $movement): array
{
    return ['user_id' => '42', 'idempotency_key' => 'batch:validation', 'movements' => [$movement]];
}

it('uses native enum validation without coercing values and retains direct and nested messages', function (): void {
    $raw = movementInputValidationData(['type' => 'income']);
    $batch = movementBatchValidationData($raw);
    expect(Validator::make($raw, MovementDTO::rules(), MovementDTO::messages())->errors()->first('type'))
        ->toBe('Type must be ingreso or egreso.')
        ->and(Validator::make($batch, RegisterMovementBatchDTO::rules(), RegisterMovementBatchDTO::messages())
            ->errors()->first('movements.0.type'))->toBe('Type must be ingreso or egreso.')
        ->and(fn () => MovementDTO::from(movementInputValidationData(['type' => MovementType::Income])))->toThrow(ValidationException::class)
        ->and(fn () => MovementDTO::from(movementInputValidationData(['type' => 1])))->toThrow(ValidationException::class)
        ->and(fn () => MovementSearchDTO::from(['user_id' => '42', 'type' => 'income']))
        ->toThrow(ValidationException::class, 'Type must be ingreso or egreso.');
});

it('accepts omitted, empty and populated detail lists at either DTO level', function (): void {
    foreach ([[], ['more_description' => []], ['more_description' => [['name' => ' detail ', 'price' => '01']]]] as $fields) {
        $raw = movementInputValidationData($fields);
        $expected = isset($fields['more_description'][0]) ? [['name' => 'detail', 'price' => '1.00']] : [];
        $direct = MovementDTO::from($raw);
        $nested = RegisterMovementBatchDTO::from(movementBatchValidationData($raw))->movements[0];
        expect(array_map(static fn ($detail): array => $detail->toArray(), $direct->details))->toBe($expected)
            ->and(array_map(static fn ($detail): array => $detail->toArray(), $nested->details))->toBe($expected);
    }
});

it('rejects invalid detail list types and invalid list entries in Laravel', function (mixed $value): void {
    $raw = movementInputValidationData(['more_description' => $value]);

    expect(fn () => MovementDTO::from($raw))->toThrow(ValidationException::class)
        ->and(fn () => RegisterMovementBatchDTO::from(movementBatchValidationData($raw)))->toThrow(ValidationException::class);
})->with([
    'empty string' => [''],
    'blank string' => [' '],
    'null' => [null],
    'scalar' => [1],
    'map' => [['detail' => ['name' => 'memo', 'price' => '1']]],
    'sparse list' => [[2 => ['name' => 'memo', 'price' => '1']]],
    'nonobject entry' => [[1]],
]);

it('preserves historical Unicode trim bytes and enforces the existing decimal invariant and messages', function (): void {
    $text = "\u{200B}memo\u{FEFF}";
    $dto = MovementDTO::from(movementInputValidationData([
        'description' => " \u{00A0}{$text}\u{00A0}\t",
        'more_description' => [['name' => "\u{00A0}{$text}\u{00A0}", 'price' => '00001.2']],
    ]));
    expect($dto->description)->toBe($text)
        ->and($dto->details[0]->name)->toBe($text)
        ->and($dto->amount)->toBe('1.20')
        ->and($dto->details[0]->price)->toBe('1.20');

    $raw = movementInputValidationData(['amount' => '+1.20', 'description' => "\0memo", 'more_description' => [['name' => 'memo', 'price' => '0.00']]]);
    $errors = Validator::make(movementBatchValidationData($raw), RegisterMovementBatchDTO::rules(), RegisterMovementBatchDTO::messages())->errors();
    expect($errors->first('movements.0.amount'))->toBe('The amount must be a positive decimal string in the permitted range.')
        ->and($errors->first('movements.0.description'))->toBe('The description must contain at most 1000 characters after trimming and no null bytes.')
        ->and($errors->first('movements.0.more_description.0.price'))->toBe('The detail price must be a positive decimal string in the permitted range.');
});

function adminMovementJsonRequest(string $payload): RegisterMovementBatchRequest
{
    return adminMovementValidatedRequest(RegisterMovementBatchRequest::create('/admin/book', 'POST', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ], content: $payload));
}

function adminMovementValidatedRequest(RegisterMovementBatchRequest $request): RegisterMovementBatchRequest
{
    $request->setUserResolver(static fn () => new class
    {
        public function getRawOriginal(string $key): string
        {
            return '42';
        }
    });
    (new TrimStrings)->handle($request, static fn ($request) => (new ConvertEmptyStringsToNull)->handle($request, static fn ($request) => $request));
    $validator = Validator::make($request->validationData(), $request->rules(), $request->messages());
    foreach ($request->after() as $callback) {
        $validator->after($callback);
    }
    $request->setValidator($validator);

    return $request;
}

it('maps native web JSON to the shared movement contract with trusted identity', function (): void {
    $request = adminMovementJsonRequest(<<<'JSON'
        {"movements":[{"type":"egreso","date":"2024-01-01","category_id":"4","amount":"1.20","description":" raw ",
          "more_description":[{"name":" detail ","price":"3.100001"}]},
          {"type":"ingreso","date":"2024-01-02","category_id":2,"amount":"0.01","description":""}]}
        JSON);
    $dto = $request->toDto();
    expect($dto->user_id)->toBe('42')
        ->and($dto->idempotency_key)->toBeNull()
        ->and($dto->movements[0]->type)->toBe(MovementType::Expense)
        ->and($dto->movements[0]->date)->toBe('2024-01-01')
        ->and($dto->movements[0]->category_id)->toBe(4)
        ->and($dto->movements[0]->amount)->toBe('1.20')
        ->and($dto->movements[0]->description)->toBe('raw')
        ->and($dto->movements[0]->details[0]->toArray())->toBe(['name' => 'detail', 'price' => '3.100001'])
        ->and($dto->movements[1]->amount)->toBe('0.01')
        ->and($dto->movements[1]->description)->toBe('')
        ->and($dto->movements[1]->details)->toBe([]);
});

it('rejects old or spoofed native envelopes and ambiguously encoded objects', function (string $json): void {
    $request = adminMovementJsonRequest($json);

    expect(fn () => $request->validated())->toThrow(ValidationException::class);
})->with([
    'retired' => ['{"books":"[]"}'],
    'spoofed root' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1"}],"user_id":"99"}'],
    'object for list' => ['{"movements":{}}'],
    'numeric-key object for list' => ['{"movements":{"0":{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1","description":"memo"}}}'],
    'named detail list' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1","description":"memo","more_description":{"first":{"name":"fee","price":"1"}}}]}'],
    'empty object for detail list' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1","more_description":{}}]}'],
    'numeric-key object for detail list' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1","more_description":{"0":{"name":"fee","price":"1"}}}]}'],
    'positional detail entry' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1","description":"memo","more_description":[["fee","1"]]}]}'],
    'spoofed row' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1","description":"memo","user_id":"99"}]}'],
    'null key' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1"}],"idempotency_key":null}'],
    'padded key' => ['{"movements":[{"type":"ingreso","date":"2024-01-01","category_id":7,"amount":"1"}],"idempotency_key":" key "}'],
]);

it('validates structured form submissions without requiring a JSON content type', function (): void {
    $movement = ['type' => 'egreso', 'date' => '2024-01-01', 'category_id' => '7', 'amount' => '1.00', 'description' => ''];
    $request = adminMovementValidatedRequest(RegisterMovementBatchRequest::create('/admin/book', 'POST', [
        'movements' => [$movement],
    ]));

    expect($request->isJson())->toBeFalse()
        ->and($request->toDto()->movements[0]->category_id)->toBe(7)
        ->and($request->toDto()->movements[0]->description)->toBe('');
});

it('leaves category strings intact for validation and hydrates accepted IDs as integers', function (string $input, int $expected): void {
    $request = adminMovementValidatedRequest(RegisterMovementBatchRequest::create('/admin/book', 'POST', [
        'movements' => [movementInputValidationData(['category_id' => $input])],
    ]));

    expect($request->validationData()['movements'][0]['category_id'])->toBe($input)
        ->and($request->toDto()->movements[0]->category_id)->toBe($expected);
})->with([['7', 7], ['+7', 7], [(string) PHP_INT_MAX, PHP_INT_MAX]]);

it('rejects malformed admin category IDs without coercing them', function (mixed $categoryId): void {
    $request = adminMovementJsonRequest(json_encode([
        'movements' => [movementInputValidationData(['category_id' => $categoryId])],
    ], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

    expect(fn () => $request->validated())->toThrow(ValidationException::class);
})->with([[true], [false], [1.0], [1.5], ['1.0'], ['1e0'], ['01'], ['9223372036854775808'], [0], [-1]]);

it('preserves the MCP integer type in raw JSON and the SDK fallback', function (mixed $categoryId): void {
    $arguments = movementBatchValidationData(movementInputValidationData(['category_id' => $categoryId]));
    $wire = json_encode(['params' => ['arguments' => $arguments]], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
    $expected = is_int($categoryId) ? $arguments : null;

    expect(MovementWriteInput::decodeArguments($arguments))->toBe($expected)
        ->and(MovementWriteInput::decodeArguments($arguments, $wire))->toBe($expected);
})->with([[7], ['7'], [1.0], [true], ['9223372036854775808']]);

it('rejects query idempotency keys and caller-supplied actor fields instead of silently using or ignoring them', function (string $query, array $overrides, string $field): void {
    $request = adminMovementValidatedRequest(RegisterMovementBatchRequest::create('/admin/book'.$query, 'POST', [
        'movements' => [movementInputValidationData()],
    ] + $overrides));

    expect($request->validationData()['user_id'])->toBe('42')
        ->and($request->validationData()['idempotency_key'] ?? null)->toBe($overrides['idempotency_key'] ?? null);
    try {
        $request->validated();
        $this->fail('Expected transport validation to fail.');
    } catch (ValidationException $failure) {
        expect($failure->errors())->toHaveKey($field);
    }
})->with([
    'query-only key' => ['?idempotency_key=retry', [], 'idempotency_key'],
    'query key competing with valid body key' => ['?idempotency_key=retry', ['idempotency_key' => 'body:retry'], 'idempotency_key'],
    'query actor' => ['?user_id=99', [], 'request'],
    'explicit null body actor' => ['', ['user_id' => null], 'request'],
]);

it('requires a nonempty batch and preserves the exact shared ledger ceiling', function (): void {
    $movement = ['type' => 'ingreso', 'date' => '2024-01-01', 'category_id' => 7, 'description' => ''];
    $input = static fn (array $movements): array => ['user_id' => '42', 'movements' => $movements];
    expect(fn () => RegisterMovementBatchDTO::from($input([])))->toThrow(ValidationException::class)
        ->and(RegisterMovementBatchDTO::from($input([$movement + ['amount' => '9999999999999999.99']]))
            ->movements[0]->amount)->toBe('9999999999999999.99')
        ->and(fn () => RegisterMovementBatchDTO::from($input([$movement + ['amount' => '1e-3']])))->toThrow(ValidationException::class)
        ->and(fn () => RegisterMovementBatchDTO::from($input([$movement + ['amount' => '10000000000000000']])))->toThrow(ValidationException::class)
        ->and(fn () => RegisterMovementBatchDTO::from($input([$movement + ['amount' => 70_368_744_177_664.0]])))->toThrow(ValidationException::class);
});

it('rejects nonpositive movement amounts for both channels', function (int|string $amount): void {
    $movement = movementInputValidationData(['amount' => $amount]);

    expect(fn () => RegisterMovementBatchDTO::from(['user_id' => '42', 'movements' => [$movement]]))
        ->toThrow(ValidationException::class);
})->with([[-1], ['-1.2e0'], [0], ['-0.0']]);

it('does not require validation rules for a verified balance actor or for movement results', function (): void {
    expect(GetBalanceDTO::rules())->toBe([])
        ->and(GetBalanceDTO::from(['user_id' => '42'])->user_id)->toBe('42')
        ->and(RegisterMovementBatchResultDTO::rules())->toBe([])
        ->and(RegisterMovementBatchResultDTO::from(['movement_ids' => ['9'], 'net' => '0.10', 'balance' => null])->net)->toBe('0.10');
});

it('accepts the exact unsigned actor ceiling for each write input', function (): void {
    $actor = '18446744073709551615';
    $category = ['name' => 'Food', 'type' => 'egreso', 'idempotency_key' => 'category:1'];
    $batch = movementBatchValidationData(movementInputValidationData());

    expect(CreateCategoryDTO::from(['user_id' => $actor] + $category)->user_id)->toBe($actor)
        ->and(RegisterMovementBatchDTO::from(['user_id' => $actor] + $batch)->user_id)->toBe($actor);
});

it('rejects noncanonical or out-of-range actor IDs in each write input', function (mixed $actor): void {
    $trusted = ['user_id' => $actor];
    $category = ['name' => 'Food', 'type' => 'egreso', 'idempotency_key' => 'category:1'];
    $batch = movementBatchValidationData(movementInputValidationData());

    expect(fn () => CreateCategoryDTO::from($trusted + $category))->toThrow(ValidationException::class)
        ->and(fn () => RegisterMovementBatchDTO::from($trusted + $batch))->toThrow(ValidationException::class);
})->with([[1], ['0'], ['01'], [' 1'], ['1e1'], ['18446744073709551616']]);

it('validates real calendar days in both search date fields', function (): void {
    expect(MovementSearchDTO::from(['user_id' => '42', 'date_start' => '0001-01-01', 'date_end' => '2024-02-29'])->filters)
        ->toBe(['date_start' => '0001-01-01', 'date_end' => '2024-02-29'])
        ->and(fn () => MovementSearchDTO::from(['user_id' => '42', 'date_start' => '0000-01-01']))->toThrow(ValidationException::class)
        ->and(fn () => MovementSearchDTO::from(['user_id' => '42', 'date_end' => '2026-02-29']))->toThrow(ValidationException::class);
});
