<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Exception;

class ClientDataServices
{
    public function login(array $credentials): Array {
        $user = User::where('email', $credentials['username'])->first();

        // Cek user dan password
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new Exception('Email atau password salah.');
        }

        // Simpan token
        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token
        ];
    }

    public function getUserData(int $userId): ?User {
        return User::findOrFail($userId);
    }

    public function getUserByEmail(string $email): ?User {
        return User::where('email', $email)->first();
    }
}
