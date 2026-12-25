<?php

declare(strict_types=1);

use App\Mcp\Presentation\Tools\Finance\ListMovementsTool;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Date;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\ToolInvoker;
use Laravel\Mcp\Transport\JsonRpcRequest;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    expect(Book::withTrashed()->exists())->toBeFalse();
    $this->movementActor = User::query()->create([
        'name' => 'Synthetic',
        'last_name' => 'Actor',
        'email' => 'list-movements-actor@example.test',
        'ci' => 'list-movements-actor',
        'telephone' => '0000000000',
        'password' => 'synthetic-unused-password',
    ]);
    $this->movementHttpRequest = $this->app->make(HttpRequest::class);
    $this->movementHttpRequest->attributes->set(GatewayFinancialActor::class, $this->movementActor);
    $this->movementTool = $this->app->make(ListMovementsTool::class);
    Date::setTestNow(new DateTimeImmutable('2026-05-01T00:30:00Z'));
    $this->beforeApplicationDestroyed(static fn () => Date::setTestNow());
});

function listMovementsCategory(string $name, ?Category $parent = null): Category
{
    return Category::query()->create(['name' => $name, 'category_id' => $parent?->id]);
}

function listMovementsBook(User $actor, Category $category, string $date, string $type = 'ingreso'): Book
{
    return Book::query()->create([
        'date' => $date,
        'type' => $type,
        'description' => 'Synthetic '.$type,
        'category_id' => $category->id,
        'user_id' => $actor->id,
        'haber' => $type === 'ingreso' ? '12.30' : '0.00',
        'debe' => $type === 'egreso' ? '4.05' : '0.00',
    ]);
}

it('describes the optional schema and returns a structured empty default page', function (): void {
    $schema = $this->movementTool->toArray();
    expect($schema['name'])->toBe('list_movements')
        ->and(array_keys($schema['inputSchema']['properties']))
        ->toBe(['date_start', 'date_end', 'category_id', 'type', 'page', 'per_page'])
        ->and($schema['inputSchema']['required'] ?? [])->toBe([]);

    $response = $this->movementTool->handle(new Request, $this->movementHttpRequest);
    expect($response)->toBeInstanceOf(ResponseFactory::class)
        ->and($response->getStructuredContent())
        ->toBe(['items' => [], 'page' => 1, 'per_page' => 25, 'total' => 0]);
});

it('uses the configured calendar timezone and correct defaults for omitted date endpoints', function (): void {
    $this->app->make('config')->set('app.timezone', 'America/Los_Angeles');
    $category = listMovementsCategory('Category');
    foreach (['2026-03-11', '2026-03-12', '2026-03-31', '2026-04-01', '2026-04-10', '2026-04-30', '2026-05-01'] as $date) {
        listMovementsBook($this->movementActor, $category, $date);
    }

    $dates = fn (array $input): array => array_column(
        $this->movementTool->handle(new Request($input), $this->movementHttpRequest)->getStructuredContent()['items'],
        'date',
    );

    expect($dates([]))->toBe(['2026-04-30', '2026-04-10', '2026-04-01'])
        ->and($dates(['date_start' => '2026-04-10']))->toBe(['2026-04-30', '2026-04-10'])
        ->and($dates(['date_end' => '2026-04-10']))->toBe(['2026-04-10', '2026-04-01', '2026-03-31', '2026-03-12']);
});

