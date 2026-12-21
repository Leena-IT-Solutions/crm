<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\FollowUp;
use App\Models\User;
use App\Notifications\PhoneCampaignReadyNotification;
use App\Services\MessagingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunCampaignJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public int $campaignId,
        public bool $forceApi = false
    ) {}

    public function handle(MessagingService $messaging): void
    {
        $campaign = Campaign::with(['template', 'creator'])->find($this->campaignId);
        if (! $campaign) {
            return;
        }

        $query = Campaign::buildAudienceQuery($campaign->audience_filters ?? []);

        // User-Phone delivery mode: queue batch for mobile app execution & notify target staff
        if ($campaign->channel !== 'call' && $campaign->delivery_mode === 'user_phone' && ! $this->forceApi) {
            $totalCount = (clone $query)->count();
            $campaign->pending_phone_batch_at = now();
            $campaign->last_run_at = now();
            $campaign->next_run_at = $campaign->calculateNextRunAt(now());
            if ($campaign->next_run_at === null && $campaign->frequency !== 'once') {
                $campaign->is_active = false;
            }
            $campaign->save();

            if ($totalCount > 0) {
                $this->notifyPhoneSenders($campaign, $totalCount);
            }

            return;
        }

        $query->chunkById(100, function ($clients) use ($campaign, $messaging) {
            foreach ($clients as $client) {
                if ($campaign->channel === 'call') {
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
        $campaign->pending_phone_batch_at = null;
        $campaign->runs_count = $campaign->runs_count + 1;
        $nextRun = $campaign->calculateNextRunAt(now());
        $campaign->next_run_at = $nextRun;

        if ($nextRun === null) {
            $campaign->is_active = false;
        }

        $campaign->save();
    }

    protected function notifyPhoneSenders(Campaign $campaign, int $totalCount): void
    {
        if ($campaign->sender_scope === 'assigned_only') {
            $assigneeIds = Campaign::buildAudienceQuery($campaign->audience_filters ?? [])
                ->whereNotNull('assigned_to')
                ->distinct()
                ->pluck('assigned_to');

            $users = User::whereIn('id', $assigneeIds)->where('is_active', true)->get();
            foreach ($users as $u) {
                $uCount = $campaign->buildPhoneAudienceForUser($u)->count();
                if ($uCount > 0) {
                    $u->notify(new PhoneCampaignReadyNotification($campaign, $uCount));
                }
            }

            return;
        }

        if ($campaign->creator && $campaign->creator->is_active) {
            $campaign->creator->notify(new PhoneCampaignReadyNotification($campaign, $totalCount));
        }
    }
}
