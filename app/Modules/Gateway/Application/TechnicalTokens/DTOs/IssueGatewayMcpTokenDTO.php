<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\TechnicalTokens\DTOs;

use App\Shared\DTOs\BaseDTO;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use SensitiveParameter;

final readonly class IssueGatewayMcpTokenDTO extends BaseDTO
{
    private const FORMAT = 'Y-m-d\TH:i:s\Z';

    public function __construct(public DateTimeImmutable $expires_at) {}

    public static function rules(): array
    {
        return ['expires_at' => ['bail', 'required', 'string', 'date_format:'.self::FORMAT]];
    }

    public static function withoutValidation(#[SensitiveParameter] array $data): static
    {
        if (is_string($data['expires_at'] ?? null)) {
            $date = DateTimeImmutable::createFromFormat('!'.self::FORMAT, $data['expires_at'], new DateTimeZone('UTC'));
            if ($date === false) {
                throw new InvalidArgumentException('Invalid UTC expiry.');
            }

            $data['expires_at'] = $date;
        }

        return parent::withoutValidation($data);
    }
}
