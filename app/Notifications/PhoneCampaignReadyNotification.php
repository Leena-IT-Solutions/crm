<?php

namespace App\Notifications;

use App\Models\Campaign;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PhoneCampaignReadyNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Campaign $campaign,
        public int $recipientCount
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'phone_campaign_ready',
            'campaign_id' => $this->campaign->id,
            'client_name' => "Campaign Ready: {$this->campaign->name}",
            'channel' => $this->campaign->channel,
            'purpose' => "Tap Outreach → Campaigns to send {$this->recipientCount} {$this->campaign->channel} message(s) from your phone.",
            'due_at' => now()->toIso8601String(),
        ];
    }
}
