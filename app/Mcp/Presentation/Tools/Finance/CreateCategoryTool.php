<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Categories\Actions\CreateCategoryAction;
use App\Modules\Finance\Application\Categories\DTOs\CreateCategoryDTO;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Finance\Domain\Exceptions\CategoryCreationRejected;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Throwable;

#[Name('create_category')]
#[Description('Create a financial subcategory under Ingreso or Egreso. Does not register a movement.')]
#[IsIdempotent]
final class CreateCategoryTool extends Tool
{
    protected ?array $meta = ['gateway/managed-idempotency-key' => true];

    public function __construct(private readonly CreateCategoryAction $action) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->min(1)->max(255)->required(),
            'type' => $schema->string()->enum(array_column(MovementType::cases(), 'value'))->required(),
            'idempotency_key' => $schema->string()->min(1)->max(128)->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'category_id' => $schema->string()->min(1)->max(20)->required(),
            'name' => $schema->string()->required(),
            'type' => $schema->string()->enum(array_column(MovementType::cases(), 'value'))->required(),
        ];
    }

    public function toArray(): array
    {
        $tool = parent::toArray();
        $tool['inputSchema']['additionalProperties'] = false;

        return $tool;
    }

    public function handle(Request $request, HttpRequest $httpRequest): Response|ResponseFactory
    {
        $actor = $httpRequest->attributes->get(GatewayFinancialActor::class);
        if (! $actor instanceof GatewayFinancialActor) {
            return Response::error('actor_required');
        }

        $arguments = $request->all();
        if (array_diff_key($arguments, ['name' => true, 'type' => true, 'idempotency_key' => true]) !== []) {
            return Response::error('invalid_arguments');
        }

        try {
            $input = CreateCategoryDTO::from(['user_id' => $actor->gatewayActorId()] + $arguments);
            $result = $this->action->execute($input);

            return Response::structured([
                'category_id' => $result->category_id,
                'name' => $result->name,
                'type' => $result->type,
            ]);
        } catch (ValidationException $failure) {
            return Response::error(array_keys($failure->errors()) === ['user_id'] ? 'actor_required' : 'invalid_arguments');
        } catch (CategoryCreationRejected $failure) {
            return Response::error($failure->getMessage());
        } catch (Throwable) {
            return Response::error('category_write_unavailable');
        }
    }
}
