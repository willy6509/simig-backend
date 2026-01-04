<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * POST /register
     * Status: 201 Created
     */
    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil',
            'data'    => [
                'user'  => $user,
                'token' => $token
            ]
        ], 201); // 201 Created
    }

    /**
     * POST /login
     * Status: 200 OK / 401 Unauthorized
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        // Cek User & Password
        if (! $user || ! Hash::check($request->password, $user->password)) {
            // Return 401 Unauthorized (Lebih tepat daripada 422 Validation Error)
            return response()->json([
                'message' => 'Email atau password salah.',
                'data'    => null
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'data'    => [
                'user'  => $user,
                'token' => $token
            ]
        ], 200);
    }

    /**
     * POST /logout
     * Status: 200 OK
     */
    public function logout(Request $request)
    {
        // Menghapus token yang sedang digunakan saat ini saja
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil',
            'data'    => null
        ], 200);
    }

    /**
     * POST /profile (Ganti Foto & Password)
     * Status: 200 OK
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        
        $request->validate([
            'name'     => 'required|string|max:255',
            'avatar'   => 'nullable|image|max:2048', // Max 2MB, format gambar valid
            'password' => 'nullable|min:6|confirmed' // Butuh field password_confirmation di frontend
        ]);

        // 1. Update Nama
        $user->name = $request->name;

        // 2. Update Password (Jika diisi)
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        // 3. Update Avatar (Jika ada upload)
        if ($request->hasFile('avatar')) {
            // Hapus foto lama jika ada & file fisiknya benar-benar ada
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            
            // Simpan foto baru
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->save();

        return response()->json([
            'message' => 'Profil berhasil diperbarui',
            'data'    => $user
        ], 200);
    }
}