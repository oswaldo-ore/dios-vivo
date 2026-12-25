<?php

declare(strict_types=1);

use App\Mcp\Presentation\Tools\Finance\ListCategoriesTool;
use App\Mcp\Presentation\Tools\Finance\ListMovementsTool;
use App\Models\User;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Categories\Actions\SearchCategoriesAction;
use App\Modules\Finance\Application\Movements\Actions\SearchMovementsAction;
use App\Modules\Finance\Infrastructure\Repositories\CategorySearchRepository;
use App\Modules\Finance\Infrastructure\Repositories\MovementSearchRepository;
use Carbon\CarbonImmutable;
use Illuminate\Config\Repository as Config;
use Illuminate\Container\Container;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Laravel\Mcp\Request;

beforeEach(function (): void {
    $this->previousResolver = Model::getConnectionResolver();
    $this->previousFacadeApplication = Facade::getFacadeApplication();

    $pdo = new PDO('sqlite::memory:');
    $pdo->exec('PRAGMA query_only = ON');
    $pdo->sqliteCreateFunction('OCTET_LENGTH', static fn (string $text): int => strlen($text), 1);

    $connection = new class($pdo) extends SQLiteConnection
    {
        public int $extraCategories = 0;

        public function select($query, $bindings = [], $useReadPdo = true, array $fetchUsing = [])
        {
            // Query-only fixtures: no tables, migrations, records or application DB configuration.
            return parent::select(<<<SQL
                WITH RECURSIVE extra(n) AS (
                    SELECT 1 WHERE {$this->extraCategories} > 0
                    UNION ALL SELECT n + 1 FROM extra WHERE n < {$this->extraCategories}
                ), categories(id, category_id, name, is_enabled, deleted_at) AS (
                    VALUES (1, NULL, 'root', 1, NULL), (2, 1, 'child', 1, NULL),
                        (3, 1, 'disabled child', 0, NULL), (4, NULL, 'disabled root', 0, NULL),
                        (5, 4, 'child of disabled root', 1, NULL), (6, 2, 'grandchild', 1, NULL),
                        (7, NULL, 'deleted root', 1, '2026-04-01'), (8, 7, 'orphan', 1, NULL),
                        (9, 1, 'deleted child', 1, '2026-04-01')
                    UNION ALL SELECT 9 + n, NULL, 'extra root', 1, NULL FROM extra
                ), books(id, date, type, category_id, description, debe, haber, deleted_at) AS (
                    VALUES (1, '2026-04-01', 'ingreso', 1, 'root income', 0, 12.5, NULL),
                        (2, '2026-04-30', 'ingreso', 2, 'child income', 0, 12.5, NULL),
                        (3, '2026-04-30', 'egreso', 2, 'child expense', 4.05, 0, NULL),
                        (4, '2026-04-30', 'ingreso', 2, 'deleted book', 0, 12.5, '2026-04-30'),
                        (5, '2026-04-15', 'egreso', 6, 'grandchild expense', 4.05, 0, NULL),
                        (6, '2026-05-01', 'ingreso', 2, hex(zeroblob(131073)), 0, 12.5, NULL)
                )
                $query
                SQL, $bindings, $useReadPdo, $fetchUsing);
        }
    };
    $this->fixtureConnection = $connection;

    $resolver = new ConnectionResolver(['synthetic' => $connection]);
    $resolver->setDefaultConnection('synthetic');
    Model::setConnectionResolver($resolver);

    $container = new Container;
    $container->instance('validator', new Factory(new Translator(new ArrayLoader, 'en'), $container));
    $container->instance('date', new class
    {
        public function now(string $timezone): CarbonImmutable
        {
            return CarbonImmutable::parse('2026-05-01T00:30:00Z')->setTimezone($timezone);
        }
    });
    Facade::clearResolvedInstance('validator');
    Facade::clearResolvedInstance('date');
    Facade::setFacadeApplication($container);

    $this->httpRequest = new HttpRequest;
    $this->httpRequest->attributes->set(GatewayFinancialActor::class, (new User)->forceFill(['id' => 1]));
    $this->categories = new ListCategoriesTool(
        new SearchCategoriesAction(new CategorySearchRepository),
    );
    $this->movements = new ListMovementsTool(
        new SearchMovementsAction(new MovementSearchRepository),
        new Config(['app' => ['timezone' => 'America/Los_Angeles']]),
    );
});

