<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SeedsRoles;

// R02 — User management.
uses(RefreshDatabase::class, SeedsRoles::class);

beforeEach(function () {
    $this->seedRoles();
    $this->admin = $this->createAdminUser()->refresh();
});

it('loads the users index', function () {
    $this->actingAs($this->admin)->get('/admin/users/')->assertStatus(200);
});

it('stores a new user and redirects', function () {
    $response = $this->actingAs($this->admin)->post('/admin/users/', [
        'name' => 'John',
        'last_name' => 'Doe',
        'ci' => '9999',
        'complement' => 'SC',
        'email' => 'john@test.local',
        'telephone' => '12345678',
        'password' => 'Password123!',
        'rol_id' => (string) $this->adminRol->id,
    ]);

    $response->assertRedirect('admin/users');
    $this->assertDatabaseHas('users', ['email' => 'john@test.local', 'rol_id' => $this->adminRol->id]);
});

it('rejects an array role when creating a user without writing the account', function () {
    $count = User::withTrashed()->count();

    $this->actingAs($this->admin)->postJson(route('users.store'), [
        'name' => 'Synthetic',
        'last_name' => 'User',
        'ci' => '9999',
        'complement' => 'SC',
        'email' => 'array-role@test.local',
        'telephone' => '12345678',
        'password' => 'Password123!',
        'rol_id' => ['role'],
    ])->assertUnprocessable()->assertJsonValidationErrors('rol_id');

    $this->assertDatabaseCount('users', $count);
    $this->assertDatabaseMissing('users', ['email' => 'array-role@test.local']);
});

it('hashes the new user password', function () {
    $this->actingAs($this->admin)->post('/admin/users/', [
        'name' => 'Jane',
        'last_name' => 'Smith',
        'ci' => '8888',
        'complement' => 'SC',
        'email' => 'jane@test.local',
        'telephone' => '12345678',
        'password' => 'MySecretPass!',
        'rol_id' => $this->adminRol->id,
    ]);

    $user = User::where('email', 'jane@test.local')->first();
    expect($user)->not->toBeNull();
    expect(Hash::check('MySecretPass!', $user->password))->toBeTrue();
    expect($user->password)->not->toEqual('MySecretPass!');
});

it('persists user updates', function () {
    $user = User::create([
        'name' => 'Old',
        'last_name' => 'Name',
        'ci' => '7777',
        'email' => 'old@test.local',
        'telephone' => '00000000',
        'password' => Hash::make('password'),
        'rol_id' => $this->adminRol->id,
    ]);

    $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
        'name' => 'New',
        'last_name' => 'Name',
        'email' => 'new@test.local',
        'telephone' => '99999999',
        'rol_id' => (string) $this->adminRol->id,
    ])->assertRedirect('admin/users');

    $this->assertDatabaseHas('users', ['email' => 'new@test.local', 'rol_id' => $this->adminRol->id]);
});

it('rejects an array role when updating a user and leaves the account unchanged', function () {
    $user = $this->createAdminUser('unchanged-role@test.local', '0002');
    $user->update(['rol_id' => $this->adminRol->id]);

    $this->actingAs($this->admin)->putJson(route('users.update', $user), [
        'name' => 'Changed',
        'last_name' => 'Name',
        'email' => 'changed-role@test.local',
        'telephone' => '99999999',
        'rol_id' => ['role'],
    ])->assertUnprocessable()->assertJsonValidationErrors('rol_id');

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => $user->name,
        'email' => 'unchanged-role@test.local',
        'rol_id' => $this->adminRol->id,
    ]);
});

