<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticationService
{
    public function register(string $name, string $email, string $password): void
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = UserRole::USER;
        $user->save();

        Auth::login($user);
    }

    public function login(string $email, string $password, bool $remember, ?string $ip): void
    {
        $key = 'login:'.hash('sha256', Str::lower($email).'|'.$ip);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
    }
}
