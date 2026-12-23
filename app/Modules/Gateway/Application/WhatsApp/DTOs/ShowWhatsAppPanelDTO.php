<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\WhatsApp\DTOs;

use App\Shared\DTOs\BaseDTO;

final readonly class ShowWhatsAppPanelDTO extends BaseDTO
{
    public const TABS = ['whatsapp', 'mcp'];
    private const LEGACY_TABS = ['login', 'catalog', 'agent'];

    public static function rules(): array
    {
        return ['tab' => ['sometimes', 'required', 'string', 'in:'.implode(',', [...self::TABS, ...self::LEGACY_TABS])]];
    }

    public static function withoutValidation(array $data): static
    {
        if (in_array($data['tab'] ?? null, self::LEGACY_TABS, true)) {
            $data['tab'] = 'whatsapp';
        }

        return parent::withoutValidation($data);
    }

    public function __construct(public string $tab = 'whatsapp') {}
}
