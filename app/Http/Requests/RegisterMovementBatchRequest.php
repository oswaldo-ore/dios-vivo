<?php

namespace App\Http\Requests;

use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use Illuminate\Foundation\Http\FormRequest;

class RegisterMovementBatchRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return RegisterMovementBatchDTO::rules();
    }
}
