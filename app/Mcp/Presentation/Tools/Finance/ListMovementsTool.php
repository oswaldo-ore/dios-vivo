<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Movements\Actions\SearchMovementsAction;
use App\Modules\Finance\Application\Movements\DTOs\MovementSearchDTO;
use App\Modules\Finance\Domain\Enums\MovementType;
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
        private readonly Config $config,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'date_start' => $schema->string()->format('date'),
            'date_end' => $schema->string()->format('date'),
            'category_id' => $schema->integer()->min(0)->default(0),
            'type' => $schema->string()->enum(array_column(MovementType::cases(), 'value')),
            'page' => $schema->integer()->min(1)->max(1000)->default(1),
            'per_page' => $schema->integer()->min(1)->max(100)->default(25),
        ];
    }

    public function handle(Request $request, HttpRequest $httpRequest): Response|ResponseFactory
    {
        $actor = $httpRequest->attributes->get(GatewayFinancialActor::class);
        if (!$actor instanceof GatewayFinancialActor) {
            return Response::error('actor_required');
        }

        $arguments = $request->all();
        $argumentRules = array_diff_key(MovementSearchDTO::rules(), ['user_id' => true]);
        if (array_diff_key($arguments, $argumentRules) !== []) {
            return Response::error('invalid_arguments');
        }

        try {
            $input = MovementSearchDTO::from(['user_id' => $actor->gatewayActorId()] + $arguments);
        } catch (ValidationException $failure) {
            foreach ($failure->validator->failed() as $field => $rules) {
                if (! in_array($field, ['date_start', 'date_end'], true)
                    || array_diff_key($rules, ['Regex' => true, 'DateFormat' => true]) !== []) {
                    return Response::error('invalid_arguments');
                }
            }

            return Response::error('invalid_period');
        }

        $now = Date::now($this->config->get('app.timezone', 'UTC'))->toDateTimeImmutable();

        try {
            $result = $this->action->execute($input, $now);
            $lines = array_map(static function (array $item): string {
                $description = Str::limit($item['description'], 80);

                return "{$item['date']} · {$item['type']} · {$item['amount']} · {$description}";
            }, array_slice($result->items, 0, 5));
            $summary = $lines === [] ? 'No encontré movimientos en esta página.' : "Movimientos:\n- ".implode("\n- ", $lines);
            if ($result->total > count($lines)) {
                $summary .= "\nCoincidencias en total: {$result->total}.";
            }

            return GatewayMcpReadResult::make([
                'items' => $result->items,
                'page' => $result->page,
                'per_page' => $result->per_page,
                'total' => $result->total,
            ], $summary);
        } catch (InvalidMovementPeriod) {
            return Response::error('invalid_period');
        } catch (MovementResultLimit) {
            return Response::error('result_limit');
        } catch (Throwable) {
            return Response::error('finance_read_unavailable');
        }
    }
}
