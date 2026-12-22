<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MobileAppController extends Controller
{
    public const APK_DIRECTORY = 'downloads';
    public const APK_FILENAME = 'CRM-App.apk';

    /**
     * Resolve current Android APK metadata and release settings.
     *
     * @return array{
     *     available: bool,
     *     apk_path: string,
     *     version_name: string,
     *     version_code: int,
     *     release_notes: string,
     *     size_bytes: int,
     *     size_formatted: string,
     *     updated_at: ?string,
     *     download_count: int,
     *     download_url: string,
     *     portal_url: string,
     *     download_filename: string
     * }
     */
    public static function releaseInfo(): array
    {
        $apkPath = public_path(self::APK_DIRECTORY . '/' . self::APK_FILENAME);
        $available = is_file($apkPath) && is_readable($apkPath);
        $sizeBytes = $available ? (int) filesize($apkPath) : 0;

        $versionName = '1.4.0';
        $versionCode = 6;
        $releaseNotes = 'Instant 1-second Firebase Cloud Messaging (FCM) push notifications (delivers even when app is closed or phone is locked) for New Leads, WhatsApp Replies, Lead Assignments, Follow-ups & Campaigns.';
        $downloadCount = 0;
        $forceUpdate = false;

        try {
            if (Schema::hasTable('settings')) {
                $versionName = (string) (Setting::get('app_version_name', '1.4.0') ?: '1.4.0');
                $versionCode = max(1, (int) Setting::get('app_version_code', 6));
                $releaseNotes = (string) (Setting::get('app_release_notes', $releaseNotes) ?: $releaseNotes);
                $downloadCount = max(0, (int) Setting::get('app_download_count', 0));
                $forceUpdate = filter_var(Setting::get('app_force_update', '0'), FILTER_VALIDATE_BOOLEAN);
            }
        } catch (\Throwable) {
            // Gracefully fall back to defaults if database is not yet initialized.
        }

        $safeVersion = preg_replace('/[^A-Za-z0-9._-]/', '', $versionName) ?: '1.4.0';

        return [
            'available' => $available,
            'apk_path' => $apkPath,
            'version_name' => $versionName,
            'version_code' => $versionCode,
            'force_update' => $forceUpdate,
            'release_notes' => $releaseNotes,
            'size_bytes' => $sizeBytes,
            'size_formatted' => $available ? self::formatBytes($sizeBytes) : 'Pending upload',
            'updated_at' => $available
                ? Carbon::createFromTimestamp((int) filemtime($apkPath))
                    ->timezone(config('app.timezone', 'Asia/Kolkata'))
                    ->format('d M Y, h:i A')
                : null,
            'download_count' => $downloadCount,
            'download_url' => route('app.download'),
            'portal_url' => route('app.portal'),
            'download_filename' => "CRM-v{$safeVersion}.apk",
        ];
    }

    /**
     * Public web portal landing page for downloading the Android mobile app.
     */
    public function portal(): View
    {
        return view('mobile-app', [
            'release' => self::releaseInfo(),
        ]);
    }

    /**
     * Stream/download the latest Android APK file.
     */
    public function download(): BinaryFileResponse|Response
    {
        $info = self::releaseInfo();

        if (! $info['available']) {
            return response()->view('mobile-app', [
                'release' => $info,
                'missingApkAlert' => 'The Android APK file is currently being prepared. Please check back shortly or upload a release build in Admin Settings.',
            ], 404);
        }

        try {
            if (Schema::hasTable('settings')) {
                $count = max(0, (int) Setting::get('app_download_count', 0)) + 1;
                Setting::set('app_download_count', (string) $count, 'mobile_app');
            }
        } catch (\Throwable) {
            // Ignore counter update issues so downloads never fail.
        }

        return response()->download(
            $info['apk_path'],
            $info['download_filename'],
            [
                'Content-Type' => 'application/vnd.android.package-archive',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]
        );
    }

    /**
     * JSON metadata endpoint for mobile clients & update checks.
     */
    public function apiVersion(): JsonResponse
    {
        $info = self::releaseInfo();

        return response()->json([
            'status' => true,
            'available' => $info['available'],
            'version_name' => $info['version_name'],
            'version_code' => $info['version_code'],
            'force_update' => $info['force_update'],
            'release_notes' => $info['release_notes'],
            'size_bytes' => $info['size_bytes'],
            'size_formatted' => $info['size_formatted'],
            'updated_at' => $info['updated_at'],
            'download_url' => $info['download_url'],
            'portal_url' => $info['portal_url'],
        ]);
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $power), 1) . ' ' . $units[$power];
    }
}
