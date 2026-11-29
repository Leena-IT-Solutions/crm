<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Notifications\FollowUpReminderNotification;
use Illuminate\Console\Command;

class SendFollowUpRemindersCommand extends Command
{
    protected $signature = 'crm:send-followup-reminders';

    protected $description = 'Send reminder notifications for upcoming and overdue follow-ups';

    public function handle(): int
    {
        $dueSoon = FollowUp::query()
            ->with(['client', 'assignee'])
            ->where('status', 'pending')
            ->whereNull('reminded_at')
            ->where('due_at', '<=', now()->addMinutes(30))
            ->limit(200)
            ->get();

        $sent = 0;
        foreach ($dueSoon as $fu) {
            if ($fu->assignee) {
                $fu->assignee->notify(new FollowUpReminderNotification($fu));
                $sent++;
            }
            $fu->update(['reminded_at' => now()]);
        }

        $this->info("Sent {$sent} follow-up reminder(s).");

        return self::SUCCESS;
    }
}
