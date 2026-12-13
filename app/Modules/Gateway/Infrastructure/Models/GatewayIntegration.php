<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

final class GatewayIntegration extends Model implements AuthenticatableContract
{
    use Authenticatable, HasApiTokens;

    public const MCP_DISCOVER = 'mcp:discover';

    public const MCP_CALL = 'mcp:call';

    protected $table = 'gateway_integrations';

    public $incrementing = false;

    protected $attributes = ['id' => 1];

    protected $fillable = [
        'project_key',
        'provider',
        'gateway_project_id',
        'gateway_account_id',
        'assistant_creation_key',
        'admin_bearer',
    ];

    protected $hidden = ['admin_bearer'];

    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'admin_bearer' => 'encrypted',
        ];
    }
}
