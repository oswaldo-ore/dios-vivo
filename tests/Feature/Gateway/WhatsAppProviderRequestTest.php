<?php

declare(strict_types=1);

use App\Modules\Gateway\Presentation\Http\Requests\StartWhatsAppConnectionRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

it('validates the selected provider and phone without forwarding a form CSRF token', function () {
    $input = ['provider' => 'evolution', 'phone_e164' => '+12025550123'];
    $request = StartWhatsAppConnectionRequest::create('/synthetic', 'POST', $input + ['_token' => 'synthetic']);
    $request->setContainer($this->app)->validateResolved();

    expect($request->validated())->toEqual($input);
});

it('rejects unexpected or unsupported start inputs without echoing them', function (array $input) {
    $request = StartWhatsAppConnectionRequest::create('/synthetic', 'POST', ['phone_e164' => '+12025550123', ...$input]);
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
    'missing provider' => [[]],
    'unsupported provider' => [['provider' => 'meta']],
    'injected scope' => [['provider' => 'evolution', 'project_key' => 'untrusted']],
    'injected infrastructure' => [['provider' => 'evolution', 'serverId' => 'untrusted']],
]);
