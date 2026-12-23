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

    public function rules()
    {
        return UpdateUserDTO::rules();
    }

    public function messages()
    {
        return UpdateUserDTO::messages();
    }

    public function toDto(): UpdateUserDTO
    {
        return UpdateUserDTO::withoutValidation($this->validated());
    }
}
