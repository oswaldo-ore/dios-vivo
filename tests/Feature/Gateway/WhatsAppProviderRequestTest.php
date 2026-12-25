<?php

declare(strict_types=1);

use App\Modules\Gateway\Presentation\Http\Requests\StartWhatsAppConnectionRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

it('accepts empty start input without forwarding a form CSRF token', function () {
    $request = StartWhatsAppConnectionRequest::create('/synthetic', 'POST', ['_token' => 'synthetic']);
    $request->setContainer($this->app)->validateResolved();

    expect($request->validated())->toBe([]);
});

it('rejects unexpected or unsupported start inputs without echoing them', function (array $input) {
    $request = StartWhatsAppConnectionRequest::create('/synthetic', 'POST', $input);
    try {
        $request->setContainer($this->app)->validateResolved();
    } catch (HttpResponseException $failure) {
        $response = $failure->getResponse();
        expect($response->getStatusCode())->toBe(422)
            ->and($response->getContent())->toBe('{"code":"invalid_request"}')
            ->and($response->headers->get('Cache-Control'))->toContain('no-store');

        return;
    }

    test()->fail('Expected invalid request.');
})->with([
    'phone' => [['phone_e164' => '+12025550123']],
    'provider' => [['provider' => 'evolution']],
    'injected scope' => [['project_key' => 'untrusted']],
    'injected infrastructure' => [['serverId' => 'untrusted']],
]);
