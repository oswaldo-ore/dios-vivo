<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use App\Modules\Gateway\Application\Login\DTOs\PendingGatewayLoginDTO;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Session\Session;
use Illuminate\Session\EncryptedStore;
use Illuminate\Session\Store;
use SessionHandlerInterface;
use Throwable;

final readonly class EncryptedGatewayLoginContextStore implements GatewayLoginContextStoreInterface
{
    private const SESSION_KEY = 'gateway.login.pending_context';
    private const DELIVERY_KEY = 'gateway.login.pending_delivery';

    public function __construct(
        private ConfigRepository $config,
        private Encrypter $encrypter,
        private Session $session,
        private GatewayIntegrationRepositoryInterface $integrations,
    ) {}

    public function persist(GatewayLoginContextDTO $context): string
    {
        try {
            $session_driver = $this->config->get('session.driver');
            if (! is_string($session_driver)
                || $session_driver === 'cookie'
                || ($session_driver === 'array' && $this->config->get('app.env') !== 'testing')) {
                return 'unavailable';
            }

            $now = time();
            $existing = $this->readExisting();
            if ($existing === null) {
                return 'unavailable';
            }

            if ($existing !== []) {
                if ($existing['expires_at'] > $now) {
                    if ($this->matches($existing, $context)) {
                        return 'stored';
                    }

                    return 'conflict';
                }

                $this->session->forget(self::SESSION_KEY);
            }

            $payload = [
                'project_id' => $context->project_id,
                'integration_id' => $context->integration_id,
                'challenge_id' => $context->challenge_id,
                'channel_identity_id' => $context->channel_identity_id,
                'challenge' => $context->challenge,
                'received_at' => $now,
                'expires_at' => $now + 600,
            ];

            $this->session->put(
                self::SESSION_KEY,
                $this->encrypter->encryptString(json_encode($payload, JSON_THROW_ON_ERROR)),
            );

            return 'stored';
        } catch (Throwable) {
            return 'unavailable';
        }
    }

    public function matchesLocalBinding(GatewayLoginContextDTO $context): bool
    {
        try {
            $integration_id = $this->config->get('gateway.integration_id');
            $registration = $this->integrations->assistantRegistration();

            return is_string($integration_id)
                && $this->isCanonicalUuid($integration_id)
                && hash_equals($integration_id, $context->integration_id)
                && $registration !== null
                && hash_equals((string) $registration->project_id, $context->project_id);
        } catch (Throwable) {
            return false;
        }
    }

    public function pending(): ?GatewayLoginContextDTO
    {
        $payload = $this->readEncrypted(self::SESSION_KEY);
        if ($payload === []) {
            return null;
        }

        if (! $this->validContext($payload)) {
            return null;
        }

        return new GatewayLoginContextDTO(
            $payload['project_id'],
            $payload['integration_id'],
            $payload['challenge_id'],
            $payload['channel_identity_id'],
            $payload['challenge'],
            $payload['received_at'],
            $payload['expires_at'],
        );
    }

    public function pendingDelivery(): ?PendingGatewayLoginDTO
    {
        $payload = $this->readEncrypted(self::DELIVERY_KEY);
        if (! $this->validDelivery($payload)) {
            return null;
        }

        return new PendingGatewayLoginDTO(
            $payload['project_id'],
            $payload['integration_id'],
            $payload['challenge_id'],
            $payload['channel_identity_id'],
            $payload['challenge'],
            $payload['received_at'],
            $payload['expires_at'],
            $payload['user_id'],
            $payload['delegated_token'],
            $payload['token_id'],
            $payload['delegated_token_expires_at'],
            $payload['request_body'],
            $payload['attempts'],
        );
    }

    public function persistDelivery(PendingGatewayLoginDTO $delivery): bool
    {
        try {
            $context = $this->pending();
            if ($context === null
                || $context->project_id !== $delivery->project_id
                || $context->integration_id !== $delivery->integration_id
                || $context->challenge_id !== $delivery->challenge_id
                || $context->channel_identity_id !== $delivery->channel_identity_id
                || ! hash_equals($context->challenge, $delivery->challenge)) {
                return false;
            }

            $encrypted_delivery = $this->encrypter->encryptString(json_encode([
                'project_id' => $delivery->project_id,
                'integration_id' => $delivery->integration_id,
                'challenge_id' => $delivery->challenge_id,
                'channel_identity_id' => $delivery->channel_identity_id,
                'challenge' => $delivery->challenge,
                'received_at' => $delivery->received_at,
                'expires_at' => $delivery->expires_at,
                'user_id' => $delivery->user_id,
                'delegated_token' => $delivery->delegated_token,
                'token_id' => $delivery->token_id,
                'delegated_token_expires_at' => $delivery->delegated_token_expires_at,
                'request_body' => $delivery->request_body,
                'attempts' => $delivery->attempts,
            ], JSON_THROW_ON_ERROR));
            $this->session->put(
                self::DELIVERY_KEY,
                $encrypted_delivery,
            );

            $persisted_session = clone $this->session;
            $persisted_session->save();
            $persisted = $this->readPersistedEncryptedDelivery();

            return $persisted !== null && hash_equals($encrypted_delivery, $persisted);
        } catch (Throwable) {
            return false;
        }
    }

    private function readPersistedEncryptedDelivery(): ?string
    {
        try {
            if (! $this->session instanceof Store) {
                return null;
            }
            $handler = $this->session->getHandler();
            if (! $handler instanceof SessionHandlerInterface) {
                return null;
            }
            $handler = clone $handler;
            $id = $this->session->getId();
            $cookie = (string) $this->config->get('session.cookie');
            $serialization = $this->config->get('session.serialization', 'php');
            $independent = $this->config->get('session.encrypt')
                ? new EncryptedStore($cookie, $handler, $this->encrypter, $id, $serialization)
                : new Store($cookie, $handler, $id, $serialization);

            if (! $independent->start()) {
                return null;
            }
            $encrypted = $independent->get(self::DELIVERY_KEY);
            if (! is_string($encrypted) || $encrypted === '') {
                return null;
            }

            $payload = json_decode($this->encrypter->decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);

            return $this->validDelivery($payload) ? $encrypted : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function clear(): void
    {
        $this->session->forget([self::SESSION_KEY, self::DELIVERY_KEY]);
    }

    /** @return array<string, mixed>|array{}|null */
    private function readEncrypted(string $key): ?array
    {
        $encrypted = $this->session->get($key);
        if ($encrypted === null) {
            return [];
        }
        if (! is_string($encrypted) || $encrypted === '') {
            return null;
        }

        try {
            $payload = json_decode($this->encrypter->decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        return is_array($payload) ? $payload : null;
    }

    /** @param array<string, mixed>|array{}|null $payload */
    private function validContext(?array $payload): bool
    {
        return is_array($payload)
            && is_string($payload['project_id'] ?? null)
            && is_string($payload['integration_id'] ?? null)
            && is_string($payload['challenge_id'] ?? null)
            && is_string($payload['channel_identity_id'] ?? null)
            && is_string($payload['challenge'] ?? null)
            && is_int($payload['received_at'] ?? null)
            && is_int($payload['expires_at'] ?? null)
            && $payload['expires_at'] === $payload['received_at'] + 600;
    }

    /** @param array<string, mixed>|array{}|null $payload */
    private function validDelivery(?array $payload): bool
    {
        return is_array($payload)
            && $this->validContext($payload)
            && is_string($payload['delegated_token'] ?? null)
            && $payload['delegated_token'] !== ''
            && is_string($payload['token_id'] ?? null)
            && $payload['token_id'] !== ''
            && is_int($payload['delegated_token_expires_at'] ?? null)
            && is_string($payload['user_id'] ?? null)
            && is_string($payload['request_body'] ?? null)
            && $payload['request_body'] !== ''
            && is_int($payload['attempts'] ?? null)
            && $payload['attempts'] >= 0
            && $payload['attempts'] <= 3;
    }

    /**
     * @return array{project_id: string, integration_id: string, challenge_id: string, channel_identity_id: string, challenge: string, received_at: int, expires_at: int}|array{}|null
     */
    private function readExisting(): ?array
    {
        $encrypted = $this->session->get(self::SESSION_KEY);
        if ($encrypted === null) {
            return [];
        }
        if (! is_string($encrypted) || $encrypted === '') {
            return null;
        }

        try {
            $payload = json_decode($this->encrypter->decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        if (! is_array($payload)
            || ! is_string($payload['project_id'] ?? null)
            || ! is_string($payload['integration_id'] ?? null)
            || ! is_string($payload['challenge_id'] ?? null)
            || ! is_string($payload['channel_identity_id'] ?? null)
            || ! is_string($payload['challenge'] ?? null)
            || ! is_int($payload['received_at'] ?? null)
            || ! is_int($payload['expires_at'] ?? null)
            || $payload['expires_at'] !== $payload['received_at'] + 600) {
            return null;
        }

        return $payload;
    }

    /**
     * @param array{project_id: string, integration_id: string, challenge_id: string, channel_identity_id: string, challenge: string, received_at: int, expires_at: int} $existing
     */
    private function matches(array $existing, GatewayLoginContextDTO $context): bool
    {
        return $existing['project_id'] === $context->project_id
            && $existing['integration_id'] === $context->integration_id
            && $existing['challenge_id'] === $context->challenge_id
            && $existing['channel_identity_id'] === $context->channel_identity_id
            && hash_equals($existing['challenge'], $context->challenge);
    }

    private function isCanonicalUuid(string $value): bool
    {
        return preg_match(
            '/\A(?!00000000-0000-0000-0000-000000000000\z)[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/',
            $value,
        ) === 1;
    }
}
