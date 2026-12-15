<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function attempt(string $role, string $pin): User
    {
        $user = User::query()
            ->where('role', $role)
            ->where('is_active', true)
            ->first();

        if (! $user || ! Hash::check($pin, $user->pin)) {
            throw ValidationException::withMessages([
                'pin' => 'PIN tidak sesuai. Periksa kembali dan coba lagi.',
            ]);
        }

        return $user;
    }
}
