<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Movements\Actions\RegisterIncomeAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterIncomeDTO;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Throwable;

#[Name('register_income')]
#[Description('Register an income movement in the shared business ledger using an idempotency key.')]
#[IsIdempotent]
final class RegisterIncomeTool extends Tool
{
    protected ?array $meta = ['gateway/managed-idempotency-key' => true];

    public function __construct(private readonly RegisterIncomeAction $action) {}

    public function schema(JsonSchema $schema): array
    {
        return MovementWriteInput::schema($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return MovementWriteInput::outputSchema($schema);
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

        $arguments = MovementWriteInput::validate($request->all());
        if ($arguments === null) {
            return Response::error('invalid_arguments');
        }

        try {
            return Response::structured($this->action->execute(new RegisterIncomeDTO(new FinancialActor($actor->gatewayActorId()), ...$arguments)));
        } catch (BusinessBalanceUnavailable|MovementWriteRejected $failure) {
            return Response::error($failure->reason);
        } catch (Throwable) {
            // SDK debug mode can expose exception messages; never pass SQL or descriptions to it.
            return Response::error('movement_write_unavailable');
        }
    }
}
