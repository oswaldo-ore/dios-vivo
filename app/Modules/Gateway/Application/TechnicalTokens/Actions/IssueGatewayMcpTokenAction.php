<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\TechnicalTokens\Actions;

use App\Modules\Gateway\Domain\Contracts\GatewayTechnicalTokenRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class IssueGatewayMcpTokenAction
{
    public function __construct(private GatewayTechnicalTokenRepositoryInterface $tokens) {}

    public function execute(string $expiresAt): ?string
    {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\TH:i:s\Z',
            $expiresAt,
            new DateTimeZone('UTC'),
        );
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d\TH:i:s\Z') !== $expiresAt
            || $date->getTimestamp() <= time()) {
            throw new InvalidArgumentException('Expiry must be a future UTC timestamp in YYYY-MM-DDTHH:MM:SSZ format.');
        }

        return $this->tokens->issueForBoundProject($date);
    }
}
