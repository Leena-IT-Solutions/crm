<?php

namespace App\Livewire\Campaigns;

use App\Jobs\RunCampaignJob;
use App\Models\Campaign;
use App\Models\ClientCategory;
use App\Models\ClientStatus;
use App\Models\MessageTemplate;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public bool $showModal = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $channel = 'whatsapp'; // whatsapp, sms, call
    public string $deliveryMode = 'api'; // api, user_phone
    public string $senderScope = 'all'; // all, assigned_only
    public ?int $templateId = null;
    public string $frequency = 'weekly'; // once, daily, weekly, every_n_days, monthly
    public int $intervalDays = 3;
    public string $sendTime = '10:00';
    public string $startAt = '';
    public string $endAt = '';
    public bool $isActive = true;

    // Audience Filters
    public array $filterCategories = [];
    public string $categoryMatch = 'any';
    public array $filterStatuses = [];
    public string $minRating = '';
    public string $maxRating = '';
    public string $conversionBand = '';
    public string $city = '';

    public function mount(): void
    {
        $this->startAt = today()->format('Y-m-d');
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->channel = 'whatsapp';
        $this->deliveryMode = 'api';
        $this->senderScope = 'all';
        $this->templateId = MessageTemplate::where('channel', 'whatsapp')->value('id');
        $this->frequency = 'weekly';
        $this->intervalDays = 3;
        $this->sendTime = '10:00';
        $this->startAt = today()->format('Y-m-d');
        $this->endAt = '';
        $this->isActive = true;

        $this->filterCategories = [];
        $this->categoryMatch = 'any';
        $this->filterStatuses = [];
        $this->minRating = '';
        $this->maxRating = '';
        $this->conversionBand = '';
        $this->city = '';

        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $this->resetValidation();
        $c = Campaign::findOrFail($id);
        $this->editingId = $c->id;
        $this->name = $c->name;
        $this->channel = $c->channel;
        $this->deliveryMode = $c->delivery_mode ?: 'api';
        $this->senderScope = $c->sender_scope ?: 'all';
        $this->templateId = $c->template_id;
        $this->frequency = $c->frequency;
        $this->intervalDays = $c->interval_days ?: 3;
        $this->sendTime = $c->send_time ?: '10:00';
        $this->startAt = $c->start_at->format('Y-m-d');
        $this->endAt = $c->end_at?->format('Y-m-d') ?? '';
        $this->isActive = $c->is_active;

        $f = $c->audience_filters ?? [];
        $this->filterCategories = array_map('intval', (array) ($f['category_ids'] ?? []));
        $this->categoryMatch = $f['category_match'] ?? 'any';
        $this->filterStatuses = array_map('intval', (array) ($f['status_ids'] ?? []));
        $this->minRating = (string) ($f['min_rating'] ?? '');
        $this->maxRating = (string) ($f['max_rating'] ?? '');
        $this->conversionBand = (string) ($f['conversion_band'] ?? '');
        $this->city = (string) ($f['city'] ?? '');

        $this->showModal = true;
    }

    public function updatedChannel(string $val): void
    {
        if ($val !== 'call') {
            $this->templateId = MessageTemplate::where('channel', $val)->value('id');
        } else {
            $this->templateId = null;
            $this->deliveryMode = 'api';
        }
    }

    public function saveCampaign(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', 'in:whatsapp,sms,call'],
            'deliveryMode' => ['required', 'in:api,user_phone'],
            'senderScope' => ['required', 'in:all,assigned_only'],
            'frequency' => ['required', 'in:once,daily,weekly,every_n_days,monthly'],
            'sendTime' => ['required', 'string', 'max:10'],
            'startAt' => ['required', 'date'],
            'endAt' => ['nullable', 'date', 'after_or_equal:startAt'],
        ];
        if ($this->channel !== 'call') {
            $rules['templateId'] = ['required', 'exists:message_templates,id'];
        }
        $this->validate($rules);

        $filters = [
            'category_ids' => array_map('intval', $this->filterCategories),
            'category_match' => $this->categoryMatch,
            'status_ids' => array_map('intval', $this->filterStatuses),
            'min_rating' => $this->minRating !== '' ? (int) $this->minRating : null,
            'max_rating' => $this->maxRating !== '' ? (int) $this->maxRating : null,
            'conversion_band' => $this->conversionBand ?: null,
            'city' => trim($this->city) ?: null,
        ];

        $effectiveMode = $this->channel === 'call' ? 'api' : $this->deliveryMode;
        $campaign = $this->editingId ? Campaign::findOrFail($this->editingId) : new Campaign(['created_by' => Auth::id()]);
        $campaign->fill([
            'name' => trim($this->name),
            'channel' => $this->channel,
            'delivery_mode' => $effectiveMode,
            'sender_scope' => $effectiveMode === 'user_phone' ? $this->senderScope : 'all',
            'template_id' => $this->channel === 'call' ? null : $this->templateId,
            'audience_filters' => $filters,
            'frequency' => $this->frequency,
            'interval_days' => $this->frequency === 'every_n_days' ? max(1, $this->intervalDays) : null,
            'send_time' => $this->sendTime,
            'start_at' => $this->startAt,
            'end_at' => $this->endAt ?: null,
            'is_active' => $this->isActive,
        ]);
        $campaign->next_run_at = $campaign->calculateNextRunAt();
        $campaign->save();

        $this->showModal = false;
        session()->flash('status_banner', "Campaign '{$campaign->name}' scheduled.");
    }

    public function toggleActive(int $id): void
    {
        $c = Campaign::findOrFail($id);
        $c->is_active = ! $c->is_active;
        if ($c->is_active && ! $c->next_run_at) {
            $c->next_run_at = $c->calculateNextRunAt();
        }
        $c->save();
    }

    public function runNow(int $id, bool $forceApi = true): void
    {
        $c = Campaign::findOrFail($id);
        RunCampaignJob::dispatchSync($c->id, $forceApi);

        if (! $forceApi && $c->channel !== 'call') {
            session()->flash('status_banner', "Phone batch queued for '{$c->name}'! Open the CRM Android App → Outreach → Campaigns to dispatch from your SIM / WhatsApp.");
        } else {
            session()->flash('status_banner', "Campaign '{$c->name}' executed via Cloud API! Dispatches/call-tasks logged.");
        }
    }

    public function deleteCampaign(int $id): void
    {
        Campaign::findOrFail($id)->delete();
        session()->flash('status_banner', 'Campaign deleted.');
    }

    public function render()
    {
        $previewCount = 0;
        if ($this->showModal) {
            $previewCount = Campaign::buildAudienceQuery([
                'category_ids' => $this->filterCategories,
                'category_match' => $this->categoryMatch,
                'status_ids' => $this->filterStatuses,
                'min_rating' => $this->minRating,
                'max_rating' => $this->maxRating,
                'conversion_band' => $this->conversionBand,
                'city' => $this->city,
            ])->count();
        }

        $campaigns = Campaign::with(['template:id,name', 'creator:id,name'])
            ->withCount('messageLogs')
            ->orderByDesc('id')
            ->get()
            ->map(function (Campaign $c) {
                $c->setAttribute('audience_count', Campaign::buildAudienceQuery($c->audience_filters ?? [])->count());

                return $c;
            });

        return view('livewire.campaigns.index', [
            'campaigns' => $campaigns,
            'categories' => ClientCategory::where('is_active', true)->orderBy('name')->get(),
            'statuses' => ClientStatus::where('is_active', true)->orderBy('sort_order')->get(),
            'templates' => MessageTemplate::where('is_active', true)->where('channel', $this->channel)->orderBy('name')->get(),
            'previewCount' => $previewCount,
        ]);
    }
}
