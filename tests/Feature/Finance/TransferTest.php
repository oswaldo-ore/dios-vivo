<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

/**
 * R04 — transfer.save: paired withdrawal/admission, Transaction link,
 *        unchanged global balance, insufficient balance and rollback.
 */
uses(RefreshDatabase::class, SeedsRoles::class, SeedsCategories::class);

beforeEach(function (): void {
    $this->seedRoles();
    $this->user = $this->createAdminUser();

    [$incomeParent] = $this->seedParentCategories();
    $this->targetCategory = Category::create(['name' => 'Fondo especial', 'category_id' => $incomeParent->id]);

    Business::create(['saldo_total' => 1000]);
});

test('transfer creates paired books and transaction', function (): void {
    $response = $this->actingAs($this->user)
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->post('/admin/transfer', [
            'category_id' => $this->targetCategory->id,
            'amount'      => 400,
        ]);

    $response->assertStatus(200)->assertJsonStructure(['message', 'data']);

    $this->assertDatabaseCount('books', 2);
    $withdrawal = Book::where('type', 'egreso')->first();
    $admission  = Book::where('type', 'ingreso')->first();

    $this->assertNotNull($withdrawal);
    $this->assertNotNull($admission);
    $this->assertEquals(400, $withdrawal->debe);
    $this->assertEquals(400, $admission->haber);

    $this->assertDatabaseCount('transactions', 1);
    $transaction = Transaction::first();
    expect((string) $transaction->getRawOriginal('book_id'))->toBe((string) $admission->getRawOriginal('id'));
    $response->assertJsonPath('data.book_id', $admission->id);
    $this->assertEquals(400, $transaction->amount);
});

test('transfer does not change global saldo', function (): void {
    // Book::transfer does NOT call Business::updateSaldoTotal — documented behavior
    $initial = Business::first()->saldo_total;

    $this->actingAs($this->user)
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->post('/admin/transfer', [
            'category_id' => $this->targetCategory->id,
            'amount'      => 300,
        ]);

    $this->assertDatabaseHas('businesses', ['saldo_total' => $initial]);
});

test('both transfer rows use the authenticated raw ID rather than the model accessor', function (): void {
    $actor = new class extends User
    {
        public function getIdAttribute(): int
        {
            return 0;
        }
    };
    $actor->setTable($this->user->getTable());
    $actor->setRawAttributes($this->user->getAttributes(), sync: true);
    $actor->exists = true;
    $actualId = (string) $this->user->getRawOriginal('id');
    expect($actor->id)->toBe(0)->and((string) $actor->getRawOriginal('id'))->toBe($actualId);

    $this->actingAs($actor)->post('/admin/transfer', [
        'category_id' => $this->targetCategory->id,
        'amount' => 300,
    ])->assertOk();

    $this->assertDatabaseCount('books', 2);
    $this->assertDatabaseHas('books', ['type' => 'egreso', 'user_id' => $actualId]);
    $this->assertDatabaseHas('books', ['type' => 'ingreso', 'user_id' => $actualId]);
    $this->assertDatabaseHas('transactions', ['user_id' => $actualId]);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 1000]);
});

test('transfer fails when amount exceeds saldo', function (): void {
    $response = $this->actingAs($this->user)
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->post('/admin/transfer', [
            'category_id' => $this->targetCategory->id,
            'amount'      => 9999,
        ]);

    $response->assertStatus(403)->assertJsonStructure(['message']);
    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('transactions', 0);
});

test('failed transfer rolls back entirely', function (): void {
    Business::first()->update(['saldo_total' => 50]);

    $this->actingAs($this->user)
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->post('/admin/transfer', [
            'category_id' => $this->targetCategory->id,
            'amount'      => 100,
        ]);

    $this->assertDatabaseCount('books', 0);
    $this->assertDatabaseCount('transactions', 0);
    $this->assertDatabaseHas('businesses', ['saldo_total' => 50]);
});

test('guest cannot transfer', function (): void {
    $this->post('/admin/transfer', ['category_id' => $this->targetCategory->id, 'amount' => 100])
        ->assertRedirect('/admin/login');
});
