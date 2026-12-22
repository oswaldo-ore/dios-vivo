<?php

declare(strict_types=1);

use App\Mcp\Presentation\Tools\Finance\ListCategoriesTool;
use App\Models\Category;
use App\Models\User;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request as HttpRequest;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\ToolInvoker;
use Laravel\Mcp\Transport\JsonRpcRequest;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    expect(Category::withTrashed()->exists())->toBeFalse();
    $this->categoryActor = User::query()->create([
        'name' => 'Test',
        'last_name' => 'Actor',
        'email' => 'list-categories-actor@example.test',
        'ci' => 'list-categories-actor',
        'telephone' => '0000000000',
        'password' => 'synthetic-unused-password',
    ]);
    $this->httpRequest = $this->app->make(HttpRequest::class);
    $this->httpRequest->attributes->set(GatewayFinancialActor::class, $this->categoryActor);
    $this->tool = $this->app->make(ListCategoriesTool::class);
});

function listCategoriesFixture(string $name, ?Category $root = null, bool $enabled = true): Category
{
    return Category::query()->create(['name' => $name, 'category_id' => $root?->id, 'is_enabled' => $enabled]);
}

function listCategoriesResultItem(Category $category, array $children = []): array
{
    return [
        'id' => $category->id,
        'name' => $category->name,
        'enabled' => (bool) $category->is_enabled,
        'children' => $children,
    ];
}

it('describes only the optional boolean argument and returns an empty structured result', function (): void {
    $description = $this->tool->toArray();
    $properties = $description['inputSchema']['properties'];
    expect($description['name'])->toBe('list_categories')
        ->and(array_keys($properties))->toBe(['include_disabled'])
        ->and($properties['include_disabled']['type'])->toBe('boolean')
        ->and($properties['include_disabled']['default'])->toBeFalse()
        ->and($description['inputSchema']['required'] ?? [])->toBe([]);

    $response = $this->tool->handle(new Request, $this->httpRequest);
    expect($response)->toBeInstanceOf(ResponseFactory::class)
        ->and($response->getStructuredContent())->toBe(['items' => []]);
});

it('lists roots and direct children by ID and filters disabled and deleted branches', function (): void {
    $firstRoot = listCategoriesFixture('z root');
    $disabledRoot = listCategoriesFixture('disabled root', null, false);
    $lastRoot = listCategoriesFixture('a root');
    $firstChild = listCategoriesFixture('z child', $firstRoot);
    $disabledChild = listCategoriesFixture('disabled child', $firstRoot, false);
    $lastChild = listCategoriesFixture('a child', $firstRoot);
    $childOfDisabled = listCategoriesFixture('child of disabled', $disabledRoot);
    listCategoriesFixture('grandchild', $firstChild);
    listCategoriesFixture('deleted direct child', $firstRoot)->delete();
    $deletedRoot = listCategoriesFixture('deleted root');
    listCategoriesFixture('child of deleted', $deletedRoot);
    $deletedRoot->delete();

    $default = [
        listCategoriesResultItem($firstRoot, [listCategoriesResultItem($firstChild), listCategoriesResultItem($lastChild)]),
        listCategoriesResultItem($lastRoot),
    ];
    expect($this->tool->handle(new Request, $this->httpRequest)->getStructuredContent())->toBe(['items' => $default])
        ->and($this->tool->handle(new Request(['include_disabled' => false]), $this->httpRequest)->getStructuredContent())
        ->toBe(['items' => $default])
        ->and($this->tool->handle(new Request(['include_disabled' => true]), $this->httpRequest)->getStructuredContent())->toBe([
            'items' => [
                listCategoriesResultItem($firstRoot, [
                    listCategoriesResultItem($firstChild),
                    listCategoriesResultItem($disabledChild),
                    listCategoriesResultItem($lastChild),
                ]),
                listCategoriesResultItem($disabledRoot, [listCategoriesResultItem($childOfDisabled)]),
                listCategoriesResultItem($lastRoot),
            ],
        ]);
});

it('accepts 500 combined categories and rejects the 501st instead of truncating', function (): void {
    $root = listCategoriesFixture('root');
    $child = ['name' => 'child', 'category_id' => $root->id, 'is_enabled' => true];
    Category::query()->insert(array_fill(0, 499, $child));
    listCategoriesFixture('disabled child', $root, false);

    $response = $this->tool->handle(new Request, $this->httpRequest);
    $items = $response->getStructuredContent()['items'];
    expect($items)->toHaveCount(1)->and($items[0]['children'])->toHaveCount(499);

    $tooMany = $this->tool->handle(new Request(['include_disabled' => true]), $this->httpRequest);
    expect($tooMany)->toBeInstanceOf(Response::class)
        ->and($tooMany->isError())->toBeTrue()->and((string) $tooMany->content())->toBe('result_limit');

    listCategoriesFixture('allowed extra root');
    $tooMany = $this->tool->handle(new Request, $this->httpRequest);
    expect($tooMany->isError())->toBeTrue()->and((string) $tooMany->content())->toBe('result_limit');
});

it('rejects coercible booleans, null, and out-of-schema arguments', function (): void {
    foreach ([
        ['include_disabled' => 1],
        ['include_disabled' => '0'],
        ['include_disabled' => 'false'],
        ['include_disabled' => ''],
        ['include_disabled' => null],
        ['include_disabled' => []],
        ['actor_id' => $this->categoryActor->id],
    ] as $arguments) {
        $response = $this->tool->handle(new Request($arguments), $this->httpRequest);
        expect($response)->toBeInstanceOf(Response::class)
            ->and($response->isError())->toBeTrue()
            ->and((string) $response->content())->toBe('invalid_arguments');
    }
});

it('does not use Laravel Auth or a caller-supplied actor when the verified attribute is absent', function (): void {
    $this->actingAs($this->categoryActor);
    $this->httpRequest->attributes->remove(GatewayFinancialActor::class);

    $response = $this->tool->handle(new Request(['actor_id' => $this->categoryActor->id]), $this->httpRequest);
    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->isError())->toBeTrue()
        ->and((string) $response->content())->toBe('actor_required');
});

it('uses the verified actor from each HTTP request when the SDK reuses the tool', function (): void {
    $invoker = new ToolInvoker;
    $call = new JsonRpcRequest(1, 'tools/call', ['name' => 'list_categories', 'arguments' => []]);
    $this->app->instance('mcp.request', $call->toRequest());

    try {
        foreach (['101', '202'] as $actorId) {
            $actor = Mockery::mock(GatewayFinancialActor::class);
            $actor->shouldReceive('gatewayActorId')->once()->andReturn($actorId);

            $request = HttpRequest::create('/mcp/dios-vivo', 'POST');
            $request->attributes->set(GatewayFinancialActor::class, $actor);
            $this->app->instance('request', $request);

            $result = $invoker->invoke($this->tool, $call)->toArray()['result'];
            expect($result['isError'])->toBeFalse();
        }

        $this->app->instance('request', HttpRequest::create('/mcp/dios-vivo', 'POST'));
        $result = $invoker->invoke($this->tool, $call)->toArray()['result'];
        expect($result['isError'])->toBeTrue()
            ->and($result['content'][0]['text'])->toBe('actor_required');
    } finally {
        $this->app->forgetInstance('mcp.request');
        $this->app->instance('request', $this->httpRequest);
    }
});
