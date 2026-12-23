<?php

namespace App\Exceptions;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use App\Modules\Gateway\Application\Exceptions\GatewayLifecycleException;
use App\Modules\Gateway\Presentation\Http\Resources\GatewayWhatsAppErrorResponse;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        GatewayAssistantException::class,
        GatewayLifecycleException::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'new_password',
        'confir_password',
        'technical_credential',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->renderable(function (ThrottleRequestsException $failure, Request $request) {
            if ($request->routeIs('gateway.link')) {
                return response('Too Many Attempts.', 429, $failure->getHeaders())
                    ->header('Cache-Control', 'no-store, private')
                    ->header('Pragma', 'no-cache')
                    ->header('Expires', '0')
                    ->header('Referrer-Policy', 'no-referrer');
            }

            return null;
        });

        $this->renderable(function (GatewayAssistantException|GatewayLifecycleException $failure, Request $request) {
            if ($request->routeIs('admin.gateway.whatsapp.*')) {
                return GatewayWhatsAppErrorResponse::from($failure);
            }

            return null;
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
