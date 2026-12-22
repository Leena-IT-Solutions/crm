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
        $ch = strtoupper($this->campaign->channel);
        $body = "Tap Outreach → Campaigns to send {$this->recipientCount} {$ch} message(s) from your phone.";

        return [
            'type' => 'phone_campaign_ready',
            'title' => "📱 Campaign Ready: {$this->campaign->name}",
            'body' => $body,
            'campaign_id' => $this->campaign->id,
            'client_name' => "Campaign Ready: {$this->campaign->name}",
            'channel' => $this->campaign->channel,
            'purpose' => $body,
            'due_at' => now()->toIso8601String(),
        ];
    }
}
