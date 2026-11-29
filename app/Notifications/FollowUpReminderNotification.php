<?php

namespace App\Notifications;

use App\Models\FollowUp;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowUpReminderNotification extends Notification
{
    use Queueable;

    public function __construct(public FollowUp $followUp) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'follow_up_id' => $this->followUp->id,
            'client_id' => $this->followUp->client_id,
            'client_name' => $this->followUp->client?->name,
            'mobile' => $this->followUp->client?->mobile,
            'channel' => $this->followUp->channel,
            'purpose' => $this->followUp->purpose,
            'due_at' => $this->followUp->due_at?->toIso8601String(),
        ];
    }
}
