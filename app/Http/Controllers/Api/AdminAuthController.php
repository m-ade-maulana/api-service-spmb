<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    /**
     * Login administrator.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        // Login dapat menggunakan username atau email.
        $admin = Admin::where('username', $validated['login'])
            ->orWhere('email', $validated['login'])
            ->first();

        // Pastikan akun ditemukan dan password benar.
        if (!$admin || !Hash::check($validated['password'], $admin->password)) {
            throw ValidationException::withMessages([
                'login' => ['Username/email atau password salah.'],
            ]);
        }

        // Pastikan akun administrator masih aktif.
        if (!$admin->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Akun administrator tidak aktif.',
            ], 403);
        }

        // Login menggunakan guard admin.
        Auth::guard('admin')->login(
            $admin,
            $request->boolean('remember')
        );

        // Regenerasi session untuk mencegah session fixation.
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'message' => 'Login administrator berhasil.',
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'level' => $admin->level,
            ],
        ], 200);
    }

    /**
     * Mengambil profil administrator yang sedang login.
     */
    public function me(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
                'level' => $admin->level,
            ],
        ], 200);
    }

    /**
     * Logout administrator.
     */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        // Regenerasi session dan token CSRF.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Logout administrator berhasil.',
        ], 200);
    }
}