it('toggles the enabled state', function () {
    $user = User::create([
        'name' => 'Toggle',
        'last_name' => 'User',
        'ci' => '6666',
        'email' => 'toggle@test.local',
        'telephone' => '00000000',
        'password' => Hash::make('password'),
        'rol_id' => $this->adminRol->id,
        'is_enabled' => true,
    ]);

    $this->actingAs($this->admin)->get(route('user.change', $user))->assertMethodNotAllowed();
    $response = $this->patch(route('user.change', $user));
    $response->assertStatus(200)->assertJsonStructure(['message']);
    $this->assertDatabaseHas('users', ['id' => $user->id, 'is_enabled' => false]);
});

it('soft-deletes a user', function () {
    $user = User::create([
        'name' => 'Delete',
        'last_name' => 'Me',
        'ci' => '5555',
        'email' => 'delete@test.local',
        'telephone' => '00000000',
        'password' => Hash::make('password'),
        'rol_id' => $this->adminRol->id,
    ]);

    $this->actingAs($this->admin)->delete("/admin/users/{$user->id}")->assertRedirect('admin/users');
    $this->assertSoftDeleted('users', ['id' => $user->id]);
});

it('redirects guests from the users page', function () {
    $this->get('/admin/users/')->assertRedirect('/admin/login');
});

it('renders the authenticated user profile', function () {
    $this->actingAs($this->admin)->get(route('user.profile', $this->admin))
        ->assertOk()
        ->assertViewIs('admin.users.update')
        ->assertViewHas('user', fn (User $user) => $user->is($this->admin));
});

it('updates the authenticated user profile and hashes the new password', function () {
    $this->actingAs($this->admin)->putJson(route('user.profile.update', $this->admin), [
        'name' => 'Updated',
        'last_name' => 'Test',
        'email' => 'updated@test.local',
        'telephone' => '00000000',
        'change_password' => true,
        'current_password' => 'password',
        'new_password' => 'UpdatedPassword!',
    ])->assertOk()->assertJsonPath('data.email', 'updated@test.local');

    $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'email' => 'updated@test.local']);
    expect(Hash::check('UpdatedPassword!', $this->admin->fresh()->password))->toBeTrue();
});

it('keeps ordinary roles from granting or modifying the role trusted by WhatsApp', function () {
    $ordinary = $this->createAdminUser('ordinary@test.local', '0002');
    $ordinary->update(['rol_id' => $this->adminRol->id]);
    $this->actingAs($ordinary);

    $this->putJson(route('users.update', $ordinary), ['rol_id' => $this->superAdminRol->id])->assertForbidden();
    $this->postJson(route('users.store'), [
        'ci' => '9999', 'name' => 'Synthetic', 'last_name' => 'User', 'complement' => 'SC',
        'email' => 'restricted-role@test.local', 'password' => 'Password123!',
        'rol_id' => $this->superAdminRol->id,
    ])->assertForbidden();
    $this->putJson(route('users.update', $this->admin), ['rol_id' => $this->adminRol->id])->assertForbidden();
    $this->patch(route('user.change', $this->admin))->assertForbidden();
    $this->delete(route('user.destroy', $this->admin))->assertForbidden();
    $this->get(route('admin.gateway.whatsapp.index'))->assertForbidden();
    expect($ordinary->fresh()->isAdmin())->toBeFalse();
    expect($this->admin->fresh()->isEnabledAdmin())->toBeTrue();
});

it('protects another user profile and requires the current password for a self-service replacement', function () {
    $other = $this->createAdminUser('other@test.local', '0002');
    $passwordChange = ['change_password' => true, 'new_password' => 'UpdatedPassword!'];
    $this->actingAs($this->admin);

    $this->get(route('user.profile', $other))->assertForbidden();
    $this->putJson(route('user.profile.update', $other), $passwordChange)->assertForbidden();
    $this->putJson(route('user.profile.update', $this->admin), $passwordChange + ['current_password' => 'incorrect'])
        ->assertUnprocessable()->assertJsonValidationErrors('current_password');
    expect(Hash::check('password', $other->fresh()->password))->toBeTrue();
    expect(Hash::check('password', $this->admin->fresh()->password))->toBeTrue();
});
