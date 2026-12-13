<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Exceptions;

use RuntimeException;

final class GatewayLifecycleException extends RuntimeException
{
    public const NOT_CONFIGURED = 'not_configured';
    public const ACCOUNT_NOT_SELECTED = 'account_not_selected';
    public const BUSY = 'busy';
    public const COORDINATION_UNAVAILABLE = 'coordination_unavailable';
    public const STORAGE_UNAVAILABLE = 'storage_unavailable';
    public const STALE_GENERATION = 'stale_generation';
    public const UNKNOWN_STATE = 'unknown_state';
    public const OUTCOME_UNKNOWN = 'outcome_unknown';

    /**
     * The public reason is an application code or a redacted GatewayAssistantException reason.
     * Never attach the original failure or remote content.
     */
    public function __construct(
        public readonly string $reason,
        public readonly ?string $correlation_id = null,
    ) {
        parent::__construct('WhatsApp lifecycle operation failed.');
    }
}
