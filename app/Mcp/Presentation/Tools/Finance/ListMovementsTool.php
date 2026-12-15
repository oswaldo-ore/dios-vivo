<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Movements\Actions\SearchMovementsAction;
use App\Modules\Finance\Application\Movements\DTOs\MovementSearchDTO;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Domain\Exceptions\InvalidMovementPeriod;
use App\Modules\Finance\Domain\Exceptions\MovementResultLimit;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Throwable;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_movements')]
#[Description('List financial movements in a bounded date range, with optional category and type filters.')]
#[IsReadOnly]
final class ListMovementsTool extends Tool
{
    public function __construct(
        private readonly SearchMovementsAction $action,
        private readonly HttpRequest $httpRequest,
        private readonly Config $config,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'date_start' => $schema->string()->format('date'),
            'date_end' => $schema->string()->format('date'),
            'category_id' => $schema->integer()->min(0)->default(0),
            'type' => $schema->string()->enum(['ingreso', 'egreso']),
            'page' => $schema->integer()->min(1)->max(1000)->default(1),
            'per_page' => $schema->integer()->min(1)->max(100)->default(25),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $actor = $this->httpRequest->attributes->get(GatewayFinancialActor::class);
        if (!$actor instanceof GatewayFinancialActor) {
            return Response::error('actor_required');
        }

        $rules = MovementSearchDTO::rules();
        if (array_diff_key($request->all(), $rules) !== []) {
            return Response::error('invalid_arguments');
        }

        try {
            $data = $request->validate($rules, MovementSearchDTO::messages());
        } catch (ValidationException) {
            return Response::error('invalid_arguments');
        }

        $input = MovementSearchDTO::fromValidated(new FinancialActor($actor->gatewayActorId()), $data);
        $now = Date::now($this->config->get('app.timezone', 'UTC'))->toDateTimeImmutable();

        try {
            $result = $this->action->execute($input, $now);
            $lines = array_map(static function (array $item): string {
                $description = Str::limit($item['description'], 80);

                return "{$item['date']} · {$item['type']} · {$item['amount']} · {$description}";
            }, array_slice($result['items'], 0, 5));
            $summary = $lines === [] ? 'No encontré movimientos en esta página.' : "Movimientos:\n- ".implode("\n- ", $lines);
            if ($result['total'] > count($lines)) {
                $summary .= "\nCoincidencias en total: {$result['total']}.";
            }

            return GatewayMcpReadResult::make($result, $summary);
        } catch (InvalidMovementPeriod) {
            return Response::error('invalid_period');
        } catch (MovementResultLimit) {
            return Response::error('result_limit');
        } catch (Throwable) {
            return Response::error('finance_read_unavailable');
        }
    }
}
