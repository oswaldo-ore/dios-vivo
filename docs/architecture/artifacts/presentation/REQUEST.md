# REQUEST

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Http/Requests/`.
- **Purpose:** Validate and normalize transport input before DTO construction.
- **Input / output:** HTTP request data / validated, normalized data.
- **Dependencies:** Laravel FormRequest and Application DTO validation contract.
- **Allowed:** Authentication checks, strict-field/transport policy, rules/messages delegation and explicit normalization.
- **Forbidden:** Business authorization, Action execution, arbitrary actor identity from body/query or unvalidated DTO construction.
- **Special:** Data-bearing FormRequests delegate shared rules/messages to the DTO and expose `toDto()`; empty-input Requests need no synthetic DTO.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Requests/`

## Naming Convention

- **File / class:** `{ResourceOrFeature}{Operation}Request.php` / matching class (for example, `IncomeSearchRequest`, `CreateExpenseRequest`).
- **Namespace:** `App\Modules\{Module}\Presentation\Http\Requests`.
- **Framework methods:** Preserve `authorize()`, `rules()` and `messages()` signatures. Provide a typed `toDto()` for data-bearing Requests.
- **Input keys:** snake_case; keep request-only transport policy in this class.

## Rules
- Input keys use snake_case; normalize validated values explicitly before DTO mapping.
- One Request per feature/input contract; extend shared base only for genuinely shared rules.
- Transport validation is not business authorization; never accept actor identity from body.
- Derive the trusted Finance `user_id` string from the authenticated request user. Do not map identity from the body or query. The Action still enforces existing business authorization.
- Data-bearing FormRequests delegate `rules()` and `messages()` to the input DTO. In `toDto()`, use `withoutValidation()` with validated input and any server-owned context; apply [BaseDTO](../shared/BASE_DTO.md). Do not call `from()` on the same data. Keep HTTP authorization and transport policy in the Request. Empty-input Requests need no DTO.
- Use a separate boundary input DTO only under the [DTO mapping standard](../application/DTO.md#rules). Remove DTOs that only carry a retired wire encoding.
- Normalize a financial request's wire representation and obtain its authenticated actor before handing it to the shared validation contract. Keep channel-specific requirements, such as whether an idempotency key must be supplied, separate from financial rules.
- Use Laravel's input-source APIs to select body data for financial writes. Keep monetary values as strings and use transport hooks only for distinctions the shared validation cannot observe, such as original actor input or the difference between a JSON list and an object with numeric keys.
- Limit `validationData()` to selecting the transport data and adding trusted context. Use the owning DTO's native validation rules to accept compatible form representations and hydrate them to the typed properties after validation. Do not coerce fields before validation.
- Keep transport-only checks in Presentation and reuse the [DTO validation strategy](../application/DTO.md#rules) for structure shared by consumers. When the producers are controlled, prefer a structured request body to parsing encoded JSON fields in the Request.
- Keep Request code to authorization, DTO rules/messages, trusted-context mapping, minimal transport normalization, and validation failure responses. Do not implement monetary conversion, payload traversal, or business policy in a Request.
- Use Laravel's default validation response: field errors with HTTP 422 for JSON clients and a redirect with errors for browser forms. Override `failedValidation()` only for an established transport response or to prevent unsafe input flashing. Do not use `after()` for checks already expressed in the DTO. Preserve only the protocol checks that the decoded DTO cannot enforce.

## Example
`IncomeSearchRequest.php` (illustrative HTTP adapter).

```php
<?php
declare(strict_types=1);

namespace App\Modules\Finance\Presentation\Http\Requests;

use App\Modules\Finance\Application\Incomes\DTOs\IncomeSearchDTO;
use Illuminate\Foundation\Http\FormRequest;

final class IncomeSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return IncomeSearchDTO::rules();
    }

    public function messages(): array
    {
        return IncomeSearchDTO::messages();
    }

    public function toDto(): IncomeSearchDTO
    {
        return IncomeSearchDTO::withoutValidation($this->validated());
    }
}
```

Construct the DTO from `$this->validated()` after explicit normalization. If `null` is valid for a filter, preserve its key when mapping. The current Finance search DTOs, `CategorySearchDTO` and `MovementSearchDTO`, are used by MCP Requests and preserve those tools' strict boolean/integer and null-validation behavior.

HTTP search flow: Request validation using DTO rules → validated DTO → Action → repository contract → specialized repository and shared search base → Model/database → Resource response.

## Testing
Test invalid and valid input.
