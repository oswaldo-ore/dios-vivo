<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    final protected function newQuery(): Builder
    {
        $model = $this->modelClass();

        return $model::query();
    }
}
