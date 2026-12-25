<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\MoreDescriptionBook;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();
    [$incomeParent, $expenseParent] = $this->seedParentCategories();
    $this->incomeChild = Category::create(['name' => 'Ofrendas', 'category_id' => $incomeParent->id]);
    $this->expenseChild = Category::create(['name' => 'Servicios', 'category_id' => $expenseParent->id]);
    Business::create(['saldo_total' => 0]);
});

function bookStoreMovement(int|string $categoryId, array $overrides = []): array
{
    return $overrides + [
        'date' => '2024-01-15', 'type' => 'ingreso', 'amount' => '1000',
        'description' => 'Ofrenda enero', 'category_id' => $categoryId,
    ];
}

test('single income stores book and updates saldo', function (): void {
    $this->actingAs($this->user)->postJson('/admin/book', [
        'movements' => [bookStoreMovement($this->incomeChild->id)],
    ])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('books', [
        'haber' => 1000, 'debe' => 0, 'saldo' => 1000, 'type' => 'ingreso',
        'category_id' => $this->incomeChild->id, 'user_id' => $this->user->id,
    ]);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 1000]);
});

test('single expense stores book and updates saldo', function (): void {
    Business::first()->update(['saldo_total' => 500]);
    $this->actingAs($this->user)->postJson('/admin/book', [
        'movements' => [bookStoreMovement($this->expenseChild->id, ['type' => 'egreso', 'amount' => '200'])],
    ])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('books', ['debe' => 200, 'haber' => 0, 'saldo' => 200, 'type' => 'egreso']);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 300]);
});

test('mixed batch net 1300', function (): void {
    $this->actingAs($this->user)->postJson('/admin/book', ['movements' => [
        bookStoreMovement($this->incomeChild->id, ['date' => '2024-02-01', 'description' => 'I1']),
        bookStoreMovement($this->incomeChild->id, ['date' => '2024-02-02', 'description' => 'I2', 'amount' => '500']),
        bookStoreMovement($this->expenseChild->id, ['date' => '2024-02-03', 'description' => 'E1', 'type' => 'egreso', 'amount' => '200']),
    ]])->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseHas('businesses', ['saldo_total' => 1300]);
    $this->assertDatabaseCount('books', 3);
});

