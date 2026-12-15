<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Gateway\Application\Login\Actions\CancelGatewayLoginAction;
use App\Modules\Gateway\Application\Login\Actions\CompleteGatewayLoginAction;
use App\Modules\Gateway\Application\Login\Actions\ExpireGatewayLoginAction;
use App\Modules\Gateway\Application\Login\Actions\HasPendingGatewayLoginAction;
use App\Modules\Gateway\Application\Login\Enums\GatewayLoginOutcome;
use App\Modules\Gateway\Presentation\Http\Middleware\ProtectGatewayLoginSession;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers {
        login as protected authenticateGuestLogin;
    }

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct(
        private readonly CompleteGatewayLoginAction $completeGatewayLogin,
        private readonly HasPendingGatewayLoginAction $hasPendingGatewayLogin,
        private readonly ExpireGatewayLoginAction $expireGatewayLogin,
        private readonly CancelGatewayLoginAction $cancelGatewayLogin,
    ) {
        $this->middleware('guest')->except(['logout', 'showLoginForm', 'login']);
        $this->middleware(ProtectGatewayLoginSession::class)->only(['showLoginForm', 'login', 'logout']);
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function showLoginForm(Request $request)
    {
        $this->expireGatewayLogin->execute();
        $pending = $this->hasPendingGatewayLogin->execute();
        if ($request->user() !== null && ! $pending
            && ! $request->session()->has('gateway_login_result')) {
            return redirect('/admin');
        }

        return response()->view('auth.login', [
            'gatewayLoginMode' => $request->user() !== null
                ? ($pending ? 'confirm' : 'result')
                : 'login',
            'gatewayLoginPending' => $pending,
        ]);
    }

    public function login(Request $request)
    {
        if ($request->user() !== null) {
            if (! $request->routeIs('gateway.login')
                || ! $request->boolean('confirm_gateway_link')
                || ! $this->hasPendingGatewayLogin->execute()) {
                return redirect('/admin/login');
            }

            $response = $this->completeForUser($request->user()->getAuthIdentifier());

            return $response ?? redirect('/admin');
        }

        return $this->authenticateGuestLogin($request);
    }

    public function username()
    {
        return "ci";
    }

    protected function credentials(Request $request)
    {
        return array_merge(
            $request->only($this->username(), 'password'),
            ['is_enabled' => 1],
        );
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        $errors = [$this->username() => trans('auth.failed')];

        // Load user from database
        $user = User::where($this->username(), $request->{$this->username()})->first();

        // Check if user was successfully loaded, that the password matches
        // and active is not 1. If so, override the default error message.
        if ($user && Hash::check($request->password, $user->password) && $user->is_enabled != 1) {
            $errors = [$this->username() => 'Your account is not active.'];
        }


        if ($request->expectsJson()) {
            return response()->json($errors, 422);
        }

        return redirect()->back()
            ->withInput($request->only($this->username(), 'remember'))
            ->withErrors($errors);
    }

    protected function authenticated(Request $request, $user)
    {
        if (! $request->routeIs('gateway.login') || ! $this->hasPendingGatewayLogin->execute()) {
            return null;
        }

        return $this->completeForUser($user->getAuthIdentifier());
    }

    private function completeForUser(mixed $user_id)
    {
        $fresh_user = is_numeric($user_id)
            ? User::query()->useWritePdo()->find($user_id)
            : null;
        if (! $fresh_user instanceof User || $fresh_user->trashed() || (int) $fresh_user->is_enabled !== 1) {
            $this->cancelGatewayLogin->execute();

            return redirect('/admin/login')->with('gateway_login_result', 'rejected');
        }

        $outcome = $this->completeGatewayLogin->execute((string) $fresh_user->getKey());
        if (in_array($outcome, [
            GatewayLoginOutcome::Transient,
            GatewayLoginOutcome::Pending,
            GatewayLoginOutcome::Unavailable,
        ], true)) {
            return redirect('/admin/login')
                ->with('gateway_login_result', 'pending');
        }
        if (in_array($outcome, [GatewayLoginOutcome::Rejected, GatewayLoginOutcome::Expired], true)) {
            return redirect('/admin/login')
                ->with('gateway_login_result', $outcome === GatewayLoginOutcome::Expired ? 'expired' : 'rejected');
        }

        return null;
    }

    public function logout(Request $request)
    {
        $this->cancelGatewayLogin->execute();
        $this->guard()->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if ($response = $this->loggedOut($request)) {
            return $response;
        }

        return $request->wantsJson()
            ? new JsonResponse([], 204)
            : redirect('/admin/login');
    }
}