it('returns decimal amounts and stable pages by date then descending ID', function (): void {
    $category = listMovementsCategory('Category');
    $early = listMovementsBook($this->movementActor, $category, '2026-04-01');
    $lateIncome = listMovementsBook($this->movementActor, $category, '2026-04-30');
    $lateExpense = listMovementsBook($this->movementActor, $category, '2026-04-30', 'egreso');
    listMovementsBook($this->movementActor, $category, '2026-04-30')->delete();

    $filters = ['date_start' => '2026-04-01', 'date_end' => '2026-04-30', 'per_page' => 1];
    $page = fn (array $input): array => $this->movementTool->handle(new Request($input), $this->movementHttpRequest)->getStructuredContent();
    expect($page($filters))->toBe([
        'items' => [[
            'id' => $lateExpense->id,
            'date' => '2026-04-30',
            'type' => 'egreso',
            'category_id' => $category->id,
            'description' => 'Synthetic egreso',
            'amount' => '4.05',
        ]],
        'page' => 1,
        'per_page' => 1,
        'total' => 3,
    ])->and($page([...$filters, 'page' => 2])['items'][0]['id'])->toBe($lateIncome->id)
        ->and($page([...$filters, 'page' => 3])['items'][0]['id'])->toBe($early->id)
        ->and($page([...$filters, 'page' => 1000, 'per_page' => 100]))
        ->toBe(['items' => [], 'page' => 1000, 'per_page' => 100, 'total' => 3])
        ->and($page([...$filters, 'type' => 'ingreso'])['items'][0]['amount'])->toBe('12.30')
        ->and($page([...$filters, 'type' => 'egreso'])['total'])->toBe(1);
});

it('keeps the complete structured page within the Gateway wire budget or returns an explicit limit', function (): void {
    $category = listMovementsCategory('Synthetic long movements');
    $first = listMovementsBook($this->movementActor, $category, '2026-04-30');
    $second = listMovementsBook($this->movementActor, $category, '2026-04-30');
    $description = str_repeat('💰', 40_000);
    $first->update(['description' => $description]);
    $second->update(['description' => $description]);

    $invoke = function (int $perPage): string {
        $call = new JsonRpcRequest(1, 'tools/call', ['arguments' => ['per_page' => $perPage]]);
        $this->app->instance('mcp.request', $call->toRequest());

        try {
            return (new ToolInvoker)->invoke($this->movementTool, $call)->toJson();
        } finally {
            $this->app->forgetInstance('mcp.request');
        }
    };
    $one = $invoke(1);
    $result = json_decode($one, true, flags: JSON_THROW_ON_ERROR)['result'];
    expect(strlen($one))->toBeLessThan(262_144)
        ->and($result['isError'])->toBeFalse()
        ->and($result['structuredContent']['items'][0]['description'])->toBe($description)
        ->and(strlen($result['content'][0]['text']))->toBeLessThan(100);

    $result = json_decode($invoke(2), true, flags: JSON_THROW_ON_ERROR)['result'];
    expect($result['isError'])->toBeTrue()
        ->and($result['content'][0]['text'])->toBe('result_limit')
        ->and($result)->not->toHaveKey('structuredContent');

    $second->update(['description' => str_repeat('a', 262_145)]);
    $result = json_decode($invoke(1), true, flags: JSON_THROW_ON_ERROR)['result'];
    expect($result['isError'])->toBeTrue()
        ->and($result['content'][0]['text'])->toBe('result_limit');
});

it('selects immediate active children for any root and itself for non-roots without changing all-category history', function (): void {
    $unrelated = listMovementsCategory('Unrelated root');
    $root = listMovementsCategory('Filtered root');
    $leaf = listMovementsCategory('Child', $root);
    $grandchild = listMovementsCategory('Grandchild', $leaf);
    $deletedChild = listMovementsCategory('Deleted child', $root);
    $deletedRoot = listMovementsCategory('Deleted root');
    $activeUnderDeletedRoot = listMovementsCategory('Child of deleted root', $deletedRoot);
    $date = '2026-04-15';
    $unrelatedBook = listMovementsBook($this->movementActor, $unrelated, $date);
    $rootBook = listMovementsBook($this->movementActor, $root, $date);
    $childBook = listMovementsBook($this->movementActor, $leaf, $date);
    $grandchildBook = listMovementsBook($this->movementActor, $grandchild, $date);
    $deletedCategoryBook = listMovementsBook($this->movementActor, $deletedChild, $date);
    $bookUnderDeletedRoot = listMovementsBook($this->movementActor, $activeUnderDeletedRoot, $date);
    $deletedChild->delete();
    $deletedRoot->delete();

    $ids = fn (int $categoryId): array => array_column($this->movementTool->handle(new Request([
        'date_start' => $date, 'date_end' => $date, 'category_id' => $categoryId,
    ]), $this->movementHttpRequest)->getStructuredContent()['items'], 'id');

    expect($ids($root->id))->toBe([$childBook->id])
        ->and($ids($leaf->id))->toBe([$childBook->id])
        ->and($ids($deletedRoot->id))->toBe([])
        ->and($ids($deletedChild->id))->toBe([])
        ->and($ids(PHP_INT_MAX))->toBe([])
        ->and($ids(0))->toBe([
            $bookUnderDeletedRoot->id, $deletedCategoryBook->id, $grandchildBook->id,
            $childBook->id, $rootBook->id, $unrelatedBook->id,
        ]);
});

