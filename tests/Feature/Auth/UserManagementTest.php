<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SeedsRoles;
use Tests\TestCase;

/**
 * R02 — User CRUD, state changes, profile and password updates.
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase, SeedsRoles;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->admin = $this->createAdminUser();
    }

    public function test_users_index_loads(): void
    {
        $this->actingAs($this->admin)->get('/admin/users/')->assertStatus(200);
    }

    public function test_create_user_stores_and_redirects(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users/', [
            'name'      => 'John',
            'last_name' => 'Doe',
            'ci'        => '9999',
            'email'     => 'john@test.local',
            'telephone' => '12345678',
            'password'  => 'Password123!',
            'rol_id'    => $this->adminRol->id,
        ]);

        $response->assertRedirect('admin/users');
        $this->assertDatabaseHas('users', ['email' => 'john@test.local', 'rol_id' => $this->adminRol->id]);
    }

    public function test_password_is_hashed_on_create(): void
    {
        $this->actingAs($this->admin)->post('/admin/users/', [
            'name'      => 'Jane',
            'last_name' => 'Smith',
            'ci'        => '8888',
            'email'     => 'jane@test.local',
            'telephone' => '12345678',
            'password'  => 'MySecretPass!',
            'rol_id'    => $this->adminRol->id,
        ]);

        $user = User::where('email', 'jane@test.local')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('MySecretPass!', $user->password));
        $this->assertNotEquals('MySecretPass!', $user->password);
    }

    public function test_update_user_persists_changes(): void
    {
        $user = User::create([
            'name'      => 'Old',
            'last_name' => 'Name',
            'ci'        => '7777',
            'email'     => 'old@test.local',
            'telephone' => '00000000',
            'password'  => Hash::make('password'),
            'rol_id'    => $this->adminRol->id,
        ]);

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name'      => 'New',
            'last_name' => 'Name',
            'email'     => 'new@test.local',
            'telephone' => '99999999',
            'rol_id'    => $this->adminRol->id,
        ])->assertRedirect('admin/users');

        $this->assertDatabaseHas('users', ['email' => 'new@test.local']);
    }

    public function test_change_state_toggles_is_enabled(): void
    {
        $user = User::create([
            'name'       => 'Toggle',
            'last_name'  => 'User',
            'ci'         => '6666',
            'email'      => 'toggle@test.local',
            'telephone'  => '00000000',
            'password'   => Hash::make('password'),
            'rol_id'     => $this->adminRol->id,
            'is_enabled' => true,
        ]);

        $response = $this->actingAs($this->admin)->get("/admin/users/{$user->id}/changeState");
        $response->assertStatus(200)->assertJsonStructure(['message']);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_enabled' => false]);
    }

    public function test_delete_user_soft_deletes(): void
    {
        $user = User::create([
            'name'      => 'Delete',
            'last_name' => 'Me',
            'ci'        => '5555',
            'email'     => 'delete@test.local',
            'telephone' => '00000000',
            'password'  => Hash::make('password'),
            'rol_id'    => $this->adminRol->id,
        ]);

        $this->actingAs($this->admin)->delete("/admin/users/{$user->id}")->assertRedirect('admin/users');
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_guest_cannot_access_users(): void
    {
        $this->get('/admin/users/')->assertRedirect('/admin/login');
    }
}
