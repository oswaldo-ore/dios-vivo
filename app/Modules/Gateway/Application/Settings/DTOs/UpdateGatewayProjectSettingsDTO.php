<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Settings\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class UpdateGatewayProjectSettingsDTO extends BaseDTO
{
    private const PLAIN_ENDPOINT = 'regex:~\Ahttps?://[^/?#@]+(?:/[^?#]*)?\z~i';

    public function __construct(
        public string $section,
        public string $etag,
        public ?string $login_url = null,
        public ?string $url = null,
        #[SensitiveParameter] public ?string $technical_credential = null,
        public ?string $name = null,
        public ?string $prompt = null,
    ) {}

    public static function rules(string $section): array
    {
        $fields = match ($section) {
            'login' => ['login_url' => ['required', 'string', 'max:2048', 'url:https', self::PLAIN_ENDPOINT]],
            'mcp' => [
                'url' => ['required_without:technical_credential', 'nullable', 'string', 'max:2048', 'url:http,https', self::PLAIN_ENDPOINT],
                'technical_credential' => [
                    'required_without:url',
                    // Empty controls become null; reject whitespace-only strings that regex validation skips.
                    'required_unless:technical_credential,null',
                    'nullable', 'string', 'max:8192',
                    'regex:#\A[A-Za-z0-9._~+/-]+=*\z#',
                ],
            ],
            'agent' => [
                'name' => ['required_without:prompt', 'nullable', 'string', 'max:200'],
                'prompt' => ['required_without:name', 'nullable', 'string', 'max:100000'],
            ],
        };

        return ['etag' => ['required', 'string', 'regex:/\A"'.$section.'-[1-9][0-9]{0,9}"\z/'], ...$fields];
    }
}
