<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Authenticate user via email or mobile and return Sanctum token.
     */
    public function login(Request $request): JsonResponse
    {
        $identifier = $request->input('login')
            ?? $request->input('email')
            ?? $request->input('mobile');

        $request->merge(['identifier' => $identifier]);

        $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile';

        $user = User::where($field, $identifier)->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password)) {
            throw ValidationException::withMessages([
                'login' => [__('Invalid email/mobile or password.')],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'status' => false,
                'message' => 'Your account is deactivated. Please contact the administrator.',
            ], 403);
        }

        $tokenName = $request->input('device_name', 'flutter-crm-app');
        $token = $user->createToken($tokenName)->plainTextToken;

        $fcmToken = trim((string) $request->input('fcm_token', ''));
        if ($fcmToken !== '' && Schema::hasTable('device_tokens')) {
            DeviceToken::updateOrCreate(
                ['device_token' => $fcmToken],
                [
                    'user_id' => $user->id,
                    'device_type' => (string) $request->input('device_type', 'android'),
                    'device_name' => $tokenName,
                    'last_used_at' => now(),
                ]
            );
        }

        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user,
            'permissions' => [
                'role' => $user->role,
                'can_view_all_clients' => $user->canViewAllClients(),
                'is_admin' => $user->isAdmin(),
            ],
        ]);
    }

    /**
     * Revoke current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $fcmToken = trim((string) $request->input('fcm_token', ''));
        if ($fcmToken !== '' && $request->user() && Schema::hasTable('device_tokens')) {
            DeviceToken::where('user_id', $request->user()->id)
                ->where('device_token', $fcmToken)
                ->delete();
        }

        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Return currently authenticated user.
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'status' => true,
            'user' => $user,
            'permissions' => [
                'role' => $user->role,
                'can_view_all_clients' => $user->canViewAllClients(),
                'is_admin' => $user->isAdmin(),
            ],
            'unread_notifications_count' => $user->unreadNotifications()->count(),
        ]);
    }
}
