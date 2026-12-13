<?php

declare(strict_types=1);
namespace App\Modules\Finance\Infrastructure\Repositories;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\ConnectionInterface;
final readonly class CategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(private ConnectionInterface $database) {}
    public function lockCategory(int $categoryId): bool
    {
        return $this->database->table('categories')->where('id', $categoryId)
            ->whereNull('deleted_at')->lockForUpdate()->first(['id']) !== null;
    }
}
