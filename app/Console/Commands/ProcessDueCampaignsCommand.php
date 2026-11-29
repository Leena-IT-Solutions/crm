<?php

namespace App\Console\Commands;

use App\Jobs\RunCampaignJob;
use App\Models\Campaign;
use Illuminate\Console\Command;

class ProcessDueCampaignsCommand extends Command
{
    protected $signature = 'crm:process-campaigns';

    protected $description = 'Dispatch due SMS, WhatsApp, and periodic Call-Task campaigns';

    public function handle(): int
    {
        $dueCampaigns = Campaign::query()
            ->where('is_active', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->where(function ($q) {
                $q->whereNull('end_at')->orWhereDate('end_at', '>=', today());
            })
            ->get();

        foreach ($dueCampaigns as $campaign) {
            // Advance next_run_at tentatively to prevent duplicate dispatches on overlapping ticks
            $campaign->update(['next_run_at' => now()->addHours(1)]);
            RunCampaignJob::dispatchSync($campaign->id);
        }

        $this->info("Processed {$dueCampaigns->count()} due campaign(s).");

        return self::SUCCESS;
    }
}
