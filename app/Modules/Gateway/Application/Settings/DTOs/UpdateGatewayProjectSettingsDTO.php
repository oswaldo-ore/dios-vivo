<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Settings\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class UpdateGatewayProjectSettingsDTO extends BaseDTO
{
    private const PLAIN_ENDPOINT = 'regex:~\Ahttps?://[^/?#@]+(?:/[^?#]*)?\z~i';

    public function __construct(
        public string $etag,
        public ?string $url = null,
        #[SensitiveParameter] public ?string $technical_credential = null,
    ) {}

    public static function rules(): array
    {
        return [
            'etag' => ['required', 'string', 'regex:/\A"mcp-[1-9][0-9]{0,9}"\z/'],
            'url' => ['required_without:technical_credential', 'nullable', 'string', 'max:2048', 'url:http,https', self::PLAIN_ENDPOINT],
            'technical_credential' => [
                'required_without:url',
                // Empty controls become null; reject whitespace-only strings that regex validation skips.
                'required_unless:technical_credential,null',
                'nullable', 'string', 'max:8192',
                'regex:#\A[A-Za-z0-9._~+/-]+=*\z#',
            ],
        ];
    }
}
