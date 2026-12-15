<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\CategoryCreationRejected;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Date;

final readonly class CategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(private ConnectionInterface $database) {}

    public function lockCategory(int $categoryId): bool
    {
        return $this->database->table('categories')->where('id', $categoryId)
            ->whereNull('deleted_at')->lockForUpdate()->first(['id']) !== null;
    }

    public function lockEnabledRoot(int $categoryId): bool
    {
        return $this->database->table('categories')->where('id', $categoryId)
            ->whereNull('category_id')->whereNull('deleted_at')->where('is_enabled', true)
            ->lockForUpdate()->first(['id']) !== null;
    }

    public function findChild(int $parentId, string $name): ?array
    {
        $row = $this->database->table('categories')->where('category_id', $parentId)
            ->where('name', $name)->whereNull('deleted_at')
            ->orderByDesc('is_enabled')->orderBy('id')
            ->lockForUpdate()->first(['id', 'name', 'is_enabled']);

        return $row === null ? null : [
            'id' => (string) $row->id,
            'name' => $row->name,
            'enabled' => (bool) $row->is_enabled,
        ];
    }

    public function insertChild(int $parentId, string $name): string
    {
        $now = Date::now();
        if (! $this->database->table('categories')->insert([
            'category_id' => $parentId,
            'name' => $name,
            'is_enabled' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])) {
            throw new CategoryCreationRejected('category_write_unavailable');
        }

        $id = $this->database->scalar('SELECT CAST(LAST_INSERT_ID() AS CHAR)', [], false);
        if (! is_string($id) || preg_match('/\A[1-9][0-9]{0,19}\z/', $id) !== 1) {
            throw new CategoryCreationRejected('category_write_unavailable');
        }

        return $id;
    }
}
