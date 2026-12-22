<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Services\FcmPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    /**
     * Register or refresh a user's Firebase Cloud Messaging (FCM) device token.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_token' => ['required', 'string', 'min:20', 'max:512'],
            'device_type' => ['nullable', 'string', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $record = DeviceToken::updateOrCreate(
            ['device_token' => trim($validated['device_token'])],
            [
                'user_id' => $request->user()->id,
                'device_type' => $validated['device_type'] ?? 'android',
                'device_name' => $validated['device_name'] ?? 'CRM Mobile App',
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'FCM device token registered.',
            'device_token_id' => $record->id,
            'fcm_configured' => app(FcmPushService::class)->isConfigured(),
        ]);
    }

    /**
     * Remove a device's FCM token on logout so the phone stops receiving alerts for that user.
     */
    public function destroy(Request $request): JsonResponse
    {
        $token = trim((string) $request->input('device_token', ''));
        if ($token !== '') {
            DeviceToken::where('user_id', $request->user()->id)
                ->where('device_token', $token)
                ->delete();
        }

        return response()->json([
            'status' => true,
            'message' => 'FCM device token unregistered.',
        ]);
    }

    /**
     * Dispatch an instant live FCM HTTP v1 test push notification to all registered devices of the user.
     */
    public function sendTestPush(Request $request, FcmPushService $fcm): JsonResponse
    {
        $user = $request->user();

        if (! empty($request->input('device_token'))) {
            DeviceToken::updateOrCreate(
                ['device_token' => trim((string) $request->input('device_token'))],
                [
                    'user_id' => $user->id,
                    'device_type' => (string) $request->input('device_type', 'android'),
                    'device_name' => 'CRM Mobile App',
                    'last_used_at' => now(),
                ]
            );
        }

        $result = $fcm->sendToUser(
            user: $user,
            title: '🔔 Live FCM Instant Push Active!',
            body: "Hi {$user->name}, your phone is connected to Google Firebase Cloud Messaging for 1-second instant CRM alerts!",
            data: ['type' => 'test_alert']
        );

        return response()->json([
            'status' => $result['sent'] > 0,
            'configured' => $result['configured'],
            'sent' => $result['sent'],
            'failed' => $result['failed'],
            'errors' => $result['errors'],
            'message' => $result['sent'] > 0
                ? "Sent instant FCM push to {$result['sent']} device(s)!"
                : (! $result['configured']
                    ? 'FCM Service Account JSON is not uploaded in Web Portal Settings yet.'
                    : 'No registered FCM device tokens found or push failed.'),
        ]);
    }
}
