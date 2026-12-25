<?php

declare(strict_types=1);

use App\Shared\DTOs\BaseDTO;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;

enum BaseDTOTestDirection: string
{
    case Income = 'ingreso';
}

final readonly class BaseDTOTestOutput extends BaseDTO
{
    public function __construct(
        public string $id,
        public ?string $label = null,
    ) {}
}

final readonly class BaseDTOTestLine extends BaseDTO
{
    public function __construct(public BaseDTOTestDirection $direction, public int $amount) {}

    public static function rules(): array
    {
        return ['direction' => ['required', 'in:ingreso', 'counted_dto_rule'], 'amount' => ['required', 'integer', 'min:1']];
    }

    public static function messages(): array
    {
        return ['direction.in' => 'Choose a supported direction.', 'amount.min' => 'Enter a positive amount.'];
    }

    public static function withoutValidation(array $data): static
    {
        return parent::withoutValidation(array_replace($data, [
            'direction' => BaseDTOTestDirection::from($data['direction']),
            'amount' => (int) $data['amount'],
        ]));
    }
}

final readonly class BaseDTOTestBatch extends BaseDTO
{
    /** @param list<BaseDTOTestLine> $lines */
    public function __construct(public array $lines) {}

    public static function rules(): array
    {
        return ['lines' => ['required', 'array', 'list'], ...BaseDTOTestLine::nestedRules('lines.*')];
    }

    public static function messages(): array
    {
        return BaseDTOTestLine::nestedMessages('lines.*');
    }

    public static function withoutValidation(array $data): static
    {
        return parent::withoutValidation(array_replace($data, [
            'lines' => array_map(BaseDTOTestLine::withoutValidation(...), $data['lines']),
        ]));
    }
}

function withBaseDTOTestValidator(?Factory $factory, Closure $test): void
{
    $previous = Facade::getFacadeApplication();
    $container = $factory === null ? null : new Container;
    $container?->instance('validator', $factory);
    Validator::clearResolvedInstance('validator');
    Facade::setFacadeApplication($container);
    try {
        $test();
    } finally {
        Validator::clearResolvedInstance('validator');
        Facade::setFacadeApplication($previous);
    }
}

it('passes only validated top-level and nested keys to typed hydration and validates each line once', function (): void {
    $validations = 0;
    $factory = new Factory(new Translator(new ArrayLoader, 'en'));
    $factory->extend('counted_dto_rule', static function () use (&$validations): bool {
        $validations++;

        return true;
    });

    withBaseDTOTestValidator($factory, function () use (&$validations): void {
        $dto = BaseDTOTestBatch::from([
            'ignored' => 'top-level',
            'lines' => [
                ['amount' => '12', 'direction' => 'ingreso', 'ignored' => 'nested'],
                ['direction' => 'ingreso', 'amount' => 3],
            ],
        ]);
        expect($validations)->toBe(2)
            ->and($dto->lines[0]->direction)->toBe(BaseDTOTestDirection::Income)
            ->and($dto->lines[0]->amount)->toBe(12)
            ->and($dto->lines[1]->amount)->toBe(3)
            ->and($dto->toArray())->toBe(['lines' => $dto->lines]);
    });
});

it('prefixes rules and messages and reports only the selected custom error messages', function (): void {
    expect(BaseDTOTestLine::nestedRules('lines.*'))->toBe([
        'lines.*.direction' => ['required', 'in:ingreso', 'counted_dto_rule'],
        'lines.*.amount' => ['required', 'integer', 'min:1'],
    ])->and(BaseDTOTestLine::nestedMessages('lines.*'))->toBe([
        'lines.*.direction.in' => 'Choose a supported direction.',
        'lines.*.amount.min' => 'Enter a positive amount.',
    ])->and(BaseDTOTestOutput::nestedRules('lines.*'))->toBe([])
        ->and(BaseDTOTestOutput::nestedMessages('lines.*'))->toBe([]);

    $factory = new Factory(new Translator(new ArrayLoader, 'en'));
    $factory->extend('counted_dto_rule', static fn (): bool => true);
    withBaseDTOTestValidator($factory, function (): void {
        try {
            BaseDTOTestBatch::from(['lines' => [['direction' => 'egreso', 'amount' => 0]]]);
            throw new LogicException('Expected validation errors.');
        } catch (ValidationException $exception) {
            expect($exception->errors())->toBe([
                'lines.0.direction' => ['Choose a supported direction.'],
                'lines.0.amount' => ['Enter a positive amount.'],
            ]);
        }
    });
});

it('hydrates no-rule outputs and explicitly trusted data without bootstrapping Laravel', function (): void {
    withBaseDTOTestValidator(null, function (): void {
        expect(BaseDTOTestOutput::rules())->toBe([])
            ->and(BaseDTOTestOutput::messages())->toBe([])
            ->and(BaseDTOTestOutput::from(['label' => null, 'id' => '42'])->toArray())->toBe(['id' => '42', 'label' => null])
            ->and(BaseDTOTestOutput::from(['id' => '42'])->label)->toBeNull()
            ->and(BaseDTOTestLine::withoutValidation(['direction' => 'ingreso', 'amount' => '12'])->amount)->toBe(12);
    });
});

it('retains named, strict constructor checks without reflection', function (): void {
    withBaseDTOTestValidator(null, function (): void {
        expect(fn () => BaseDTOTestOutput::from(['42']))->toThrow(InvalidArgumentException::class)
            ->and(fn () => BaseDTOTestOutput::from(['id' => '42', 'extra' => true]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => BaseDTOTestOutput::from([]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => BaseDTOTestOutput::withoutValidation(['id' => 42]))->toThrow(TypeError::class);
    });
});
