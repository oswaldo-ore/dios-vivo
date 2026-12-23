<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use App\Modules\Gateway\Application\WhatsApp\DTOs\ShowWhatsAppPanelDTO;
use Illuminate\Foundation\Http\FormRequest;

final class ShowWhatsAppPanelRequest extends FormRequest
{
    public function rules(): array
    {
        return ShowWhatsAppPanelDTO::rules();
    }

    public function messages(): array
    {
        return ShowWhatsAppPanelDTO::messages();
    }

    public function toDto(): ShowWhatsAppPanelDTO
    {
        $sessionTab = $this->session()->get('gateway_settings_tab');
        $tab = $this->validated('tab') ?? (in_array($sessionTab, ShowWhatsAppPanelDTO::TABS, true) ? $sessionTab : 'whatsapp');

        return ShowWhatsAppPanelDTO::withoutValidation(['tab' => $tab]);
    }
}