it('accepts 366 included days and rejects invalid, reversed, or wider periods', function (): void {
    $response = $this->movementTool->handle(new Request(['date_start' => '2024-01-01', 'date_end' => '2024-12-31']), $this->movementHttpRequest);
    expect($response)->toBeInstanceOf(ResponseFactory::class);

    foreach ([
        ['date_start' => '2024-01-01', 'date_end' => '2025-01-01'],
        ['date_start' => '2026-04-02', 'date_end' => '2026-04-01'],
        ['date_start' => '2026-05-02'],
        ['date_end' => '2026-02-29'],
        ['date_end' => '2026-4-1'],
        ['date_end' => "2026-04-01\n"],
        ['date_end' => '0000-04-01'],
        ['date_end' => '2026-04-01T00:00:00Z'],
    ] as $input) {
        $response = $this->movementTool->handle(new Request($input), $this->movementHttpRequest);
        expect($response)->toBeInstanceOf(Response::class)
            ->and($response->isError())->toBeTrue()->and((string) $response->content())->toBe('invalid_period');
    }
});

it('rejects coercible integers, bounds violations, and unknown arguments', function (): void {
    foreach ([
        ['page' => 1.0], ['page' => '1'], ['page' => 0], ['page' => 1001],
        ['per_page' => true], ['per_page' => 0], ['per_page' => 101],
        ['category_id' => -1], ['category_id' => '0'], ['type' => 'income'],
        ['date_start' => null], ['date_end' => 20260401], ['actor_id' => $this->movementActor->id],
        ['date_end' => '2026-02-29', 'page' => '1'],
    ] as $input) {
        $response = $this->movementTool->handle(new Request($input), $this->movementHttpRequest);
        expect($response)->toBeInstanceOf(Response::class)
            ->and($response->isError())->toBeTrue()->and((string) $response->content())->toBe('invalid_arguments');
    }
});

it('does not fall back to Laravel Auth or caller identity', function (): void {
    $this->actingAs($this->movementActor);
    $this->movementHttpRequest->attributes->remove(GatewayFinancialActor::class);

    $response = $this->movementTool->handle(new Request(['actor_id' => $this->movementActor->id]), $this->movementHttpRequest);
    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->isError())->toBeTrue()->and((string) $response->content())->toBe('actor_required');
});

it('uses the verified actor from each HTTP request when the SDK reuses the tool', function (): void {
    $invoker = new ToolInvoker;
    $call = new JsonRpcRequest(1, 'tools/call', ['name' => 'list_movements', 'arguments' => []]);
    $this->app->instance('mcp.request', $call->toRequest());

    try {
        foreach (['101', '202'] as $actorId) {
            $actor = Mockery::mock(GatewayFinancialActor::class);
            $actor->shouldReceive('gatewayActorId')->once()->andReturn($actorId);

            $request = HttpRequest::create('/mcp/dios-vivo', 'POST');
            $request->attributes->set(GatewayFinancialActor::class, $actor);
            $this->app->instance('request', $request);

            $result = $invoker->invoke($this->movementTool, $call)->toArray()['result'];
            expect($result['isError'])->toBeFalse();
        }

        $this->app->instance('request', HttpRequest::create('/mcp/dios-vivo', 'POST'));
        $result = $invoker->invoke($this->movementTool, $call)->toArray()['result'];
        expect($result['isError'])->toBeTrue()
            ->and($result['content'][0]['text'])->toBe('actor_required');
    } finally {
        $this->app->forgetInstance('mcp.request');
        $this->app->instance('request', $this->movementHttpRequest);
    }
});
