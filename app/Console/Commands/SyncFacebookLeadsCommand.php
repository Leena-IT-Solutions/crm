<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\FacebookLeadSyncService;
use Illuminate\Console\Command;

class SyncFacebookLeadsCommand extends Command
{
    protected $signature = 'crm:sync-facebook-leads {--limit=100 : Maximum recent leads to inspect per form}';

    protected $description = 'Pull recent leads from Facebook Lead Forms so missed webhooks or historical ad leads are automatically imported.';

    public function handle(FacebookLeadSyncService $service): int
    {
        $token = (string) (Setting::get('facebook_page_access_token') ?: '');
        if ($token === '') {
            $this->line('Skipping Facebook lead sync: facebook_page_access_token is not configured.');

            return self::SUCCESS;
        }

        $result = $service->syncLeadsFromFacebook((int) $this->option('limit'));
        $this->info($result['message'] ?? 'Sync completed.');

        return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
    }
}
