<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Balances\Actions\GetBalanceAction;
use App\Modules\Finance\Application\Balances\DTOs\GetBalanceDTO;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Throwable;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_balance')]
#[Description('Read the current balance and stored currency of the shared business ledger.')]
#[IsReadOnly]
final class GetBalanceTool extends Tool
{
    public function __construct(private readonly GetBalanceAction $getBalance) {}

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'balance' => $schema->string()->description('Signed decimal string with exactly two fractional digits.')->required(),
            'currency' => $schema->string()->min(1)->required(),
        ];
    }

    public function toArray(): array
    {
        $tool = parent::toArray();
        // The SDK accepts input properties, but has no hook for the enclosing object's policy.
        $tool['inputSchema']['additionalProperties'] = false;

        return $tool;
    }

    public function handle(Request $request, HttpRequest $httpRequest): Response|ResponseFactory
    {
        if ($request->all() !== []) {
            return Response::error('invalid_arguments');
        }

        $actor = $httpRequest->attributes->get(GatewayFinancialActor::class);
        if (! $actor instanceof GatewayFinancialActor) {
            return Response::error('actor_required');
        }

        try {
            $result = $this->getBalance->execute(GetBalanceDTO::withoutValidation(['user_id' => $actor->gatewayActorId()]));

            return GatewayMcpReadResult::make([
                'balance' => $result->balance,
                'currency' => $result->currency,
            ], "Saldo actual: {$result->balance} {$result->currency}");
        } catch (BusinessBalanceUnavailable $failure) {
            return Response::error($failure->reason);
        } catch (Throwable) {
            return Response::error('finance_read_unavailable');
        }
    }
}
