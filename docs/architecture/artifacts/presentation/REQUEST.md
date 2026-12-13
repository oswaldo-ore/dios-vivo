# REQUEST

## Quick Contract

- **Layer / location:** Presentation / `app/Modules/{Module}/Presentation/Http/Requests/`.
- **Purpose:** Validate and normalize transport input before DTO construction.
- **Input / output:** HTTP request data / validated, normalized data.
- **Dependencies:** Laravel FormRequest and Application DTO validation contract.
- **Allowed:** Authentication checks, strict-field/transport policy, rules/messages delegation and explicit normalization.
- **Forbidden:** Business authorization, Action execution, arbitrary actor identity from body/query or unvalidated DTO construction.
- **Special:** Data-bearing FormRequests delegate rules/messages to DTO; empty-input Requests need no synthetic DTO.
- **Naming:** Follow the Naming Convention section below.

## Layer and location
presentation. `app/Modules/{Module}/Presentation/Http/Requests/`

## Naming Convention

- **File / class:** `{ResourceOrFeature}{Operation}Request.php` / matching class (for example, `IncomeSearchRequest`, `CreateExpenseRequest`).
- **Namespace:** `App\\Modules\\{Module}\\Presentation\\Http\\Requests`.
- **Framework methods:** Preserve `authorize()`, `rules()` and `messages()` signatures; delegate shared input rules/messages to the paired `{Resource}SearchDTO` where specified.
- **Input keys:** snake_case; keep request-only transport policy in this class.

## Rules
- Input keys use snake_case; normalize validated values explicitly before DTO mapping.
- One Request per feature/input contract; extend shared base only for genuinely shared rules.
- Transport validation is not business authorization; never accept actor identity from body.
- Authenticate the HTTP transport and derive the trusted `FinancialActor` from authenticated context in the adapter. Do not map body or query actor IDs into the Finance DTO. The Action still enforces existing business authorization; transport authentication alone is not that authorization.
- Data-bearing FormRequests delegate rules and messages to their application DTO; keep authorization, strict-field checks, status/error payloads and other transport-specific policy in the Request. Empty-input Requests retain transport-only behavior and do not need input DTOs.
- `{Resource}SearchRequest` delegates `rules()` and `messages()` to `{Resource}SearchDTO`, then validates before DTO construction. It may add endpoint-specific rules and messages. MCP tools delegate to the same DTO methods via their MCP Request's `validate($rules, $messages)`; transport rules and schemas still define each public contract.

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
}
```

Construct the DTO from `$request->validated()` after explicit normalization. If `null` is valid for a filter, preserve its key when mapping. The current Finance search DTOs, `CategorySearchDTO` and `MovementSearchDTO`, are used by MCP Requests and preserve those tools' strict boolean/integer and null-validation behavior.

HTTP search flow: Request validation using DTO rules → validated DTO → Action → repository contract → specialized repository and shared search base → Model/database → Resource response.

## Testing
Test invalid and valid input.
