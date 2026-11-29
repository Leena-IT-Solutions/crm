<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\FollowUp;
use App\Services\MessagingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunCampaignJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $campaignId) {}

    public function handle(MessagingService $messaging): void
    {
        $campaign = Campaign::with(['template', 'creator'])->find($this->campaignId);
        if (! $campaign) {
            return;
        }

        $query = Campaign::buildAudienceQuery($campaign->audience_filters ?? []);

        $query->chunkById(100, function ($clients) use ($campaign, $messaging) {
            foreach ($clients as $client) {
                if ($campaign->channel === 'call') {
                    // Create a pending call task FollowUp unless one is already pending from this campaign today
                    $alreadyPending = FollowUp::where('client_id', $client->id)
                        ->where('campaign_id', $campaign->id)
                        ->where('status', 'pending')
                        ->exists();

                    if (! $alreadyPending) {
                        FollowUp::create([
                            'client_id' => $client->id,
                            'user_id' => $client->assigned_to ?: $campaign->created_by,
                            'created_by' => $campaign->created_by,
                            'campaign_id' => $campaign->id,
                            'due_at' => now(),
                            'channel' => 'call',
                            'purpose' => "Campaign Call: {$campaign->name}",
                            'status' => 'pending',
                        ]);
                    }
                } elseif ($campaign->template) {
                    $messaging->sendToClient(
                        client: $client,
                        channel: $campaign->channel,
                        body: $campaign->template->body,
                        template: $campaign->template,
                        sender: $campaign->creator,
                        campaign: $campaign
                    );
                }
            }
        });

        $campaign->last_run_at = now();
        $campaign->runs_count = $campaign->runs_count + 1;
        $nextRun = $campaign->calculateNextRunAt(now());
        $campaign->next_run_at = $nextRun;

        if ($nextRun === null) {
            $campaign->is_active = false;
        }

        $campaign->save();
    }
}
