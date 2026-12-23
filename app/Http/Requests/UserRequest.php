<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Modules\Accounts\Application\Users\DTOs\CreateUserDTO;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return CreateUserDTO::rules();
    }

    public function messages()
    {
        return CreateUserDTO::messages();
    }

    public function toDto(): CreateUserDTO
    {
        return CreateUserDTO::withoutValidation($this->validated());
    }
}