afterEach(function (): void {
    if ($this->previousResolver === null) {
        Model::unsetConnectionResolver();
    } else {
        Model::setConnectionResolver($this->previousResolver);
    }

    Facade::clearResolvedInstance('validator');
    Facade::clearResolvedInstance('date');
    Facade::setFacadeApplication($this->previousFacadeApplication);
});

it('preserves the category tree, default visibility and strict MCP input', function (): void {
    $default = ['items' => [[
        'id' => 1,
        'name' => 'Root',
        'enabled' => true,
        'children' => [['id' => 2, 'name' => 'Child', 'enabled' => true, 'children' => []]],
    ]]];

    $all = $this->categories->handle(new Request(['include_disabled' => true]), $this->httpRequest)->getStructuredContent()['items'];
    $rejected = $this->categories->handle(new Request(['include_disabled' => null]), $this->httpRequest);

    expect($this->categories->handle(new Request, $this->httpRequest)->getStructuredContent())->toBe($default)
        ->and($this->categories->handle(new Request(['include_disabled' => false]), $this->httpRequest)->getStructuredContent())->toBe($default)
        ->and(array_column($all, 'id'))->toBe([1, 4])
        ->and(array_column($all[0]['children'], 'id'))->toBe([2, 3])
        ->and(array_column($all[1]['children'], 'id'))->toBe([5])
        ->and((string) $rejected->content())->toBe('invalid_arguments');
});

it('preserves the MCP list argument schemas and timezone-based default period', function (): void {
    $categories = $this->categories->toArray()['inputSchema'];
    $movements = $this->movements->toArray()['inputSchema'];
    $defaultPage = $this->movements->handle(new Request, $this->httpRequest)->getStructuredContent();

    expect(array_keys($categories['properties']))->toBe(['include_disabled'])
        ->and($categories['properties']['include_disabled']['default'])->toBeFalse()
        ->and(array_keys($movements['properties']))->toBe(['date_start', 'date_end', 'category_id', 'type', 'page', 'per_page'])
        ->and($movements['required'] ?? [])->toBe([])
        ->and(array_column($defaultPage['items'], 'id'))->toBe([3, 2, 5, 1])
        ->and($defaultPage['page'])->toBe(1)
        ->and($defaultPage['per_page'])->toBe(25);
});

it('translates the combined category cap into the existing MCP error', function (): void {
    $this->fixtureConnection->extraCategories = 498;
    $items = $this->categories->handle(new Request, $this->httpRequest)->getStructuredContent()['items'];

    expect($items)->toHaveCount(499)
        ->and($items[0]['children'])->toHaveCount(1)
        ->and((string) $this->categories->handle(new Request(['include_disabled' => true]), $this->httpRequest)->content())->toBe('result_limit');

    $this->fixtureConnection->extraCategories = 499;
    expect((string) $this->categories->handle(new Request, $this->httpRequest)->content())->toBe('result_limit');
});

it('preserves combined movement filters, category hierarchy, pagination and response shape', function (): void {
    $period = ['date_start' => '2026-04-01', 'date_end' => '2026-04-30'];
    $search = fn (array $input) => $this->movements->handle(new Request([...$period, ...$input]), $this->httpRequest)->getStructuredContent();

    expect($search(['category_id' => 1, 'per_page' => 1]))->toBe([
        'items' => [[
            'id' => 3,
            'date' => '2026-04-30',
            'type' => 'egreso',
            'category_id' => 2,
            'description' => 'child expense',
            'amount' => '4.05',
        ]],
        'page' => 1,
        'per_page' => 1,
        'total' => 2,
    ])->and(array_column($search(['category_id' => 1, 'per_page' => 1, 'page' => 2])['items'], 'id'))->toBe([2])
        ->and(array_column($search(['category_id' => 2, 'type' => 'ingreso'])['items'], 'id'))->toBe([2])
        ->and($search(['category_id' => 99, 'page' => 2]))->toBe(['items' => [], 'page' => 2, 'per_page' => 25, 'total' => 0])
        ->and(array_column($search(['category_id' => 0])['items'], 'id'))->toBe([3, 2, 5, 1]);
});

it('preserves movement error codes for oversized results, periods and page inputs', function (): void {
    $error = fn (array $input): string => (string) $this->movements->handle(new Request($input), $this->httpRequest)->content();

    expect($error(['date_start' => '2026-05-01', 'date_end' => '2026-05-01']))->toBe('result_limit')
        ->and($error(['date_start' => '2026-05-02', 'date_end' => '2026-05-01']))->toBe('invalid_period')
        ->and($error(['page' => '1']))->toBe('invalid_arguments');
});
