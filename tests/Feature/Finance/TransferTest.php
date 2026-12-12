<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R04 — transfer.save: paired withdrawal/admission, Transaction link,
 *        unchanged global balance, insufficient balance and rollback.
 */
class TransferTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $user;
    private Category $targetCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->user = $this->createAdminUser();

        $incomeParent        = Category::create(['name' => 'ingreso']);
        Category::create(['name' => 'egreso']);
        $this->targetCategory = Category::create(['name' => 'Fondo especial', 'category_id' => $incomeParent->id]);

        Business::create(['saldo_total' => 1000]);
    }

    public function test_transfer_creates_paired_books_and_transaction(): void
    {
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
        $this->assertEquals($admission->id, $transaction->book_id);
        $this->assertEquals(400, $transaction->amount);
    }

    public function test_transfer_does_not_change_global_saldo(): void
    {
        // Book::transfer does NOT call Business::updateSaldoTotal — documented behavior
        $initial = Business::first()->saldo_total;

        $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/admin/transfer', [
                'category_id' => $this->targetCategory->id,
                'amount'      => 300,
            ]);

        $this->assertDatabaseHas('businesses', ['saldo_total' => $initial]);
    }

    public function test_transfer_fails_when_amount_exceeds_saldo(): void
    {
        $response = $this->actingAs($this->user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/admin/transfer', [
                'category_id' => $this->targetCategory->id,
                'amount'      => 9999,
            ]);

        $response->assertStatus(403)->assertJsonStructure(['message']);
        $this->assertDatabaseCount('books', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_failed_transfer_rolls_back_entirely(): void
    {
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
    }

    public function test_guest_cannot_transfer(): void
    {
        $this->post('/admin/transfer', ['category_id' => $this->targetCategory->id, 'amount' => 100])
            ->assertRedirect('/admin/login');
    }
}
