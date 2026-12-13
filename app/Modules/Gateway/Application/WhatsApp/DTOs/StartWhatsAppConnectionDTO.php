<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;
use App\Modules\Gateway\Domain\Enums\WhatsAppProvider;

final readonly class StartWhatsAppConnectionDTO extends BaseDTO
{
    public static function rules(): array
    {
        return [
            'phone_e164' => ['required', 'string', 'regex:/\A\+[1-9][0-9]{7,14}\z/'],
            'provider' => ['required', 'string', 'in:'.implode(',', array_column(WhatsAppProvider::cases(), 'value'))],
        ];
    }

    public static function messages(): array { return []; }

    public function __construct(
        #[SensitiveParameter] public string $phone_e164,
        public string $provider,
    ) {}
}
