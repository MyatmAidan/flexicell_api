<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Auth\AuthRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthService implements AuthServiceInterface
{
    public function __construct(
        private AuthRepositoryInterface $authRepository,
    ) {}

    public function login(array $data): array
    {
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if (! $email || ! $password) {
            return [
                'success' => false,
                'errors' => array_filter([
                    'email' => ! $email ? ['The email field is required.'] : null,
                    'password' => ! $password ? ['The password field is required.'] : null,
                ]),
            ];
        }

        $user = $this->authRepository->findUserByIdentifier($email);
        if (! $user) {
            return [
                'success' => false,
                'errors' => [
                    'email' => ['Your email address is not registered.'],
                ],
            ];
        }

        if (! Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'errors' => [
                    'password' => ['Your password is incorrect.'],
                ],
            ];
        }

        if ((int) $user->status !== User::STATUS_ACTIVE) {
            return [
                'success' => false,
                'errors' => [
                    'email' => ['Your account is inactive. Please contact an administrator.'],
                ],
            ];
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'success' => true,
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ];
    }

    public function logout(User $user): array
    {
        $user->currentAccessToken()->delete();

        return ['success' => true];
    }

    public function register(array $data): array
    {
        $roleId = Role::query()->where('code', 'user')->value('id');

        $user = DB::transaction(function () use ($data, $roleId) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'password' => $data['password'],
                'role_id' => $roleId,
                'status' => User::STATUS_ACTIVE,
            ]);

            Customer::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'points' => 0,
            ]);

            return $user;
        });

        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'success' => true,
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ];
    }

    public function forgotPassword(array $data): array
    {
        $status = Password::sendResetLink([
            'email' => $data['email'],
        ]);

        if ($status === Password::RESET_LINK_SENT) {
            return [
                'success' => true,
                'message' => __($status),
            ];
        }

        return [
            'success' => false,
            'errors' => [
                'email' => [__($status)],
            ],
        ];
    }

    public function resetPassword(array $data): array
    {
        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
                'token' => $data['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return [
                'success' => true,
                'message' => __($status),
            ];
        }

        return [
            'success' => false,
            'errors' => [
                'email' => [__($status)],
            ],
        ];
    }
}
