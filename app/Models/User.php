<?php

namespace App\Models;

use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor;
use App\Modules\Accounts\Domain\Enums\UserRole;
use App\Modules\Accounts\Application\Users\DTOs\CreateUserDTO;
use App\Modules\Accounts\Application\Users\DTOs\UpdateUserDTO;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements GatewayFinancialActor
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'last_name',
        'telephone',
        'last_name',
        'rol_id',
        'ci',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function gatewayActorId(): string
    {
        return (string) $this->getRawOriginal('id');
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'rol_id', 'id');
    }
    //usuarios q no son super admin
    public static function users()
    {
        return User::whereHas('rol', function ($query) {
            $query->where('id', '!=', UserRole::Admin->value);
        })->withTrashed()->paginate(10);
    }
    //usuarios con su rol q no son super admin
    public static function usersWithRol()
    {
        return User::whereHas('rol', function ($query) {
            $query->where('id', '!=', UserRole::Admin->value);
        })->withTrashed()->with('rol')->paginate(10);
    }

    public function isAdmin(): bool
    {
        $roleId = $this->rol_id;
        $adminId = UserRole::Admin->value;

        return $roleId === $adminId || $roleId === (string) $adminId;
    }

    public function isEnabledAdmin(): bool
    {
        return ! $this->trashed() && (int) $this->is_enabled === 1 && $this->isAdmin();
    }

    //usuarios q son super admin
    public static function usersSuperAdmin()
    {
        return User::whereHas('rol', function ($query) {
            $query->where('id', '=', UserRole::Admin->value);
        })->get();
    }

    //create user administrador
    public static function createUser(CreateUserDTO $request)
    {
        return User::create([
            'ci' => $request->ci,
            'name' => $request->name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'telephone' => $request->telephone,
            'password' => Hash::make($request->password),
            'rol_id' => $request->rol_id,
        ]);
    }

    //update user administrador
    public static function updateUser(UpdateUserDTO $dto, User $user): bool
    {
        return $user->update([
            'name' => $dto->name,
            'last_name' => $dto->last_name,
            'email' => $dto->email,
            'telephone' => $dto->telephone,
            'rol_id' => $dto->rol_id,
        ]);
    }

    public static function updateMyProfile($request,$user){
        $password = $user->password;
        if($request->has('change_password')){
            $password = Hash::make($request->new_password);
        }
        return $user->update([
            'name' => $request->name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'telephone' => $request->telephone,
            'password' => $password,
        ]);
    }
}
