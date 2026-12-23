<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException as Failure;
use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Throwable;

/** The directory must persist across workers, deployments and Laravel cache clears. */
final class FileGatewayLifecycleLock implements GatewayLifecycleLock
{
    private const MAX_RECORD_BYTES = 128;

    private ?string $locked_path = null;

    public function __construct(private readonly Repository $config) {}

    public function synchronized(Closure $work): mixed
    {
        if ($this->locked_path !== null) {
            throw new Failure(Failure::BUSY);
        }

        [$handle, $path] = $this->acquire();
        $this->locked_path = $path;
        try {
            return $work();
        } finally {
            $this->locked_path = null;
            // Closing releases the flock. Never remove or replace the stable lock file.
            @fclose($handle);
        }
    }

    public function pending(string $scope): ?array
    {
        $record = $this->recordPath($scope);
        try {
            $entries = @scandir($this->locked_path, SCANDIR_SORT_NONE);
            if ($entries === false) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            if (!in_array(basename($record), $entries, true)) {
                return null;
            }
            if (is_link($record) || !is_file($record)) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            $body = @file_get_contents($record, length: self::MAX_RECORD_BYTES + 1);
            if ($body === false || strlen($body) > self::MAX_RECORD_BYTES) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            $pending = json_decode($body, true, 3, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }

        if (is_array($pending) && count($pending) === 2
            && is_int($pending['generation'] ?? null) && $pending['generation'] >= 0
            && in_array($pending['operation'] ?? null, ['disconnect', 'reconnect'], true)) {
            return $pending;
        }

        if (is_array($pending) && count($pending) === 3 && array_key_exists('before', $pending)
            && is_bool($pending['acknowledged'] ?? null)
            && self::validRecord($pending['operation'] ?? null, $pending['before'], $pending['acknowledged'])) {
            return $pending;
        }

        throw new Failure(Failure::COORDINATION_UNAVAILABLE);
    }

    public function markPending(string $scope, string $operation, string $before, bool $acknowledged = false): void
    {
        $record = $this->recordPath($scope);
        if (!self::validRecord($operation, $before, $acknowledged)) {
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }

        $temporary = $record.'.tmp';
        try {
            $body = json_encode(['operation' => $operation, 'before' => $before, 'acknowledged' => $acknowledged], JSON_THROW_ON_ERROR);
            $handle = @fopen($temporary, 'wb');
            if ($handle === false) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            try {
                if (@fwrite($handle, $body) !== strlen($body) || !@fflush($handle) || !@fsync($handle)) {
                    throw new Failure(Failure::COORDINATION_UNAVAILABLE);
                }
            } finally {
                @fclose($handle);
            }

            // The temporary file shares the destination filesystem and is not a readable marker.
            if (!@rename($temporary, $record)) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            $this->syncDirectory($this->locked_path);
        } catch (Throwable) {
            @unlink($temporary);
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }
    }

    private static function validRecord(mixed $operation, mixed $before, bool $acknowledged): bool
    {
        $status = is_string($before) ? WhatsAppAccountStatus::tryFrom($before) : null;

        return match ($operation) {
            'disconnect' => in_array($status, [WhatsAppAccountStatus::Connecting, WhatsAppAccountStatus::Connected], true) && !$acknowledged,
            'reconnect' => $status === WhatsAppAccountStatus::Disconnected,
            'qr' => in_array($status, [WhatsAppAccountStatus::Disconnected, WhatsAppAccountStatus::Connecting], true) && !$acknowledged,
            default => false,
        };
    }

    public function clearPending(string $scope): void
    {
        if ($this->pending($scope) === null) {
            return;
        }
        if (!@unlink($this->recordPath($scope))) {
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }
        $this->syncDirectory($this->locked_path);
    }

    /** @return array{resource, string} */
    private function acquire(): array
    {
        $handle = false;
        try {
            $path = $this->config->get('gateway.lifecycle_path', storage_path('app/gateway-lifecycle'));
            if (!is_string($path) || trim($path) === ''
                || (!is_dir($path) && !@mkdir($path, 0700, true) && !is_dir($path))) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            $path = realpath($path);
            if ($path === false || ($handle = @fopen($path.'/lifecycle.lock', 'c+b')) === false) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            $acquired = @flock($handle, LOCK_EX | LOCK_NB, $contended);
        } catch (Throwable) {
            if (is_resource($handle)) {
                @fclose($handle);
            }
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }

        if (!$acquired) {
            @fclose($handle);
            throw new Failure($contended === 1 ? Failure::BUSY : Failure::COORDINATION_UNAVAILABLE);
        }

        return [$handle, $path];
    }

    private function recordPath(string $scope): string
    {
        if ($this->locked_path === null || preg_match('/\A[0-9a-f]{64}\z/', $scope) !== 1) {
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }

        return $this->locked_path.'/'.$scope.'.json';
    }

    private function syncDirectory(string $path): void
    {
        try {
            $handle = @fopen($path, 'rb');
            if ($handle === false) {
                throw new Failure(Failure::COORDINATION_UNAVAILABLE);
            }
            try {
                if (!@fsync($handle)) {
                    throw new Failure(Failure::COORDINATION_UNAVAILABLE);
                }
            } finally {
                @fclose($handle);
            }
        } catch (Throwable) {
            throw new Failure(Failure::COORDINATION_UNAVAILABLE);
        }
    }
}
