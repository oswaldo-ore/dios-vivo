<?php

namespace App\Providers;

use App\Models\Business;
use App\Models\User;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategorySearchRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\MovementSearchRepositoryInterface;
use App\Modules\Finance\Infrastructure\Repositories\CategorySearchRepository;
use App\Modules\Finance\Infrastructure\Repositories\BusinessRepository;
use App\Modules\Finance\Infrastructure\Repositories\CategoryRepository;
use App\Modules\Finance\Infrastructure\Repositories\BookRepository;
use App\Modules\Finance\Infrastructure\Repositories\MovementSearchRepository;
use App\Modules\Finance\Infrastructure\Repositories\MySqlIdempotencyRepository;
use App\Modules\Gateway\Application\Contracts\GatewayAssistantClient;
use App\Modules\Gateway\Application\Contracts\GatewayLifecycleLock;
use App\Modules\Gateway\Application\Contracts\GatewayLoginContextStoreInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCallbackClientInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCallbackEncoderInterface;
use App\Modules\Gateway\Application\Contracts\GatewayProjectSettingsClientInterface;
use App\Modules\Gateway\Application\Contracts\GatewayDelegatedTokenStoreInterface;
use App\Modules\Gateway\Application\Contracts\GatewayLoginCompletionClaimInterface;
use App\Modules\Gateway\Application\Contracts\GatewayQrEncoder;
use App\Modules\Gateway\Application\Contracts\GatewayTechnicalPrincipalResolverInterface;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Domain\Contracts\GatewayTechnicalTokenRepositoryInterface;
use App\Modules\Gateway\Infrastructure\Adapters\FileGatewayLifecycleLock;
use App\Modules\Gateway\Infrastructure\Adapters\EncryptedGatewayLoginContextStore;
use App\Modules\Gateway\Infrastructure\Adapters\CacheGatewayLoginCompletionClaim;
use App\Modules\Gateway\Infrastructure\Adapters\GatewayLoginCallbackEncoder;
use App\Modules\Gateway\Infrastructure\Adapters\SanctumGatewayDelegatedTokenStore;
use App\Modules\Gateway\Infrastructure\Adapters\SanctumGatewayTechnicalPrincipalResolver;
use App\Modules\Gateway\Infrastructure\Adapters\GatewayQrImageEncoder;
use App\Modules\Gateway\Infrastructure\Clients\GatewayRestAssistantClient;
use App\Modules\Gateway\Infrastructure\Repositories\GatewayIntegrationRepository;
use App\Modules\Gateway\Infrastructure\Repositories\SanctumGatewayTechnicalTokenRepository;
use App\Modules\Gateway\Presentation\Http\Middleware\RequireEnabledGatewayAdministrator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(BusinessRepositoryInterface::class, BusinessRepository::class);
        $this->app->bind(CategorySearchRepositoryInterface::class, CategorySearchRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, CategoryRepository::class);
        $this->app->bind(MovementSearchRepositoryInterface::class, MovementSearchRepository::class);
        $this->app->bind(BookRepositoryInterface::class, BookRepository::class);
        $this->app->bind(IdempotencyRepositoryInterface::class, MySqlIdempotencyRepository::class);
        $this->app->bind(GatewayAssistantClient::class, GatewayRestAssistantClient::class);
        $this->app->bind(GatewayProjectSettingsClientInterface::class, GatewayRestAssistantClient::class);
        $this->app->bind(GatewayIntegrationRepositoryInterface::class, GatewayIntegrationRepository::class);
        $this->app->bind(GatewayTechnicalTokenRepositoryInterface::class, SanctumGatewayTechnicalTokenRepository::class);
        $this->app->bind(GatewayTechnicalPrincipalResolverInterface::class, SanctumGatewayTechnicalPrincipalResolver::class);
        $this->app->bind(GatewayLifecycleLock::class, FileGatewayLifecycleLock::class);
        $this->app->bind(GatewayLoginContextStoreInterface::class, EncryptedGatewayLoginContextStore::class);
        $this->app->bind(GatewayLoginCallbackClientInterface::class, GatewayRestAssistantClient::class);
        $this->app->bind(GatewayLoginCallbackEncoderInterface::class, GatewayLoginCallbackEncoder::class);
        $this->app->bind(GatewayDelegatedTokenStoreInterface::class, SanctumGatewayDelegatedTokenStore::class);
        $this->app->bind(GatewayLoginCompletionClaimInterface::class, CacheGatewayLoginCompletionClaim::class);
        $this->app->bind(GatewayQrEncoder::class, GatewayQrImageEncoder::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if (env('APP_ENV') === 'produccion') {
            URL::forceScheme('https');
        }

        $enabledAdministrator = static fn (User $user): bool => $user->isEnabledAdmin();
        Gate::define(RequireEnabledGatewayAdministrator::ABILITY, $enabledAdministrator);
        Gate::define('manage-user-accounts', $enabledAdministrator);

        view()->composer('*',function($view){
            // These screens do not use business data; the legacy helper can create a row on read.
            if (Route::is('admin.gateway.whatsapp.index', 'admin.gateway.settings.*', 'password.confirm')) {
                return;
            }

            $business = Business::getBusiness();
            if(auth()->check()){
                $business = Business::getBusiness();
                $view->with(compact('business'));
            }
            if(Route::is('report.public')){
                $view->with(compact('business'));
            }


        });
    }
}
