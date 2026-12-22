<?php

namespace App\Providers;

use App\Models\User;
use App\Services\FcmPushService;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Automatically enforce HTTPS URLs on public SSL / reverse-proxy servers while keeping HTTP on localhost
        if (! $this->app->runningInConsole() && (request()->isSecure() || request()->header('X-Forwarded-Proto') === 'https')) {
            URL::forceScheme('https');
        }

        // Automatically dispatch instant Google FCM HTTP v1 push whenever a database notification is saved for a User
        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if ($event->channel !== 'database' || ! ($event->notifiable instanceof User)) {
                return;
            }

            $dbNotif = $event->response instanceof DatabaseNotification ? $event->response : null;
            $data = is_array($dbNotif?->data)
                ? $dbNotif->data
                : (method_exists($event->notification, 'toArray') ? (array) $event->notification->toArray($event->notifiable) : []);

            $title = (string) ($data['title'] ?? $data['client_name'] ?? 'CRM Alert');
            $body = (string) ($data['body'] ?? $data['purpose'] ?? 'Tap to view in CRM.');

            $pushData = [
                'notification_id' => $dbNotif?->id,
                'type' => $data['type'] ?? 'follow_up_reminder',
                'client_id' => $data['client_id'] ?? null,
                'follow_up_id' => $data['follow_up_id'] ?? null,
                'campaign_id' => $data['campaign_id'] ?? null,
                'mobile' => $data['mobile'] ?? null,
            ];

            try {
                app(FcmPushService::class)->sendToUser($event->notifiable, $title, $body, $pushData);
            } catch (\Throwable) {
                // Never interrupt primary request flow if push transport experiences an error
            }
        });
    }
}
