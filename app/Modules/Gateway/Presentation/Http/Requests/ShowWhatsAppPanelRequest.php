<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ShowWhatsAppPanelRequest extends FormRequest
{
    // The panel accepts no inputs; authorization is enforced by the route middleware.
    public function rules(): array
    {
        return [];
    }
}
