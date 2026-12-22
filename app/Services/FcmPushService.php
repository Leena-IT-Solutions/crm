<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class FcmPushService
{
    /**
     * Resolve Firebase Service Account credentials from Settings DB or local storage file.
     *
     * @return array{project_id: string, client_email: string, private_key: string}|null
     */
    public function getCredentials(): ?array
    {
        try {
            if (Schema::hasTable('settings')) {
                $rawJson = (string) (Setting::get('fcm_service_account_json', '') ?: '');
                if (trim($rawJson) !== '') {
                    $parsed = json_decode($rawJson, true);
                    if ($this->isValidServiceAccount($parsed)) {
                        return $parsed;
                    }
                }
            }
        } catch (\Throwable) {
        }

        // In PHPUnit testing, do not read local machine disk credentials unless explicitly seeded in Settings
        if (app()->environment('testing')) {
            return null;
        }

        $candidates = array_filter([
            env('FIREBASE_CREDENTIALS'),
            storage_path('app/firebase-service-account.json'),
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && is_file($path) && is_readable($path)) {
                $parsed = json_decode((string) file_get_contents($path), true);
                if ($this->isValidServiceAccount($parsed)) {
                    return $parsed;
                }
            }
        }

        return null;
    }

    public function isConfigured(): bool
    {
        return $this->getCredentials() !== null;
    }

    /**
     * Diagnose FCM Service Account & live OAuth2 access token health for Admin Settings UI.
     */
    public function diagnose(): array
    {
        $creds = $this->getCredentials();
        if (! $creds) {
            return [
                'ok' => false,
                'project_id' => null,
                'client_email' => null,
                'message' => 'Firebase Service Account JSON is not configured yet. Upload your leena-it-solutions-50777 service account JSON below.',
            ];
        }

        try {
            $token = $this->fetchAccessToken($creds, forceRefresh: true);

            return [
                'ok' => $token !== null && $token !== '',
                'project_id' => $creds['project_id'],
                'client_email' => $creds['client_email'],
                'message' => "Connected to Firebase project '{$creds['project_id']}' ({$creds['client_email']}) — Google FCM HTTP v1 OAuth2 token verified!",
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'project_id' => $creds['project_id'] ?? null,
                'client_email' => $creds['client_email'] ?? null,
                'message' => 'OAuth2 token exchange failed: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Send an instant high-priority FCM HTTP v1 push notification to all registered devices of a User.
     *
     * @param  array<string, mixed>  $data
     * @return array{sent: int, failed: int, configured: bool, errors: array<int, string>}
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): array
    {
        if (! Schema::hasTable('device_tokens')) {
            return ['sent' => 0, 'failed' => 0, 'configured' => false, 'errors' => []];
        }

        $tokens = DeviceToken::where('user_id', $user->id)
            ->pluck('device_token')
            ->unique()
            ->values()
            ->all();

        return $this->sendToTokens($tokens, $title, $body, $data);
    }

    /**
     * Send FCM HTTP v1 push payload to a list of device tokens.
     *
     * @param  array<int, string>  $tokens
     * @param  array<string, mixed>  $data
     * @return array{sent: int, failed: int, configured: bool, errors: array<int, string>}
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): array
    {
        $tokens = array_values(array_filter(array_unique(array_map('trim', $tokens))));
        if (empty($tokens)) {
            return ['sent' => 0, 'failed' => 0, 'configured' => $this->isConfigured(), 'errors' => []];
        }

        $creds = $this->getCredentials();
        if (! $creds) {
            return ['sent' => 0, 'failed' => 0, 'configured' => false, 'errors' => ['FCM Service Account not configured.']];
        }

        try {
            $accessToken = $this->fetchAccessToken($creds);
            if (! $accessToken) {
                return ['sent' => 0, 'failed' => count($tokens), 'configured' => true, 'errors' => ['Unable to obtain Google OAuth2 token.']];
            }
        } catch (\Throwable $e) {
            Log::warning('CRM FCM OAuth2 Error: ' . $e->getMessage());

            return ['sent' => 0, 'failed' => count($tokens), 'configured' => true, 'errors' => [$e->getMessage()]];
        }

        $projectId = $creds['project_id'];
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $type = (string) ($data['type'] ?? 'follow_up_reminder');
        $channelId = match ($type) {
            'new_lead', 'lead_assigned', 'whatsapp_reply' => 'crm_leads_high',
            'phone_campaign_ready' => 'crm_campaigns_high',
            default => 'crm_followups_high',
        };

        // FCM data values must all be strings
        $stringData = [
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'android_channel_id' => $channelId,
        ];
        foreach ($data as $k => $v) {
            if ($v === null) {
                continue;
            }
            $stringData[(string) $k] = is_scalar($v) ? (string) $v : (string) json_encode($v);
        }

        $sent = 0;
        $failed = 0;
        $errors = [];

        foreach ($tokens as $deviceToken) {
            $payload = [
                'message' => [
                    'token' => $deviceToken,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => $stringData,
                    'android' => [
                        'priority' => 'high',
                        'ttl' => '86400s',
                        'notification' => [
                            'channel_id' => $channelId,
                            'icon' => 'ic_stat_crm',
                            'color' => '#4F46E5',
                            'sound' => 'default',
                            'default_vibrate_timings' => true,
                            'notification_priority' => 'PRIORITY_MAX',
                            'visibility' => 'PUBLIC',
                        ],
                    ],
                    'apns' => [
                        'headers' => [
                            'apns-priority' => '10',
                        ],
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                                'badge' => 1,
                            ],
                        ],
                    ],
                ],
            ];

            try {
                $response = Http::withToken($accessToken)
                    ->timeout(10)
                    ->post($endpoint, $payload);

                if ($response->successful()) {
                    $sent++;
                    DeviceToken::where('device_token', $deviceToken)->update(['last_used_at' => now()]);
                } else {
                    $failed++;
                    $status = $response->status();
                    $errorCode = (string) ($response->json('error.details.0.errorCode') ?? $response->json('error.status') ?? '');
                    $errorMsg = (string) ($response->json('error.message') ?? $response->body());
                    $errors[] = $errorMsg;

                    // Automatically prune unregistered / uninstalled app tokens
                    if ($status === 404 || in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
                        if ($status === 404 || str_contains(strtoupper($errorMsg), 'UNREGISTERED') || str_contains(strtolower($errorMsg), 'not a valid fcm registration token')) {
                            DeviceToken::where('device_token', $deviceToken)->delete();
                        }
                    }
                }
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = $e->getMessage();
                Log::warning('CRM FCM send error: ' . $e->getMessage());
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'configured' => true,
            'errors' => $errors,
        ];
    }

    /**
     * Mint a Google OAuth2 Bearer access token from the Service Account RS256 private key.
     *
     * @param  array{project_id: string, client_email: string, private_key: string}  $creds
     */
    protected function fetchAccessToken(array $creds, bool $forceRefresh = false): ?string
    {
        $cacheKey = 'crm_fcm_oauth_token_' . md5($creds['client_email'] . '|' . $creds['project_id']);

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 2900, function () use ($creds) {
            $now = time();
            $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode((string) json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claims}";
            $signature = '';
            $ok = openssl_sign($signingInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);
            if (! $ok) {
                throw new \RuntimeException('Failed to sign Google Service Account JWT using OpenSSL.');
            }

            $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

            $res = Http::asForm()
                ->timeout(12)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (! $res->successful() || empty($res->json('access_token'))) {
                throw new \RuntimeException('Google OAuth2 error: ' . ($res->json('error_description') ?? $res->body()));
            }

            return (string) $res->json('access_token');
        });
    }

    protected function isValidServiceAccount(mixed $parsed): bool
    {
        return is_array($parsed)
            && ! empty($parsed['project_id'])
            && ! empty($parsed['client_email'])
            && ! empty($parsed['private_key'])
            && str_contains((string) $parsed['private_key'], 'PRIVATE KEY');
    }

    protected function base64UrlEncode(string $input): string
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }
}
