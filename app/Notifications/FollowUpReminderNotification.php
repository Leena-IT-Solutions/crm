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
        $clientName = $this->followUp->client?->name ?: "Client #{$this->followUp->client_id}";
        $dueText = $this->followUp->due_at
            ? $this->followUp->due_at->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M, h:i A')
            : 'Now';
        $ch = strtoupper((string) $this->followUp->channel);

        return [
            'type' => 'follow_up_reminder',
            'title' => "⏰ Follow-up Due: {$clientName}",
            'body' => "{$ch} • {$this->followUp->purpose} (Due {$dueText})",
            'follow_up_id' => $this->followUp->id,
            'client_id' => $this->followUp->client_id,
            'client_name' => $clientName,
            'mobile' => $this->followUp->client?->mobile,
            'channel' => $this->followUp->channel,
            'purpose' => $this->followUp->purpose,
            'due_at' => $this->followUp->due_at?->toIso8601String(),
        ];
    }
}
