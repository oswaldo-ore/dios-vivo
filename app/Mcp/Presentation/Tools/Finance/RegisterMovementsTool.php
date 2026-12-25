<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Movements\Actions\RegisterMovementBatchAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Throwable;

#[Name('register_movements')]
#[Description('Register an ordered batch of income and expense movements in the shared ledger using one idempotency key.')]
#[IsIdempotent]
final class RegisterMovementsTool extends Tool
{
    protected ?array $meta = ['gateway/managed-idempotency-key' => true];

    public function __construct(private readonly RegisterMovementBatchAction $action) {}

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
        $tool['outputSchema']['additionalProperties'] = false;

        return $tool;
    }

    public function handle(Request $request, HttpRequest $httpRequest): Response|ResponseFactory
    {
        $actor = $httpRequest->attributes->get(GatewayFinancialActor::class);
        if (! $actor instanceof GatewayFinancialActor) {
            return Response::error('actor_required');
        }

        $arguments = MovementWriteInput::decodeArguments($request->all(), $httpRequest->getContent());
        if ($arguments === null || ! array_key_exists('idempotency_key', $arguments)
            || array_diff_key($arguments, ['idempotency_key' => true, 'movements' => true]) !== []) {
            return Response::error('invalid_arguments');
        }

        try {
            $input = RegisterMovementBatchDTO::from(['user_id' => $actor->gatewayActorId()] + $arguments);
            $result = $this->action->execute($input);

            return Response::structured([
                'movement_ids' => $result->movement_ids,
                'balance' => $result->balance,
            ]);
        } catch (ValidationException $failure) {
            return Response::error(array_keys($failure->errors()) === ['user_id'] ? 'actor_required' : 'invalid_arguments');
        } catch (InvalidArgumentException) {
            return Response::error('invalid_arguments');
        } catch (BusinessBalanceUnavailable|MovementWriteRejected $failure) {
            return Response::error($failure->reason);
        } catch (Throwable) {
            return Response::error('movement_write_unavailable');
        }
    }
}