test('ajax request returns the exact decimal net rather than the final balance', function (): void {
    Business::first()->update(['saldo_total' => '75.00']);
    $this->actingAs($this->user)->postJson('/admin/book', [
        'movements' => [bookStoreMovement((string) $this->incomeChild->id, ['amount' => '0.25'])],
    ], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
        ->assertJsonPath('message', 'Registros agregados correctamente.')
        ->assertJsonPath('data', '0.25');
    $this->assertDatabaseHas('businesses', ['saldo_total' => '75.25']);
});

test('invalid movement type uses native JSON field errors or browser redirect errors', function (bool $json): void {
    $client = $this->actingAs($this->user)->from('/admin/book');
    $input = ['movements' => [['type' => 'transfer']]];

    if ($json) {
        $client->postJson('/admin/book', $input)->assertUnprocessable()
            ->assertJsonValidationErrors('movements.0.type');
    } else {
        $client->post('/admin/book', $input + ['_token' => 'synthetic-csrf'])->assertRedirect('/admin/book')
            ->assertSessionHasErrors('movements.0.type')
            ->assertSessionDoesntHaveErrors('request');
    }

    $this->assertDatabaseCount('books', 0);
})->with(['JSON' => [true], 'browser' => [false]]);

test('unexpected batch persistence failures roll back without exposing SQL or bound details', function (bool $json): void {
    Business::first()->update(['saldo_total' => '9999999999999998.99']);
    $detail = 'Synthetic confidential ledger detail';
    $movements = [
        bookStoreMovement($this->incomeChild->id, ['amount' => '10', 'description' => 'Valid first row']),
        bookStoreMovement($this->incomeChild->id, ['amount' => '20', 'description' => $detail]),
    ];
    $message = 'No se pudieron registrar los movimientos.';
    Log::spy();

    $client = $this->actingAs($this->user)->from('/admin/book');
    $input = ['movements' => $movements];
    $response = $json ? $client->postJson('/admin/book', $input) : $client->post('/admin/book', $input);

    if ($json) {
        $response->assertInternalServerError()->assertExactJson(['message' => $message]);
    } else {
        $response->assertRedirect('/admin/book')->assertSessionHas('error', $message);
    }

    $response->assertDontSee($detail)->assertDontSee('SQLSTATE');
    Log::shouldHaveReceived('error')->once()->with(
        'No se pudo registrar el lote de movimientos.',
        ['exception_type' => MovementWriteRejected::class],
    );
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseHas('businesses', ['saldo_total' => '9999999999999998.99']);
})->with(['JSON' => [true], 'browser' => [false]]);

test('book store accepts omitted descriptions and details without a key', function (): void {
    $movement = bookStoreMovement($this->incomeChild->id);
    unset($movement['description']);

    $this->actingAs($this->user)->postJson('/admin/book', ['movements' => [$movement]])
        ->assertRedirect()->assertSessionHas('success');

    $this->assertDatabaseCount('books', 1);
    $this->assertDatabaseCount('more_description_books', 0);
});

test('the maximum movement and six-place detail price survive storage and the decimal response', function (): void {
    $amount = '9999999999999999.99';
    $price = '9999999999999999.989999';
    $this->actingAs($this->user)->postJson('/admin/book', ['movements' => [
        bookStoreMovement($this->incomeChild->id, [
            'amount' => $amount, 'more_description' => [['name' => '  Detalle  ', 'price' => $price]],
        ]),
    ]], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('data', $amount);

    expect(Book::firstOrFail()->getRawOriginal('haber'))->toBe($amount)
        ->and(Business::firstOrFail()->getRawOriginal('saldo_total'))->toBe($amount)
        ->and(MoreDescriptionBook::firstOrFail()->getRawOriginal('precio'))->toBe($price)
        ->and(MoreDescriptionBook::firstOrFail()->nombre)->toBe('Detalle');
});

test('rejects a movement above the exact cap or a detail with more than six decimal places', function (array $overrides, string $field): void {
    $this->actingAs($this->user)->postJson('/admin/book', [
        'movements' => [bookStoreMovement($this->incomeChild->id, $overrides)],
    ])->assertUnprocessable()->assertJsonValidationErrors($field);

    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('more_description_books', 0);
})->with([
    'movement cap' => [['amount' => '10000000000000000.00'], 'movements.0.amount'],
    'detail scale' => [['more_description' => [['name' => 'Detalle', 'price' => '1.0000001']]], 'movements.0.more_description.0.price'],
]);

test('an explicit admin key replays the normalized batch without writing twice', function (): void {
    $client = $this->actingAs($this->user);
    $headers = ['X-Requested-With' => 'XMLHttpRequest'];
    $key = 'admin-book:synthetic-retry';
    $movement = bookStoreMovement((string) $this->incomeChild->id, [
        'amount' => '1.2', 'description' => '  Nota  ',
        'more_description' => [['name' => '  Detalle  ', 'price' => '1.200000']],
    ]);
    $client->postJson('/admin/book', ['movements' => [$movement], 'idempotency_key' => $key], $headers)
        ->assertOk()->assertJsonPath('data', '1.20');

    $movement['amount'] = '1.21';
    $client->postJson('/admin/book', ['movements' => [$movement], 'idempotency_key' => $key], $headers)
        ->assertConflict();

    $movement['amount'] = '1.20';
    $movement['description'] = 'Nota';
    $movement['category_id'] = (int) $this->incomeChild->id;
    $movement['more_description'] = [['name' => 'Detalle', 'price' => '1.2']];
    $client->postJson('/admin/book', ['movements' => [$movement], 'idempotency_key' => $key], $headers)
        ->assertOk()->assertJsonPath('data', '1.20');

    $this->assertDatabaseCount('books', 1);
    $this->assertDatabaseCount('more_description_books', 1);
    $this->assertDatabaseHas('businesses', ['saldo_total' => '1.20']);
});

test('rejects the retired envelope or spoofed fields without writing movements', function (string $case): void {
    $movement = bookStoreMovement($this->incomeChild->id);
    $input = match ($case) {
        'old envelope' => ['books' => json_encode([$movement], JSON_THROW_ON_ERROR)],
        'root actor' => ['movements' => [$movement], 'user_id' => '999'],
        'movement actor' => ['movements' => [$movement + ['user_id' => '999']]],
        'detail actor' => ['movements' => [$movement + ['more_description' => [['name' => 'detail', 'price' => '1', 'user_id' => '999']]]]],
        'object instead of list' => ['movements' => (object) [$movement]],
        'detail object instead of list' => ['movements' => [$movement + ['more_description' => ['named' => ['name' => 'detail']]]]],
    };
    $field = match ($case) {
        'old envelope' => 'movements',
        'root actor' => 'request',
        'movement actor' => 'movements.0',
        'detail actor' => 'movements.0.more_description.0',
        'object instead of list' => 'movements',
        'detail object instead of list' => 'movements.0.more_description',
    };

    $this->actingAs($this->user)->postJson('/admin/book', $input, ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertUnprocessable()->assertJsonValidationErrors($field);
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 0]);
})->with(['old envelope', 'root actor', 'movement actor', 'detail actor', 'object instead of list', 'detail object instead of list']);

test('rejects an empty movement list without writes', function (): void {
    $this->actingAs($this->user)->postJson('/admin/book', ['movements' => []], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertUnprocessable()->assertJsonValidationErrors('movements');
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 0]);
});

