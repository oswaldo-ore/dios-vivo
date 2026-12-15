<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use SensitiveParameter;

final readonly class StoreGatewayLoginContextAction
{
    public function __construct(private GatewayLoginContextStoreInterface $contexts) {}

    /**
     * @return array{status: string, next_path?: string}
     */
    public function execute(
        #[SensitiveParameter] GatewayLoginContextDTO $context,
    ): array {
        $status = $this->contexts->persist($context);
        if ($status !== 'stored') {
            return ['status' => $status];
        }

        return [
            'status' => 'stored',
            'next_path' => '/admin/login',
        ];
    }
}
