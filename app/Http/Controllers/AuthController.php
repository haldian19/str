<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request, AuthService $authService, AuditService $audit)
    {
        $validated = $request->validated();
        $ip = (string) $request->ip();
        $role = (string) $validated['role'];
        $pin = (string) $validated['pin'];

        $throttleKey = 'login:'.sha1($ip.'|'.$role.'|'.$pin);
        $roleIpKey = 'login-role-ip:'.sha1($ip.'|'.$role);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            Log::warning('auth.login.throttled', ['role' => $role, 'ip' => $ip, 'retry_after' => $seconds]);
            $audit->record('auth.login.throttled', ['role' => $role, 'retry_after' => $seconds, 'scope' => 'credential'], null, null, null, 'warning');

            throw ValidationException::withMessages([
                'pin' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (RateLimiter::tooManyAttempts($roleIpKey, 20)) {
            $seconds = RateLimiter::availableIn($roleIpKey);
            Log::warning('auth.login.throttled', ['role' => $role, 'ip' => $ip, 'retry_after' => $seconds]);
            $audit->record('auth.login.throttled', ['role' => $role, 'retry_after' => $seconds, 'scope' => 'role-ip'], null, null, null, 'warning');

            throw ValidationException::withMessages([
                'pin' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Kunci sementara per akun (role) setelah banyak kegagalan untuk memperlambat brute force.
        $existingUser = User::query()->where('role', $role)->first();
        $userLockKey = $existingUser ? 'login-user-lock:'.$existingUser->id : null;
        if ($userLockKey && RateLimiter::tooManyAttempts($userLockKey, 10)) {
            $seconds = RateLimiter::availableIn($userLockKey);
            Log::warning('auth.login.locked', ['role' => $role, 'user_id' => $existingUser?->id, 'ip' => $ip, 'retry_after' => $seconds]);
            $audit->record('auth.login.locked', ['role' => $role, 'retry_after' => $seconds], $existingUser, 'user', $existingUser?->id, 'warning');

            throw ValidationException::withMessages([
                'pin' => "Akun sementara dikunci karena terlalu banyak percobaan gagal. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        try {
            $user = $authService->attempt($role, $pin);
        } catch (ValidationException $exception) {
            RateLimiter::hit($throttleKey, 300);
            RateLimiter::hit($roleIpKey, 300);
            if ($userLockKey) {
                RateLimiter::hit($userLockKey, 900);
            }
            Log::notice('auth.login.failed', ['role' => $role, 'ip' => $ip]);
            $audit->record('auth.login.failed', ['role' => $role], $existingUser, 'user', $existingUser?->id, 'notice');
            throw $exception;
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($roleIpKey);
        if ($userLockKey) {
            RateLimiter::clear($userLockKey);
        }

        Auth::login($user);
        $request->session()->regenerate();
        Log::info('auth.login.succeeded', ['user_id' => $user->id, 'role' => $user->role, 'ip' => $ip]);
        $audit->record('auth.login.succeeded', ['role' => $user->role], $user, 'user', $user->id);

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => [
                'name' => $user->name,
                'role' => $user->role,
            ],
            'redirect' => route('staff'),
        ]);
    }

    public function logout(Request $request, AuditService $audit)
    {
        $user = $request->user();
        $audit->record('auth.logout', ['role' => $user?->role], $user, 'user', $user?->id);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Anda sudah keluar.',
            'redirect' => route('login'),
        ]);
    }
}