test('rejects query selectors and invalid category types without writing', function (string $query, array $overrides, string $field): void {
    $this->actingAs($this->user)->postJson('/admin/book'.$query, [
        'movements' => [bookStoreMovement($this->incomeChild->id, $overrides)],
    ])->assertUnprocessable()->assertJsonValidationErrors($field);

    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('mcp_idempotency_records', 0);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 0]);
})->with([
    'query key' => ['?idempotency_key=retry', [], 'idempotency_key'],
    'query actor' => ['?user_id=99', [], 'request'],
    'boolean category' => ['', ['category_id' => true], 'movements.0.category_id'],
    'overflow category string' => ['', ['category_id' => '9223372036854775808'], 'movements.0.category_id'],
]);

test('rejects the whole batch when a movement amount is not positive', function (string $amount): void {
    $this->actingAs($this->user)->postJson('/admin/book', ['movements' => [
        bookStoreMovement($this->incomeChild->id, ['more_description' => [['name' => 'Detail', 'price' => '1.125']]]),
        bookStoreMovement($this->expenseChild->id, ['type' => 'egreso', 'amount' => $amount]),
    ]])->assertUnprocessable()->assertJsonValidationErrors('movements.1.amount');

    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('more_description_books', 0);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 0]);
})->with(['zero' => ['0.00'], 'negative' => ['-1.25']]);

test('a nonempty batch with zero net still writes both movements', function (): void {
    Business::first()->update(['saldo_total' => '75.00']);
    $this->actingAs($this->user)->postJson('/admin/book', ['movements' => [
        bookStoreMovement($this->incomeChild->id, ['amount' => '1.25']),
        bookStoreMovement($this->expenseChild->id, ['type' => 'egreso', 'amount' => '1.25']),
    ]], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('data', '0.00');

    $this->assertDatabaseCount('books', 2);
    $this->assertDatabaseHas('books', ['type' => 'ingreso', 'haber' => '1.25']);
    $this->assertDatabaseHas('books', ['type' => 'egreso', 'debe' => '1.25']);
    $this->assertDatabaseHas('businesses', ['saldo_total' => '75.00']);
});

test('guest cannot store book', function (): void {
    $this->postJson('/admin/book', ['movements' => []], ['Accept' => 'text/html'])->assertRedirect('/admin/login');
});
