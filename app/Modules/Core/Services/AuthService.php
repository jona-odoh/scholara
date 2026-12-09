<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\School;
use App\Modules\Core\Models\User;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AuthService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Authenticate a user and initialize their school tenant context.
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password, bool $remember = false): User
    {
        /** @var User|null $user */
        $user = User::query()
            ->withoutSchoolScope()
            ->with('school')
            ->where('email', $email)
            ->first();

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Your account has been deactivated.'],
            ]);
        }

        if (! $user->is_super_admin && $user->school !== null && ! $user->school->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Your school account is currently inactive.'],
            ]);
        }

        Auth::login($user, $remember);

        if (request()->hasSession()) {
            request()->session()->regenerate();
            $sessionKey = (string) config('scholara.tenancy.session_key', 'scholara.current_school_id');
            request()->session()->put($sessionKey, $user->school_id);
        }

        $this->tenantContext->setSchoolId($user->school_id);

        return $user;
    }

    /**
     * Register a new user scoped to a specific school and assign a tenant role.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(School $school, array $data, string $role = 'staff', bool $login = false): User
    {
        $user = DB::transaction(function () use ($school, $data, $role): User {
            return $this->tenantContext->runFor($school->getKey(), function () use ($school, $data, $role): User {
                Role::query()->firstOrCreate([
                    'name' => $role,
                    'guard_name' => 'web',
                    'school_id' => $school->getKey(),
                ]);

                $user = User::query()->forSchool($school)->create([
                    'school_id' => $school->getKey(),
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'password' => Hash::make((string) $data['password']),
                    'is_active' => true,
                    'is_super_admin' => false,
                ]);

                $user->assignRole($role);

                return $user;
            });
        });

        if ($login) {
            Auth::login($user);
            $this->tenantContext->setSchoolId($school->getKey());

            if (request()->hasSession()) {
                request()->session()->regenerate();
                $sessionKey = (string) config('scholara.tenancy.session_key', 'scholara.current_school_id');
                request()->session()->put($sessionKey, $school->getKey());
            }
        }

        return $user;
    }

    public function logout(): void
    {
        Auth::logout();
        $this->tenantContext->clear();

        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }
}
