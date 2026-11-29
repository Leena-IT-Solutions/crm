<?php

namespace App\Livewire\Templates;

use App\Models\Campaign;
use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientStatus;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Services\MessagingService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $tab = 'templates'; // templates | logs
    public string $logChannel = '';
    public string $logStatus = '';

    // Template Modal
    public bool $showTemplateModal = false;
    public ?int $editingId = null;
    public string $tplName = '';
    public string $tplChannel = 'whatsapp';
    public string $tplBody = '';
    public string $tplProviderId = '';
    public string $tplLanguage = 'en';
    public bool $tplActive = true;

    // Instant Bulk Send Modal
    public bool $showBulkModal = false;
    public ?int $bulkTemplateId = null;
    public array $bulkCategories = [];
    public string $bulkCategoryMatch = 'any';
    public array $bulkStatuses = [];

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['templates', 'logs'], true)) {
            $this->tab = $tab;
            $this->resetPage();
        }
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->tplName = '';
        $this->tplChannel = 'whatsapp';
        $this->tplBody = 'Hello {name}, ';
        $this->tplProviderId = '';
        $this->tplLanguage = 'en';
        $this->tplActive = true;
        $this->showTemplateModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $tpl = MessageTemplate::findOrFail($id);
        $this->editingId = $tpl->id;
        $this->tplName = $tpl->name;
        $this->tplChannel = $tpl->channel;
        $this->tplBody = $tpl->body;
        $this->tplProviderId = (string) $tpl->provider_template_id;
        $this->tplLanguage = $tpl->language_code ?: 'en';
        $this->tplActive = $tpl->is_active;
        $this->showTemplateModal = true;
    }

    public function appendPlaceholder(string $token): void
    {
        $this->tplBody = rtrim($this->tplBody) . ' {' . $token . '}';
    }

    public function saveTemplate(): void
    {
        $this->validate([
            'tplName' => ['required', 'string', 'max:150'],
            'tplChannel' => ['required', 'in:sms,whatsapp'],
            'tplBody' => ['required', 'string', 'max:2000'],
            'tplProviderId' => ['nullable', 'string', 'max:150'],
        ]);

        $payload = [
            'name' => trim($this->tplName),
            'channel' => $this->tplChannel,
            'body' => trim($this->tplBody),
            'provider_template_id' => trim($this->tplProviderId) ?: null,
            'language_code' => trim($this->tplLanguage) ?: 'en',
            'is_active' => $this->tplActive,
        ];

        if ($this->editingId) {
            MessageTemplate::findOrFail($this->editingId)->update($payload);
            session()->flash('status_banner', 'Template updated.');
        } else {
            MessageTemplate::create($payload);
            session()->flash('status_banner', 'Template created.');
        }

        $this->showTemplateModal = false;
    }

    public function deleteTemplate(int $id): void
    {
        MessageTemplate::findOrFail($id)->delete();
        session()->flash('status_banner', 'Template deleted.');
    }

    public function openBulkSend(int $templateId): void
    {
        $this->bulkTemplateId = $templateId;
        $this->bulkCategories = [];
        $this->bulkCategoryMatch = 'any';
        $this->bulkStatuses = [];
        $this->showBulkModal = true;
    }

    public function executeBulkSend(MessagingService $messaging): void
    {
        $tpl = MessageTemplate::findOrFail($this->bulkTemplateId);
        $user = Auth::user();

        $audience = Campaign::buildAudienceQuery([
            'category_ids' => $this->bulkCategories,
            'category_match' => $this->bulkCategoryMatch,
            'status_ids' => $this->bulkStatuses,
        ])->visibleTo($user)->get();

        $sent = 0;
        foreach ($audience as $client) {
            $log = $messaging->sendToClient(
                client: $client,
                channel: $tpl->channel,
                body: $tpl->body,
                template: $tpl,
                sender: $user
            );
            if ($log->status === 'sent') {
                $sent++;
            }
        }

        $this->showBulkModal = false;
        $this->tab = 'logs';
        session()->flash('status_banner', "Bulk {$tpl->channel} dispatch completed: {$sent} / {$audience->count()} sent.");
    }

    public function render()
    {
        $user = Auth::user();

        $logsQuery = MessageLog::visibleTo($user)
            ->with(['client:id,name,mobile', 'template:id,name', 'campaign:id,name'])
            ->orderByDesc('id');

        if ($this->logChannel !== '') {
            $logsQuery->where('channel', $this->logChannel);
        }
        if ($this->logStatus !== '') {
            $logsQuery->where('status', $this->logStatus);
        }

        $bulkPreviewCount = 0;
        if ($this->showBulkModal) {
            $bulkPreviewCount = Campaign::buildAudienceQuery([
                'category_ids' => $this->bulkCategories,
                'category_match' => $this->bulkCategoryMatch,
                'status_ids' => $this->bulkStatuses,
            ])->visibleTo($user)->count();
        }

        $samplePreview = strtr($this->tplBody, [
            '{name}' => 'Rajesh Deshmukh',
            '{company}' => 'Sunrise Academy',
            '{mobile}' => '9820112233',
            '{city}' => 'Mumbai',
            '{executive}' => $user->name,
        ]);

        return view('livewire.templates.index', [
            'templates' => MessageTemplate::orderBy('name')->get(),
            'logs' => $this->tab === 'logs' ? $logsQuery->paginate(20) : collect(),
            'categories' => ClientCategory::where('is_active', true)->orderBy('name')->get(),
            'statuses' => ClientStatus::where('is_active', true)->orderBy('sort_order')->get(),
            'bulkPreviewCount' => $bulkPreviewCount,
            'samplePreview' => $samplePreview,
        ]);
    }
}
