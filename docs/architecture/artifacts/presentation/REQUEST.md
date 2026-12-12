# REQUEST

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Requests/`

## Rules
- Input keys use snake_case; normalize validated values explicitly before DTO mapping.
- One Request per feature/input contract; extend shared base only for genuinely shared rules.
- Transport validation is not business authorization; never accept actor identity from body.

## Example
`CreateExpenseRequest.php` (illustrative target PHP; not existing schema).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;

final class CreateExpenseRequest extends FormRequest {
    public function authorize(): bool { return $this->user() !== null; }
    public function rules(): array {
        return ['account_id' => ['required','string'],
            'amount' => ['required','integer','min:1'],
            'currency' => ['required','regex:/^[A-Z]{3}$/D']];
    }
}
```

## Testing
Test invalid and valid input.
