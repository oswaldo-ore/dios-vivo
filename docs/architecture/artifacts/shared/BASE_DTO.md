# BASE DTO

## Quick Contract

- **Location:** `app/Shared/DTOs/BaseDTO.php`.
- **Input validation:** `rules(): array` and `messages(): array` belong to the concrete input DTO.
- **Construction:** `from(array): static` for unvalidated input and `withoutValidation(array): static` for validated or trusted data.
- **Serialization:** `toArray(): array` is shallow.
- Rule-free DTOs, including output DTOs, use typed construction without invoking a validator.

## Naming Convention

Use `BaseDTO` in `App\Shared\DTOs`. Concrete names, namespaces and readonly properties follow [DTO](../application/DTO.md).

## Rules

- `from()` centrally invokes Laravel Validator with the concrete rules and messages, then passes only validated fields to `withoutValidation()`. Rule-free DTOs simply use named construction with trusted data; no absence of rules is a substitute for validating external input.
- Use `withoutValidation()` only for validated data or trusted internal values. Default construction uses constructor names. An override may map validated scalars to enums, Value Objects or nested DTOs but must not validate again. Do not use reflection-based hydration.
- A parent declares collection shape and allowed object keys and includes child rules with `ChildDTO::nestedRules('children.*')` and messages with `ChildDTO::nestedMessages('children.*')`. After validating the whole collection, construct each child with `withoutValidation()`.
- Keep constructors limited to typed initialization. Do not resolve Actions, Services or Repositories, query the database directly, or assign arbitrary request data. Existing Laravel presence rules belong to the validation boundary; state-dependent business decisions belong in Actions.
- Do not expose shallow DTO serialization directly where a response adapter is required, and never log secrets.

## Verification

Test validated-field filtering, custom messages, named construction, defaults, explicit nulls, typed nested collections, and the absence of a second Validator run.
