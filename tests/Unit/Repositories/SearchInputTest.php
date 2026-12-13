<?php

declare(strict_types=1);

use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Application\Categories\DTOs\CategorySearchDTO;
use App\Modules\Finance\Application\Movements\DTOs\MovementSearchDTO;
use App\Shared\DTOs\BaseDTO;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;

it('maps only supplied filter keys and preserves explicit null in Finance DTOs', function (): void {
    $actor = new FinancialActor('42');

    expect(CategorySearchDTO::fromValidated($actor, [])->filters)->toBe([])
        ->and(CategorySearchDTO::fromValidated($actor, ['include_disabled' => null])->filters)
        ->toBe(['include_disabled' => null])
        ->and(MovementSearchDTO::fromValidated($actor, ['page' => 2])->filters)->toBe([])
        ->and(MovementSearchDTO::fromValidated($actor, ['type' => null, 'category_id' => 0])->movementFilters())
        ->toBe(['type' => null, 'category_id' => 0]);
});

it('uses search DTO rules and messages in a FormRequest and maps validated optional controls', function (): void {
    $container = new Container;
    $validator = new Factory(new Translator(new ArrayLoader, 'en'), $container);
    $container->instance(ValidationFactory::class, $validator);
    $request = ExampleIncomeSearchRequest::create('/', 'GET', [
        'amount' => null,
        'sort' => ['amount' => 'desc', 'id' => 'asc'],
        'paginate' => '0',
        'page' => '2',
        'per_page' => '10',
    ])->setContainer($container);
    $request->validateResolved();
    $dto = ExampleIncomeSearchDTO::fromValidated($request->validated());

    expect($request->rules())->toBe(ExampleIncomeSearchDTO::rules())
        ->and($request->messages())->toBe(ExampleIncomeSearchDTO::messages())
        ->and($dto->toArray())->toBe([
            'filters' => ['amount' => null],
            'sort' => ['amount' => 'desc', 'id' => 'asc'],
            'paginate' => false,
            'page' => 2,
            'per_page' => 10,
        ])
        ->and(ExampleIncomeSearchDTO::fromValidated([])->filters)->toBe([]);

    $errors = $validator->make(
        ['amount' => 'invalid', 'sort' => ['amount' => 'ascending'], 'paginate' => 'wrong', 'page' => 0, 'per_page' => 101],
        $request->rules(),
        $request->messages(),
    )->errors();

    expect(array_keys($errors->toArray()))->toBe(['amount', 'paginate', 'page', 'per_page', 'sort.amount'])
        ->and($errors->first('sort.amount'))->toBe('Use asc or desc.');
});

final class ExampleIncomeSearchRequest extends FormRequest
{
    public function rules(): array
    {
        return ExampleIncomeSearchDTO::rules();
    }

    public function messages(): array
    {
        return ExampleIncomeSearchDTO::messages();
    }
}

final readonly class ExampleIncomeSearchDTO extends BaseDTO
{
    public function __construct(
        public array $filters,
        public array $sort,
        public bool $paginate,
        public int $page,
        public int $per_page,
    ) {}

    public static function fromValidated(array $data): self
    {
        return new self(
            filters: array_intersect_key($data, ['amount' => true]),
            sort: $data['sort'] ?? [],
            paginate: (bool) ($data['paginate'] ?? true),
            page: (int) ($data['page'] ?? 1),
            per_page: (int) ($data['per_page'] ?? 20),
        );
    }

    public static function rules(): array
    {
        return [
            'amount' => ['nullable', 'integer'],
            'sort' => ['sometimes', 'array'],
            'sort.*' => ['required', 'in:asc,desc'],
            'paginate' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public static function messages(): array
    {
        return ['sort.*.in' => 'Use asc or desc.'];
    }
}
