<?php

namespace App\Notifications;

use App\Models\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CrmAlertNotification extends Notification
{
    use Queueable;

    /**
     * Standardized mobile & web notification payload for all CRM real-time alerts:
     * - new_lead (Facebook Lead Ads / Website TurfBooking intake)
     * - lead_assigned (Client assigned or reassigned to executive)
     * - whatsapp_reply (Inbound client WhatsApp message received)
     * - follow_up_assigned (Manager scheduled follow-up for executive)
     */
    public function __construct(
        public string $alertType,
        public string $title,
        public string $body,
        public ?int $clientId = null,
        public ?string $clientName = null,
        public ?string $mobile = null,
        public string $channel = 'call',
        public ?int $followUpId = null,
        public ?int $campaignId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->alertType,
            'title' => $this->title,
            'body' => $this->body,
            'client_id' => $this->clientId,
            'client_name' => $this->clientName ?: $this->title,
            'mobile' => $this->mobile,
            'channel' => $this->channel,
            'purpose' => $this->body,
            'follow_up_id' => $this->followUpId,
            'campaign_id' => $this->campaignId,
            'due_at' => now()->toIso8601String(),
        ];
    }

    public static function newLead(Client $client, string $sourceName): self
    {
        $venue = $client->company ? " ({$client->company})" : '';
        $city = $client->city ? " • {$client->city}" : '';

        return new self(
            alertType: 'new_lead',
            title: "🔥 New {$sourceName} Lead: {$client->name}",
            body: "Mobile: {$client->mobile}{$venue}{$city}. Tap to call or message now.",
            clientId: $client->id,
            clientName: $client->name,
            mobile: $client->mobile,
            channel: 'call',
        );
    }

    public static function leadAssigned(Client $client, string $assignedByName): self
    {
        $venue = $client->company ? " ({$client->company})" : '';

        return new self(
            alertType: 'lead_assigned',
            title: "👤 Lead Assigned: {$client->name}",
            body: "{$assignedByName} assigned {$client->name}{$venue} ({$client->mobile}) to you.",
            clientId: $client->id,
            clientName: $client->name,
            mobile: $client->mobile,
            channel: 'call',
        );
    }

    public static function whatsappReply(Client $client, string $replyText): self
    {
        $snippet = mb_strimwidth(trim($replyText), 0, 140, '…');

        return new self(
            alertType: 'whatsapp_reply',
            title: "💬 WhatsApp Reply from {$client->name}",
            body: $snippet,
            clientId: $client->id,
            clientName: $client->name,
            mobile: $client->mobile,
            channel: 'whatsapp',
        );
    }

    public static function followUpAssigned(Client $client, int $followUpId, string $channel, string $purpose, string $dueFormatted, string $assignedByName): self
    {
        return new self(
            alertType: 'follow_up_assigned',
            title: "📅 New Follow-up: {$client->name}",
            body: strtoupper($channel) . " at {$dueFormatted} — {$purpose} (by {$assignedByName})",
            clientId: $client->id,
            clientName: $client->name,
            mobile: $client->mobile,
            channel: $channel,
            followUpId: $followUpId,
        );
    }
}
