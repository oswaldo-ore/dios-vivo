<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayDelegatedTokenStoreInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCallbackClientInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCallbackEncoderInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCompletionClaimInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginCallbackDTO;
use App\Modules\Gateway\Application\Login\DTOs\PendingGatewayLoginDTO;
use App\Modules\Gateway\Application\Login\Enums\GatewayLoginOutcome;
use SensitiveParameter;
use Throwable;

final readonly class CompleteGatewayLoginAction
{
    private const MAX_DELIVERY_ATTEMPTS = 3;

    public function __construct(
        private GatewayLoginContextStoreInterface $contexts,
        private GatewayDelegatedTokenStoreInterface $tokens,
        private GatewayLoginCallbackClientInterface $callback,
        private GatewayLoginCallbackEncoderInterface $encoder,
        private GatewayLoginCompletionClaimInterface $claims,
        private CancelGatewayLoginAction $cancel,
    ) {}

    public function execute(#[SensitiveParameter] string $user_id): GatewayLoginOutcome
    {
        $context = $this->contexts->pending();
        if ($context === null) {
            return GatewayLoginOutcome::Skipped;
        }
        $delivery = $this->contexts->pendingDelivery();
        $ttl = $context->expires_at - time();
        if ($ttl <= 0) {
            $this->cancel->execute();

            return GatewayLoginOutcome::Expired;
        }

        $claim = $this->claims->acquire(
            $context->project_id,
            $context->integration_id,
            $context->challenge_id,
            $user_id,
            $ttl,
            $delivery !== null,
        );
        if ($claim['status'] === 'completed_delivered') {
            $this->contexts->clear();

            return GatewayLoginOutcome::Delivered;
        }
        if ($claim['status'] === 'completed_rejected') {
            $this->contexts->clear();

            return GatewayLoginOutcome::Rejected;
        }
        if ($claim['status'] !== 'acquired' || ! is_string($claim['owner'] ?? null)) {
            return in_array($claim['status'], ['busy', 'pending'], true)
                ? GatewayLoginOutcome::Pending
                : ($claim['status'] === 'other_user' ? GatewayLoginOutcome::Rejected : GatewayLoginOutcome::Unavailable);
        }

        $owner = $claim['owner'];
        try {
            if ($delivery !== null) {
                if ($delivery->user_id !== $user_id
                    || $delivery->project_id !== $context->project_id
                    || $delivery->integration_id !== $context->integration_id
                    || $delivery->challenge_id !== $context->challenge_id
                    || $delivery->channel_identity_id !== $context->channel_identity_id
                    || $delivery->expires_at !== $context->expires_at
                    || ! hash_equals($delivery->challenge, $context->challenge)
                    || $delivery->delegated_token_expires_at <= time()
                    || $delivery->attempts >= self::MAX_DELIVERY_ATTEMPTS) {
                    return $this->terminal($context, $user_id, $owner, false, $delivery);
                }
            } else {
                if (! $this->contexts->matchesLocalBinding($context)) {
                    return $this->terminal($context, $user_id, $owner, false);
                }

                if (! $this->claims->reserveIssuance(
                    $context->project_id,
                    $context->integration_id,
                    $context->challenge_id,
                    $user_id,
                    $owner,
                    $ttl,
                )) {
                    return $this->terminal($context, $user_id, $owner, false);
                }

                if (preg_match('/\A[1-9][0-9]*\z/', $user_id) !== 1) {
                    return $this->terminal($context, $user_id, $owner, false);
                }

                $persisted_delivery = false;
                $issued = $this->tokens->issueWithPersistedDelivery(
                    $user_id,
                    time() + 86_400,
                    function (\App\Modules\Gateway\Application\Login\DTOs\GatewayDelegatedTokenDTO $issued) use ($context, $user_id, &$delivery, &$persisted_delivery): bool {
                        if (strlen($issued->plain_text_token) > 8192
                            || preg_match('/\A[\x21-\x7E]+\z/', $issued->plain_text_token) !== 1
                            || str_contains($issued->plain_text_token, ',')) {
                            return false;
                        }

                        $callback = new GatewayLoginCallbackDTO(
                            $context->project_id,
                            $context->integration_id,
                            $context->challenge_id,
                            $context->channel_identity_id,
                            $context->challenge,
                            'dios-vivo:user:'.$user_id,
                            $issued->plain_text_token,
                            $issued->expires_at,
                        );
                        $body = $this->encoder->encode($callback);
                        $delivery = new PendingGatewayLoginDTO(
                            $context->project_id,
                            $context->integration_id,
                            $context->challenge_id,
                            $context->channel_identity_id,
                            $context->challenge,
                            $context->received_at,
                            $context->expires_at,
                            $user_id,
                            $issued->plain_text_token,
                            $issued->id,
                            $issued->expires_at,
                            $body,
                            0,
                        );
                        $persisted_delivery = $this->contexts->persistDelivery($delivery);

                        return $persisted_delivery;
                    },
                );
                if ($issued === null || ! $persisted_delivery || $delivery === null) {
                    return $this->terminal($context, $user_id, $owner, false);
                }
            }

            if (! $this->tokens->matches(
                $delivery->token_id,
                $user_id,
                $delivery->delegated_token,
                $delivery->delegated_token_expires_at,
            )) {
                return $this->terminal($context, $user_id, $owner, false, $delivery);
            }

            while ($delivery->attempts < self::MAX_DELIVERY_ATTEMPTS) {
                if (time() >= $delivery->expires_at) {
                    return $this->terminal($context, $user_id, $owner, false, $delivery);
                }
                $delivery = new PendingGatewayLoginDTO(
                    $delivery->project_id,
                    $delivery->integration_id,
                    $delivery->challenge_id,
                    $delivery->channel_identity_id,
                    $delivery->challenge,
                    $delivery->received_at,
                    $delivery->expires_at,
                    $delivery->user_id,
                    $delivery->delegated_token,
                    $delivery->token_id,
                    $delivery->delegated_token_expires_at,
                    $delivery->request_body,
                    $delivery->attempts + 1,
                );
                if (! $this->contexts->persistDelivery($delivery)) {
                    return $this->terminal($context, $user_id, $owner, false, $delivery);
                }

                $outcome = $this->callback->deliver($delivery);
                if ($outcome === GatewayLoginOutcome::Delivered) {
                    $this->terminal($context, $user_id, $owner, true);

                    return GatewayLoginOutcome::Delivered;
                }
                if ($outcome === GatewayLoginOutcome::Rejected) {
                    return $this->terminal($context, $user_id, $owner, false, $delivery);
                }
                if ($outcome === GatewayLoginOutcome::Expired) {
                    $terminal = $this->terminal($context, $user_id, $owner, false, $delivery);

                    return $terminal === GatewayLoginOutcome::Transient
                        ? $terminal
                        : GatewayLoginOutcome::Expired;
                }
                if (time() >= $delivery->expires_at) {
                    return $this->terminal($context, $user_id, $owner, false, $delivery);
                }
            }

            // Three attempts total, including the original POST. Never release a
            // retryable claim after its encrypted exact request's budget is spent.
            return $this->terminal($context, $user_id, $owner, false, $delivery);
        } catch (Throwable) {
            if ($delivery !== null && $delivery->expires_at <= time()) {
                return $this->terminal($context, $user_id, $owner, false, $delivery);
            }

            return GatewayLoginOutcome::Transient;
        } finally {
            $this->claims->release(
                $context->project_id,
                $context->integration_id,
                $context->challenge_id,
                $owner,
            );
        }
    }

    private function terminal(
        \App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO $context,
        string $user_id,
        string $owner,
        bool $delivered,
        ?PendingGatewayLoginDTO $delivery = null,
    ): GatewayLoginOutcome {
        if (! $delivered && $delivery !== null && ! $this->tokens->revoke($delivery->token_id)) {
            return GatewayLoginOutcome::Transient;
        }
        $this->contexts->clear();
        $this->claims->complete(
            $context->project_id,
            $context->integration_id,
            $context->challenge_id,
            $user_id,
            $owner,
            max(1, $context->expires_at - time()),
            $delivered,
        );

        return $delivered ? GatewayLoginOutcome::Delivered : GatewayLoginOutcome::Rejected;
    }
}
