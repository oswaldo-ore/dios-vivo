<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Repositories;

use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    /**
     * Run work inside one database transaction on this repository's connection.
     *
     * @template TResult
     * @param Closure(): TResult $operation
     * @return TResult
     */
    public function run(Closure $operation): mixed
    {
        return $this->connection()->transaction($operation);
    }

    final protected function newQuery(): Builder
    {
        $model = $this->modelClass();

        return $model::query();
    }

    protected function connection(): ConnectionInterface
    {
        return $this->newQuery()->getConnection();
    }
}
