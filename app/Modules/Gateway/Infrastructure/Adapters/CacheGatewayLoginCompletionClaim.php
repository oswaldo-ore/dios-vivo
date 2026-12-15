<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Modules\Gateway\Application\Contracts\GatewayLoginCompletionClaimInterface;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Str;
use Throwable;

final class CacheGatewayLoginCompletionClaim implements GatewayLoginCompletionClaimInterface
{
    /** @var array<string, Lock> */
    private array $locks = [];

    public function __construct(
        private readonly CacheManager $cache,
        private readonly \Illuminate\Contracts\Config\Repository $config,
    ) {}

    public function acquire(string $project_id, string $integration_id, string $challenge_id, string $user_id, int $ttl, bool $has_delivery): array
    {
        try {
            $store_name = $this->config->get('cache.default');
            $driver = is_string($store_name) ? $this->config->get('cache.stores.'.$store_name.'.driver') : null;
            if (! in_array($driver, ['redis', 'database', 'memcached'], true)
                && ! ($driver === 'array' && $this->config->get('app.env') === 'testing')) {
                return ['status' => 'unavailable'];
            }

            $store = $this->cache->store($store_name);
            $prefix = $this->key($project_id, $integration_id, $challenge_id);
            $done = $store->get($prefix.':done');
            $user_hash = hash('sha256', $user_id);
            if (is_array($done) && is_string($done['outcome'] ?? null)) {
                return ['status' => ($done['user_hash'] ?? null) === $user_hash && $done['outcome'] === 'delivered'
                    ? 'completed_delivered'
                    : 'completed_rejected'];
            }

            $owner = (string) Str::uuid();
            $lock = $store->lock($prefix.':lock', min(30, max(1, $ttl)), $owner);
            if (! $lock->get()) {
                return ['status' => 'busy'];
            }

            $done = $store->get($prefix.':done');
            if (is_array($done) && is_string($done['outcome'] ?? null)) {
                $lock->release();

                return ['status' => ($done['user_hash'] ?? null) === $user_hash && $done['outcome'] === 'delivered'
                    ? 'completed_delivered'
                    : 'completed_rejected'];
            }
            $issued_user_hash = $store->get($prefix.':issued');
            if (is_string($issued_user_hash) && ! hash_equals($issued_user_hash, $user_hash)) {
                $lock->release();

                return ['status' => 'other_user'];
            }
            if (is_string($issued_user_hash) && ! $has_delivery) {
                $lock->release();

                return ['status' => 'pending'];
            }

            $this->locks[$owner] = $lock;

            return ['status' => 'acquired', 'owner' => $owner];
        } catch (Throwable) {
            return ['status' => 'unavailable'];
        }
    }

    public function reserveIssuance(string $project_id, string $integration_id, string $challenge_id, string $user_id, string $owner, int $ttl): bool
    {
        try {
            $store = $this->cache->store($this->config->get('cache.default'));
            $prefix = $this->key($project_id, $integration_id, $challenge_id);

            return $store->add($prefix.':issued', hash('sha256', $user_id), max(1, $ttl));
        } catch (Throwable) {
            return false;
        }
    }

    public function complete(string $project_id, string $integration_id, string $challenge_id, string $user_id, string $owner, int $ttl, bool $delivered): bool
    {
        try {
            $store_name = $this->config->get('cache.default');
            $store = $this->cache->store($store_name);
            $store->put(
                $this->key($project_id, $integration_id, $challenge_id).':done',
                ['outcome' => $delivered ? 'delivered' : 'rejected', 'user_hash' => hash('sha256', $user_id)],
                max(1, $ttl),
            );
            $this->release($project_id, $integration_id, $challenge_id, $owner);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function release(string $project_id, string $integration_id, string $challenge_id, string $owner): void
    {
        try {
            $this->locks[$owner]?->release();
        } catch (Throwable) {
            // Lock expiry is bounded; failure to release cannot authorize a second completion.
        } finally {
            unset($this->locks[$owner]);
        }
    }

    private function key(string $project_id, string $integration_id, string $challenge_id): string
    {
        return 'gateway.login.completion.'.hash('sha256', $project_id."\0".$integration_id."\0".$challenge_id);
    }
}
