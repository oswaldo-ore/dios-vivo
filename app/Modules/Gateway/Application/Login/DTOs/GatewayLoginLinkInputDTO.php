<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class GatewayLoginLinkInputDTO extends BaseDTO
{
    private const UUID = '[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}';

    public function __construct(#[SensitiveParameter] public string $token) {}

    public static function rules(): array
    {
        return [
            'token' => [
                'bail',
                'required',
                'string',
                'max:256',
                // Encoding 32 bytes leaves two zero pad bits in the final unpadded character.
                'regex:/\Agw1(?:\.'.self::UUID.'){4}\.[A-Za-z0-9_-]{42}[AEIMQUYcgkosw048]\z/',
            ],
        ];
    }

    public static function messages(): array
    {
        return ['token' => 'Invalid link.'];
    }
}
