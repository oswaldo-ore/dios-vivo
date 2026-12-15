<?php

namespace App\Http\Requests;

use App\Modules\Accounts\Application\Users\DTOs\UpdateUserDTO;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('rol_id')) {
            $this->merge(['rol_id' => (int) $this->input('rol_id')]);
        }
    }

    public function rules()
    {
        return UpdateUserDTO::rules();
    }

    public function messages()
    {
        return UpdateUserDTO::messages();
    }
}
