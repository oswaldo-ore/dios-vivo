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
    protected function prepareForValidation(): void
    {
        if ($this->has('rol_id')) {
            $this->merge(['rol_id' => (int) $this->input('rol_id')]);
        }
    }

    public function rules()
    {
        return CreateUserDTO::rules();
    }

    public function messages()
    {
        return CreateUserDTO::messages();
    }
}
