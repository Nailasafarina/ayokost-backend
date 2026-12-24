<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
            'firebase_uid' => ['nullable', 'string', 'max:255'],
            'fcm_token' => ['nullable', 'string'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'pemilik',
            'phone' => $validated['phone'] ?? null,
            'firebase_uid' => $validated['firebase_uid'] ?? null,
            'fcm_token' => $validated['fcm_token'] ?? null,
        ]);

        $token = $user->createToken('flutter-app')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Registrasi berhasil',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'fcm_token' => ['nullable', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Email atau password salah',
            ], 401);
        }

        if (! empty($validated['fcm_token'])) {
            $user->update(['fcm_token' => $validated['fcm_token']]);
        }

        $token = $user->createToken('flutter-app')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login berhasil',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ]);
    }

    public function firebaseSync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'firebase_uid' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'name' => ['required', 'string', 'max:255'],
            'fcm_token' => ['nullable', 'string'],
        ]);

        $user = User::where('firebase_uid', $validated['firebase_uid'])->first()
            ?? User::where('email', $validated['email'])->first();

        if (! $user) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make(Str::random(24)),
                'role' => 'pemilik',
                'firebase_uid' => $validated['firebase_uid'],
                'fcm_token' => $validated['fcm_token'] ?? null,
            ]);
        } else {
            $user->fill([
                'name' => $validated['name'],
                'firebase_uid' => $validated['firebase_uid'],
                'fcm_token' => $validated['fcm_token'] ?? $user->fcm_token,
            ]);

            if ($user->isDirty()) {
                $user->save();
            }
        }

        $user->tokens()->where('name', 'flutter-firebase')->delete();
        $token = $user->createToken('flutter-firebase')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Sinkronisasi akun Firebase berhasil',
            'data' => [
                'user' => $user,
                'token' => $token,
            ],
        ]);
    }

    public function updateFcmToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string'],
        ]);

        $request->user()->update([
            'fcm_token' => $validated['fcm_token'],
        ]);

        return response()->json([
            'status' => true,
            'message' => 'FCM token berhasil diperbarui',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => $request->user(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout berhasil',
        ]);
    }
}
