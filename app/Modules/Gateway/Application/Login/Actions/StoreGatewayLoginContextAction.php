<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\Actions;

use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use SensitiveParameter;

final readonly class StoreGatewayLoginContextAction
{
    public function __construct(private GatewayLoginContextStoreInterface $contexts) {}

    public function execute(
        #[SensitiveParameter] GatewayLoginContextDTO $context,
    ): bool {
        return $this->contexts->persist($context) === 'stored';
    }
}
