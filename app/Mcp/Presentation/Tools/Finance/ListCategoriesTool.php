<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Finance\Application\Categories\Actions\SearchCategoriesAction;
use App\Modules\Finance\Application\Categories\DTOs\CategorySearchDTO;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Domain\Exceptions\CategoryResultLimit;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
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

#[Name('list_categories')]
#[Description('List financial categories and their immediate children.')]
#[IsReadOnly]
final class ListCategoriesTool extends Tool
{
    public function __construct(
        private readonly SearchCategoriesAction $action,
        private readonly HttpRequest $httpRequest,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return ['include_disabled' => $schema->boolean()->default(false)];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $actor = $this->httpRequest->attributes->get(GatewayFinancialActor::class);
        if (!$actor instanceof GatewayFinancialActor) {
            return Response::error('actor_required');
        }

        $rules = CategorySearchDTO::rules();
        if (array_diff_key($request->all(), $rules) !== []) {
            return Response::error('invalid_arguments');
        }

        try {
            $data = $request->validate($rules, CategorySearchDTO::messages());
        } catch (ValidationException) {
            return Response::error('invalid_arguments');
        }

        try {
            $items = $this->action->execute(CategorySearchDTO::fromValidated(new FinancialActor($actor->gatewayActorId()), $data));

            $groups = [];
            foreach ($items as $category) {
                $name = Str::limit($category['name'], 60);
                $children = array_slice($category['children'], 0, 8);
                $labels = array_map(
                    static fn (array $child): string => Str::limit($child['name'], 60)." (#{$child['id']})",
                    $children,
                );
                if (count($category['children']) > count($children)) {
                    $labels[] = '…';
                }
                $groups[] = $labels === [] ? $name : $name.': '.implode(', ', $labels);
                if (count($groups) === 5) {
                    break;
                }
            }
            $summary = $groups === [] ? 'No encontré categorías.' : "Categorías:\n- ".implode("\n- ", $groups);
            if (count($items) > count($groups)) {
                $summary .= "\nHay más categorías disponibles.";
            }

            return GatewayMcpReadResult::make(['items' => $items], $summary);
        } catch (CategoryResultLimit) {
            return Response::error('result_limit');
        } catch (Throwable) {
            return Response::error('finance_read_unavailable');
        }
    }
}
