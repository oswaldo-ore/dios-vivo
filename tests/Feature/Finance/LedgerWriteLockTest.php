<?php

declare(strict_types=1);

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ReportBookDiaryController;
use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SeedsCategories;
use Tests\Concerns\SeedsRoles;

uses(DatabaseTransactions::class, SeedsCategories::class, SeedsRoles::class);

beforeEach(function (): void {
    $this->seedRoles();
    [$incomeRoot, $expenseRoot] = $this->seedParentCategories();
    $this->ledgerUser = $this->createAdminUser('ledger-lock@example.test');
    $this->incomeCategory = Category::query()->create(['name' => 'Synthetic income', 'category_id' => $incomeRoot->id]);
    $this->expenseCategory = Category::query()->create(['name' => 'Synthetic expense', 'category_id' => $expenseRoot->id]);
    $this->ledgerBusiness = Business::query()->create(['saldo_total' => '1000000000000000.00']);
});

function ledgerLockMovement(Category $category, string $type, string $amount): array
{
    return [
        'date' => '2026-01-15',
        'category_id' => $category->id,
        'type' => $type,
        'description' => 'Synthetic ledger movement',
        'amount' => $amount,
        'more_description' => [],
    ];
}

it('posts exact cents in a mixed batch and never reverses a stale book or category twice', function (): void {
    $secondBusiness = Business::query()->create(['saldo_total' => '200.00', 'whatsapp_instance' => 'LEDGER02']);
    $this->actingAs($this->ledgerUser)->postJson(route('book.store'), [
        'movements' => [
            ledgerLockMovement($this->incomeCategory, 'ingreso', '1000000000000000.02'),
            ledgerLockMovement($this->expenseCategory, 'egreso', '1000000000000000.01'),
        ],
    ], ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertJsonPath('data', '0.01');

    $income = Book::query()->where('type', Book::INGRESO)->firstOrFail();
    $expense = Book::query()->where('type', Book::EGRESO)->firstOrFail();
    expect($income->getRawOriginal('haber'))->toBe('1000000000000000.02')
        ->and($expense->getRawOriginal('debe'))->toBe('1000000000000000.01')
        ->and($this->ledgerBusiness->fresh()->getRawOriginal('saldo_total'))->toBe('1000000000000000.01')
        ->and($secondBusiness->fresh()->getRawOriginal('saldo_total'))->toBe('200.00');

    $report = $this->app->make(ReportBookDiaryController::class);
    expect($report->deleteBook($income)->getData()->codigo)->toBe(0)
        ->and($report->deleteBook($income)->getData()->codigo)->toBe(0)
        ->and($this->ledgerBusiness->fresh()->getRawOriginal('saldo_total'))->toBe('-0.01');

    $categories = $this->app->make(CategoryController::class);
    $categories->destroy($this->expenseCategory);
    $categories->destroy($this->expenseCategory);
    expect($expense->fresh()->trashed())->toBeTrue()
        ->and($this->expenseCategory->fresh()->trashed())->toBeTrue()
        ->and($this->ledgerBusiness->fresh()->getRawOriginal('saldo_total'))->toBe('1000000000000000.00');
});

it('rejects a batch before writing rather than rounding a fractional-cent line', function (): void {
    $this->actingAs($this->ledgerUser)->postJson(route('book.store'), [
        'movements' => [
            ledgerLockMovement($this->incomeCategory, 'ingreso', '0.01'),
            ledgerLockMovement($this->expenseCategory, 'egreso', '1.001'),
        ],
    ], ['X-Requested-With' => 'XMLHttpRequest'])->assertUnprocessable()
        ->assertJsonValidationErrors('movements.1.amount');

    expect(Book::withTrashed()->exists())->toBeFalse()
        ->and($this->ledgerBusiness->fresh()->getRawOriginal('saldo_total'))->toBe('1000000000000000.00');
});

it('reverses only the exact unsigned category and its movements through the web route', function (): void {
    // Isolate the high IDs without advancing the shared tables' auto-increment counters.
    DB::statement('CREATE TEMPORARY TABLE categories (
        id BIGINT UNSIGNED PRIMARY KEY, name VARCHAR(255), category_id BIGINT UNSIGNED NULL,
        deleted_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
    ) ENGINE=InnoDB');
    try {
        DB::statement('CREATE TEMPORARY TABLE books (
            category_id BIGINT UNSIGNED, user_id BIGINT UNSIGNED, saldo DECIMAL(18,2) NOT NULL,
            deleted_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
        ) ENGINE=InnoDB');
        try {
            $decoy = '9223372036854775807';
            $target = '9223372036854775808';
            foreach ([$decoy => '0.20', $target => '0.10'] as $id => $amount) {
                DB::table('categories')->insert(['id' => $id, 'name' => 'Unsigned fixture']);
                DB::table('books')->insert([
                    'category_id' => $id, 'user_id' => $this->ledgerUser->id, 'saldo' => $amount,
                ]);
            }

            $this->actingAs($this->ledgerUser)->delete('/admin/category/'.$target)->assertRedirect('/admin/category');
            expect(DB::table('categories')->whereNotNull('deleted_at')->pluck('id')->map(strval(...))->all())->toBe([$target])
                ->and(DB::table('books')->whereNotNull('deleted_at')->pluck('category_id')->map(strval(...))->all())->toBe([$target])
                ->and($this->ledgerBusiness->fresh()->getRawOriginal('saldo_total'))->toBe('1000000000000000.10');
        } finally {
            DB::statement('DROP TEMPORARY TABLE books');
        }
    } finally {
        DB::statement('DROP TEMPORARY TABLE categories');
    }
});

it('uses the locked exact balance for transfers without changing the balance', function (): void {
    $this->actingAs($this->ledgerUser)->post(route('transfer.save'), [
        'category_id' => $this->incomeCategory->id,
        'amount' => '1000000000000000.01',
    ])->assertForbidden();
    expect(Book::withTrashed()->exists())->toBeFalse();

    $this->post(route('transfer.save'), ['category_id' => $this->incomeCategory->id, 'amount' => '0.01'])
        ->assertOk()->assertJsonPath('data.amount', '0.01');
    expect(Book::query()->where('type', Book::EGRESO)->firstOrFail()->getRawOriginal('debe'))->toBe('0.01')
        ->and(Book::query()->where('type', Book::INGRESO)->firstOrFail()->getRawOriginal('haber'))->toBe('0.01')
        ->and($this->ledgerBusiness->fresh()->getRawOriginal('saldo_total'))->toBe('1000000000000000.00');
});
