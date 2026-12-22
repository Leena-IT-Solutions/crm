<?php

namespace App\Livewire\Clients;

use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientStatus;
use App\Models\Communication;
use App\Models\FollowUp;
use App\Models\MessageTemplate;
use App\Services\ClientScoringService;
use App\Services\MessagingService;
use App\Services\TurfOnboardingBridgeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Client $client;
    public string $activeTab = 'communications';

    // Log Communication Modal
    public bool $showCommModal = false;
    public string $commChannel = 'call';
    public string $commDirection = 'outbound';
    public string $commOutcome = 'connected';
    public ?int $commRating = 5;
    public string $commDuration = '';
    public string $commSummary = '';
    public string $commDateTime = '';
    public bool $scheduleNextFollowUp = false;
    public string $nextFollowUpAt = '';
    public string $nextFollowUpChannel = 'call';
    public string $nextFollowUpPurpose = '';

    // Schedule Follow-up Modal
    public bool $showFollowUpModal = false;
    public string $fuDueAt = '';
    public string $fuChannel = 'call';
    public string $fuPurpose = '';
    public string $fuRemarks = '';

    // Change Status Modal
    public bool $showStatusModal = false;
    public ?int $newStatusId = null;
    public string $statusRemark = '';

    // Send SMS / WhatsApp Message Modal
    public bool $showMessageModal = false;
    public string $msgChannel = 'whatsapp';
    public ?int $msgTemplateId = null;
    public string $msgBody = '';

    public function mount(Client $client): void
    {
        $user = Auth::user();
        if (! $user->canViewAllClients() && (int) $client->assigned_to !== (int) $user->id) {
            abort(403);
        }
        $this->client = $client;
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['communications', 'follow_ups', 'status_history', 'messages'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function openCommModal(string $channel = 'call'): void
    {
        $this->resetValidation();
        $this->commChannel = $channel;
        $this->commDirection = 'outbound';
        $this->commOutcome = 'connected';
        $this->commRating = 6;
        $this->commDuration = '';
        $this->commSummary = '';
        $this->commDateTime = now()->format('Y-m-d\TH:i');
        $this->scheduleNextFollowUp = false;
        $this->nextFollowUpAt = now()->addDays(2)->setTime(10, 30)->format('Y-m-d\TH:i');
        $this->nextFollowUpChannel = $channel;
        $this->nextFollowUpPurpose = 'Follow up on discussion';
        $this->showCommModal = true;
    }

    public function applyQuickFollowUpOffset(string $preset): void
    {
        $this->scheduleNextFollowUp = true;
        $target = match ($preset) {
            '2h' => now()->addHours(2),
            'tomorrow' => now()->addDay()->setTime(10, 30),
            '3d' => now()->addDays(3)->setTime(10, 30),
            '7d' => now()->addWeek()->setTime(10, 30),
            default => now()->addDay()->setTime(10, 30),
        };
        $this->nextFollowUpAt = $target->format('Y-m-d\TH:i');
    }

    public function saveCommunication(ClientScoringService $scoring): void
    {
        $this->validate([
            'commChannel' => ['required', 'in:call,sms,whatsapp,email,meeting,visit'],
            'commDirection' => ['required', 'in:outbound,inbound'],
            'commSummary' => ['required', 'string', 'max:5000'],
            'commOutcome' => ['nullable', 'string', 'max:50'],
            'commRating' => ['nullable', 'integer', 'min:0', 'max:9'],
            'commDuration' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'commDateTime' => ['required', 'date'],
        ]);

        $comm = $this->client->communications()->create([
            'user_id' => Auth::id(),
            'channel' => $this->commChannel,
            'direction' => $this->commDirection,
            'summary' => trim($this->commSummary),
            'outcome' => $this->commOutcome ?: null,
            'response_rating' => $this->commRating,
            'duration_seconds' => $this->commDuration !== '' ? (int) $this->commDuration : null,
            'communicated_at' => $this->commDateTime,
        ]);

        if ($this->scheduleNextFollowUp && $this->nextFollowUpAt) {
            FollowUp::create([
                'client_id' => $this->client->id,
                'user_id' => $this->client->assigned_to ?: Auth::id(),
                'created_by' => Auth::id(),
                'communication_id' => $comm->id,
                'due_at' => $this->nextFollowUpAt,
                'channel' => $this->nextFollowUpChannel ?: $this->commChannel,
                'purpose' => trim($this->nextFollowUpPurpose) ?: 'Scheduled follow-up',
                'status' => 'pending',
            ]);
        }

        $this->client = $scoring->recalculate($this->client);
        $this->showCommModal = false;
        session()->flash('status_banner', 'Communication recorded and client ratings updated.');
    }

    public function openFollowUpModal(): void
    {
        $this->resetValidation();
        $this->fuDueAt = now()->addDay()->setTime(10, 30)->format('Y-m-d\TH:i');
        $this->fuChannel = 'call';
        $this->fuPurpose = '';
        $this->fuRemarks = '';
        $this->showFollowUpModal = true;
    }

    public function saveFollowUp(): void
    {
        $this->validate([
            'fuDueAt' => ['required', 'date'],
            'fuChannel' => ['required', 'in:call,sms,whatsapp,email,meeting,visit'],
            'fuPurpose' => ['required', 'string', 'max:255'],
            'fuRemarks' => ['nullable', 'string', 'max:2000'],
        ]);

        FollowUp::create([
            'client_id' => $this->client->id,
            'user_id' => $this->client->assigned_to ?: Auth::id(),
            'created_by' => Auth::id(),
            'due_at' => $this->fuDueAt,
            'channel' => $this->fuChannel,
            'purpose' => trim($this->fuPurpose),
            'status' => 'pending',
            'remarks' => trim($this->fuRemarks) ?: null,
        ]);

        $this->client->refresh();
        $this->showFollowUpModal = false;
        $this->activeTab = 'follow_ups';
        session()->flash('status_banner', 'Follow-up scheduled.');
    }

    public function completeFollowUpQuick(int $followUpId, ClientScoringService $scoring): void
    {
        $fu = $this->client->followUps()->findOrFail($followUpId);
        $fu->update([
            'status' => 'done',
            'completed_at' => now(),
        ]);
        $this->client = $scoring->recalculate($this->client);
        session()->flash('status_banner', 'Follow-up marked completed.');
    }

    public function openStatusModal(): void
    {
        $this->newStatusId = $this->client->status_id;
        $this->statusRemark = '';
        $this->showStatusModal = true;
    }

    public function updateStatus(ClientScoringService $scoring): void
    {
        $this->validate([
            'newStatusId' => ['required', 'exists:client_statuses,id'],
            'statusRemark' => ['nullable', 'string', 'max:255'],
        ]);

        $oldId = $this->client->status_id;
        $target = ClientStatus::findOrFail($this->newStatusId);

        $this->client->update([
            'status_id' => $target->id,
            'converted_at' => $target->segment_type === 'converted' ? ($this->client->converted_at ?? now()) : $this->client->converted_at,
            'do_not_contact' => $target->segment_type === 'dnc' ? true : $this->client->do_not_contact,
            'suggested_status_id' => null,
            'suggested_reason' => null,
        ]);

        if ((int) $oldId !== (int) $target->id && Schema::hasTable('client_status_histories')) {
            $this->client->statusHistories()->create([
                'from_status_id' => $oldId,
                'to_status_id' => $target->id,
                'changed_by' => Auth::id(),
                'remark' => trim($this->statusRemark) ?: 'Manual stage change',
            ]);
        }

        $this->client = $scoring->recalculate($this->client);
        $this->showStatusModal = false;
        session()->flash('status_banner', "Status updated to '{$target->name}'.");
    }

    public function acceptSuggestedStatus(ClientScoringService $scoring): void
    {
        if (! $this->client->suggested_status_id) {
            return;
        }
        $this->newStatusId = $this->client->suggested_status_id;
        $this->statusRemark = 'Accepted auto-suggestion: ' . $this->client->suggested_reason;
        $this->updateStatus($scoring);
    }

    public function dismissSuggestedStatus(): void
    {
        $this->client->update([
            'suggested_status_id' => null,
            'suggested_reason' => null,
        ]);
        $this->client->refresh();
    }

    public function openMessageModal(string $channel = 'whatsapp'): void
    {
        $this->msgChannel = $channel;
        $this->msgTemplateId = null;
        $this->msgBody = "Hello {$this->client->name}, ";
        $this->showMessageModal = true;
    }

    public function updatedMsgTemplateId($value): void
    {
        if ($value && Schema::hasTable('message_templates')) {
            $tpl = MessageTemplate::find($value);
            if ($tpl && class_exists(MessagingService::class)) {
                $this->msgBody = app(MessagingService::class)->renderTemplate($tpl->body, $this->client, Auth::user());
            }
        }
    }

    public function sendDirectMessage(): void
    {
        $this->validate([
            'msgChannel' => ['required', 'in:sms,whatsapp'],
            'msgBody' => ['required', 'string', 'max:2000'],
        ]);

        if (class_exists(MessagingService::class)) {
            $tpl = ($this->msgTemplateId && Schema::hasTable('message_templates')) ? MessageTemplate::find($this->msgTemplateId) : null;
            app(MessagingService::class)->sendToClient(
                client: $this->client,
                channel: $this->msgChannel,
                body: $this->msgBody,
                template: $tpl,
                sender: Auth::user()
            );
            session()->flash('status_banner', strtoupper($this->msgChannel) . ' message dispatched and logged.');
        } else {
            $this->client->communications()->create([
                'user_id' => Auth::id(),
                'channel' => $this->msgChannel,
                'direction' => 'outbound',
                'summary' => $this->msgBody,
                'outcome' => 'message_sent',
                'communicated_at' => now(),
            ]);
            session()->flash('status_banner', 'Message logged to communications.');
        }

        $this->showMessageModal = false;
        $this->client->refresh();
    }

    public function startWhatsAppTurfOnboarding(TurfOnboardingBridgeService $bridge): void
    {
        $res = $bridge->triggerInvite($this->client, null, true);
        session()->flash(
            'status_banner',
            ! empty($res['ok'])
                ? '🏟️ '.$res['message']
                : '⚠ '.$res['message']
        );
        $this->client->refresh();
    }

    public function render()
    {
        $this->client->load(['categories', 'status', 'suggestedStatus', 'source', 'assignee']);

        $templates = Schema::hasTable('message_templates')
            ? MessageTemplate::where('is_active', true)->where('channel', $this->msgChannel)->orderBy('name')->get()
            : collect();

        $statusHistories = Schema::hasTable('client_status_histories')
            ? $this->client->statusHistories()->with(['fromStatus', 'toStatus', 'changer'])->get()
            : collect();

        $messageLogs = Schema::hasTable('message_logs')
            ? $this->client->messageLogs()->with('template')->limit(40)->get()
            : collect();

        return view('livewire.clients.show', [
            'communications' => $this->client->communications()->with('user:id,name')->get(),
            'followUps' => $this->client->followUps()->with('assignee:id,name')->orderByDesc('due_at')->get(),
            'statusHistories' => $statusHistories,
            'messageLogs' => $messageLogs,
            'statuses' => ClientStatus::where('is_active', true)->orderBy('sort_order')->get(),
            'templates' => $templates,
            'allCategories' => ClientCategory::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
