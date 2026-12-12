<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRoles;

// R01 — Authentication and authorization.
uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function () {
    $this->seedRoles();
    $this->admin = $this->createAdminUser('admin@test.local', '12345');
});

it('loads the login page', function () {
    $this->get('/admin/login')->assertStatus(200);
});

it('redirects after login with valid credentials', function () {
    $response = $this->post('/admin/login', [
        'ci' => '12345',
        'password' => 'password',
    ]);

    $response->assertRedirect();
    $this->assertAuthenticated();
});

it('rejects invalid login credentials on the CI field', function (string $ci, string $password) {
    $response = $this->post('/admin/login', compact('ci', 'password'));

    $response->assertRedirect();
    $response->assertSessionHasErrors('ci');
    $this->assertGuest();
})->with([
    'wrong password' => ['12345', 'wrongpassword'],
    'unknown CI' => ['99999', 'password'],
]);

it('rejects valid credentials for a disabled account', function () {
    $this->admin->forceFill(['is_enabled' => false])->save();

    $this->from('/admin/login')->post('/admin/login', [
        'ci' => $this->admin->ci,
        'password' => 'password',
    ])->assertRedirect('/admin/login')
        ->assertSessionHasErrors(['ci' => 'Your account is not active.']);

    $this->assertGuest();
});

it('redirects guests on protected routes', function (string $uri) {
    $this->get($uri)->assertRedirect('/admin/login');
})->with([
    'dashboard' => '/admin',
    'books' => '/admin/book',
    'categories' => '/admin/category',
]);

it('clears the session on logout', function () {
    $this->actingAs($this->admin)->post('/admin/logout')->assertRedirect();
    $this->assertGuest();
});

it('requires authentication for the Sanctum user endpoint', function () {
    $this->getJson('/api/user')->assertStatus(401);
});

it('returns the authenticated Sanctum user', function () {
    $token = $this->admin->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/user')
        ->assertStatus(200)
        ->assertJsonFragment(['email' => 'admin@test.local']);
});

it('handles configured API CORS preflight requests through the core middleware', function () {
    $this->call('OPTIONS', '/api/user', [], [], [], [
        'HTTP_ORIGIN' => 'https://client.example.test',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
    ])->assertSuccessful()
        ->assertHeader('Access-Control-Allow-Origin', '*')
        ->assertHeader('Access-Control-Allow-Methods', 'GET')
        ->assertHeader('Access-Control-Allow-Headers', 'authorization,content-type');
});

it('issues Sanctum tokens with and without optional expiry', function () {
    $permanent = $this->admin->createToken('permanent')->accessToken;
    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $permanent->getKey(),
        'name' => 'permanent',
        'expires_at' => null,
    ]);

    $expiry = now()->addHour()->startOfSecond();
    $expiring = $this->admin->createToken('expiring', ['*'], $expiry)->accessToken;
    $this->assertDatabaseHas('personal_access_tokens', [
        'id' => $expiring->getKey(),
        'name' => 'expiring',
        'expires_at' => $expiry->toDateTimeString(),
    ]);
});
