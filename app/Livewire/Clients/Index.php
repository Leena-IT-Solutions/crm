<?php

namespace App\Livewire\Clients;

use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\ClientStatus;
use App\Models\User;
use App\Notifications\CrmAlertNotification;
use App\Services\ClientScoringService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $quickSegment = 'all';

    public array $filterCategories = [];
    public string $categoryMatch = 'any'; // any | all
    public string $filterStatusId = '';
    public string $filterSourceId = '';
    public string $filterAssignedTo = '';
    public string $filterCity = '';
    public string $minRating = '';
    public string $maxRating = '';
    public string $sortBy = 'latest';

    // Bulk Selection & Bulk Actions
    public array $selectedIds = [];
    public bool $selectPage = false;
    public string $bulkAction = '';
    public string $bulkStatusId = '';
    public string $bulkAssignedTo = '';
    public array $bulkCategoryIds = [];

    // Client Create/Edit Modal
    public bool $showClientModal = false;
    public ?int $editingClientId = null;
    public string $categorySearch = '';
    public ?array $duplicateWarning = null;

    public string $formName = '';
    public string $formCompany = '';
    public string $formMobile = '';
    public string $formWhatsapp = '';
    public string $formAltMobile = '';
    public string $formEmail = '';
    public string $formCity = '';
    public string $formState = '';
    public string $formPincode = '';
    public string $formAddress = '';
    public ?int $formSourceId = null;
    public ?int $formStatusId = null;
    public ?int $formAssignedTo = null;
    public array $formCategoryIds = [];
    public ?int $formPrimaryCategoryId = null;
    public string $formDealValue = '0';
    public int $formInterestRating = 0;
    public bool $formInterestManual = false;
    public int $formConversionScore = 0;
    public bool $formConversionManual = false;
    public bool $formDoNotContact = false;
    public string $formNotes = '';

    // CSV Import Modal
    public bool $showImportModal = false;
    public $csvFile = null;
    public string $importDuplicateMode = 'update'; // skip | update
    public ?int $importAssignedTo = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setQuickSegment(string $segment): void
    {
        $this->quickSegment = $segment;
        $this->selectedIds = [];
        $this->selectPage = false;
        $this->resetPage();
    }

    public function toggleFilterCategory(int $catId): void
    {
        if (in_array($catId, $this->filterCategories, true)) {
            $this->filterCategories = array_values(array_diff($this->filterCategories, [$catId]));
        } else {
            $this->filterCategories[] = $catId;
        }
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->quickSegment = 'all';
        $this->filterCategories = [];
        $this->categoryMatch = 'any';
        $this->filterStatusId = '';
        $this->filterSourceId = '';
        $this->filterAssignedTo = '';
        $this->filterCity = '';
        $this->minRating = '';
        $this->maxRating = '';
        $this->sortBy = 'latest';
        $this->resetPage();
    }

    public function updatedSelectPage(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->buildFilteredQuery()
                ->paginate(15)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        } else {
            $this->selectedIds = [];
        }
    }

    public function updatedFormMobile(string $value): void
    {
        $match = Client::findByAnyPhone($value, $this->editingClientId);
        $this->duplicateWarning = $match ? [
            'id' => $match->id,
            'name' => $match->name,
            'company' => $match->company,
            'mobile' => $match->mobile,
            'trashed' => $match->trashed(),
        ] : null;

        if (! $this->editingClientId && empty($this->formWhatsapp)) {
            $this->formWhatsapp = Client::normalizePhone($value) ?? '';
        }
    }

    public function toggleFormCategory(int $catId): void
    {
        if (in_array($catId, $this->formCategoryIds, true)) {
            $this->formCategoryIds = array_values(array_diff($this->formCategoryIds, [$catId]));
            if ($this->formPrimaryCategoryId === $catId) {
                $this->formPrimaryCategoryId = $this->formCategoryIds[0] ?? null;
            }
        } else {
            $this->formCategoryIds[] = $catId;
            if (! $this->formPrimaryCategoryId) {
                $this->formPrimaryCategoryId = $catId;
            }
        }
    }

    public function setPrimaryCategory(int $catId): void
    {
        if (! in_array($catId, $this->formCategoryIds, true)) {
            $this->formCategoryIds[] = $catId;
        }
        $this->formPrimaryCategoryId = $catId;
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $user = Auth::user();
        $defaultStatus = ClientStatus::where('is_default', true)->first() ?? ClientStatus::orderBy('sort_order')->first();

        $this->editingClientId = null;
        $this->duplicateWarning = null;
        $this->categorySearch = '';
        $this->formName = '';
        $this->formCompany = '';
        $this->formMobile = '';
        $this->formWhatsapp = '';
        $this->formAltMobile = '';
        $this->formEmail = '';
        $this->formCity = '';
        $this->formState = '';
        $this->formPincode = '';
        $this->formAddress = '';
        $this->formSourceId = null;
        $this->formStatusId = $defaultStatus?->id;
        $this->formAssignedTo = $user->id;
        $this->formCategoryIds = [];
        $this->formPrimaryCategoryId = null;
        $this->formDealValue = '0';
        $this->formInterestRating = 0;
        $this->formInterestManual = false;
        $this->formConversionScore = 0;
        $this->formConversionManual = false;
        $this->formDoNotContact = false;
        $this->formNotes = '';

        $this->showClientModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $client = Client::visibleTo(Auth::user())->with('categories')->findOrFail($id);

        $this->editingClientId = $client->id;
        $this->duplicateWarning = null;
        $this->categorySearch = '';
        $this->formName = $client->name;
        $this->formCompany = (string) $client->company;
        $this->formMobile = $client->mobile;
        $this->formWhatsapp = (string) $client->whatsapp_number;
        $this->formAltMobile = (string) $client->alt_mobile;
        $this->formEmail = (string) $client->email;
        $this->formCity = (string) $client->city;
        $this->formState = (string) $client->state;
        $this->formPincode = (string) $client->pincode;
        $this->formAddress = (string) $client->address;
        $this->formSourceId = $client->source_id;
        $this->formStatusId = $client->status_id;
        $this->formAssignedTo = $client->assigned_to;
        $this->formCategoryIds = $client->categories->pluck('id')->map(fn ($v) => (int) $v)->all();
        $this->formPrimaryCategoryId = $client->categories->firstWhere('pivot.is_primary', true)?->id
            ?? ($this->formCategoryIds[0] ?? null);
        $this->formDealValue = (string) $client->deal_value;
        $this->formInterestRating = (int) $client->interest_rating;
        $this->formInterestManual = (bool) $client->interest_rating_manual;
        $this->formConversionScore = (int) $client->conversion_score;
        $this->formConversionManual = (bool) $client->conversion_manual;
        $this->formDoNotContact = (bool) $client->do_not_contact;
        $this->formNotes = (string) $client->notes;

        $this->showClientModal = true;
    }

    public function saveClient(): void
    {
        $this->formMobile = Client::normalizePhone($this->formMobile) ?? '';
        $this->formWhatsapp = Client::normalizePhone($this->formWhatsapp) ?? '';
        $this->formAltMobile = Client::normalizePhone($this->formAltMobile) ?? '';

        $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formCompany' => ['nullable', 'string', 'max:255'],
            'formMobile' => [
                'required',
                'string',
                'min:7',
                'max:20',
                Rule::unique('clients', 'mobile')->ignore($this->editingClientId),
            ],
            'formWhatsapp' => ['nullable', 'string', 'max:20'],
            'formAltMobile' => ['nullable', 'string', 'max:20'],
            'formEmail' => ['nullable', 'email', 'max:255'],
            'formCity' => ['nullable', 'string', 'max:100'],
            'formState' => ['nullable', 'string', 'max:100'],
            'formPincode' => ['nullable', 'string', 'max:15'],
            'formAddress' => ['nullable', 'string', 'max:1000'],
            'formSourceId' => ['nullable', 'exists:client_sources,id'],
            'formStatusId' => ['required', 'exists:client_statuses,id'],
            'formAssignedTo' => ['nullable', 'exists:users,id'],
            'formCategoryIds' => ['nullable', 'array'],
            'formDealValue' => ['nullable', 'numeric', 'min:0'],
            'formInterestRating' => ['required', 'integer', 'min:0', 'max:9'],
            'formConversionScore' => ['required', 'integer', 'min:0', 'max:9'],
            'formNotes' => ['nullable', 'string', 'max:5000'],
        ]);

        $user = Auth::user();
        $status = ClientStatus::find($this->formStatusId);

        $data = [
            'name' => trim($this->formName),
            'company' => trim($this->formCompany) ?: null,
            'mobile' => $this->formMobile,
            'whatsapp_number' => $this->formWhatsapp ?: $this->formMobile,
            'alt_mobile' => $this->formAltMobile ?: null,
            'email' => trim($this->formEmail) ?: null,
            'city' => trim($this->formCity) ?: null,
            'state' => trim($this->formState) ?: null,
            'pincode' => trim($this->formPincode) ?: null,
            'address' => trim($this->formAddress) ?: null,
            'source_id' => $this->formSourceId ?: null,
            'status_id' => $this->formStatusId,
            'assigned_to' => ($user->canViewAllClients() && $this->formAssignedTo) ? $this->formAssignedTo : ($this->editingClientId ? Client::find($this->editingClientId)?->assigned_to : $user->id),
            'deal_value' => (float) ($this->formDealValue ?: 0),
            'interest_rating' => $this->formInterestRating,
            'interest_rating_manual' => $this->formInterestManual,
            'conversion_score' => $this->formConversionScore,
            'conversion_probability' => min(100, (int) round(($this->formConversionScore / 9) * 100)),
            'conversion_manual' => $this->formConversionManual,
            'do_not_contact' => $this->formDoNotContact || ($status?->segment_type === 'dnc'),
            'notes' => trim($this->formNotes) ?: null,
        ];

        if ($this->editingClientId) {
            $client = Client::visibleTo($user)->findOrFail($this->editingClientId);
            $oldStatusId = $client->status_id;
            $oldAssigneeId = $client->assigned_to;

            if ($status?->segment_type === 'converted' && ! $client->converted_at) {
                $data['converted_at'] = now();
            }

            $client->update($data);
            $client->syncCategoriesWithPrimary($this->formCategoryIds, $this->formPrimaryCategoryId);

            if ($client->assigned_to &&
                (int) $client->assigned_to !== (int) $oldAssigneeId &&
                (int) $client->assigned_to !== (int) $user->id) {
                User::where('id', $client->assigned_to)->where('is_active', true)->first()
                    ?->notify(CrmAlertNotification::leadAssigned($client, $user->name));
            }

            if ((int) $oldStatusId !== (int) $this->formStatusId && Schema::hasTable('client_status_histories')) {
                $client->statusHistories()->create([
                    'from_status_id' => $oldStatusId,
                    'to_status_id' => $this->formStatusId,
                    'changed_by' => $user->id,
                    'remark' => 'Updated from Clients screen',
                ]);
            }

            session()->flash('status_banner', "Client '{$client->name}' updated successfully.");
        } else {
            $data['created_by'] = $user->id;
            if ($status?->segment_type === 'converted') {
                $data['converted_at'] = now();
            }
            $client = Client::create($data);
            $client->syncCategoriesWithPrimary($this->formCategoryIds, $this->formPrimaryCategoryId);

            if ($client->assigned_to && (int) $client->assigned_to !== (int) $user->id) {
                User::where('id', $client->assigned_to)->where('is_active', true)->first()
                    ?->notify(CrmAlertNotification::leadAssigned($client, $user->name));
            }

            if ($this->formStatusId && Schema::hasTable('client_status_histories')) {
                $client->statusHistories()->create([
                    'from_status_id' => null,
                    'to_status_id' => $this->formStatusId,
                    'changed_by' => $user->id,
                    'remark' => 'Client created',
                ]);
            }

            session()->flash('status_banner', "Client '{$client->name}' added successfully.");
        }

        if (class_exists(ClientScoringService::class)) {
            app(ClientScoringService::class)->recalculate($client);
        }

        $this->showClientModal = false;
    }

    public function deleteClient(int $id): void
    {
        $client = Client::visibleTo(Auth::user())->findOrFail($id);
        $client->delete();
        session()->flash('status_banner', "Client '{$client->name}' moved to trash.");
    }

    public function restoreClient(int $id): void
    {
        $client = Client::onlyTrashed()->visibleTo(Auth::user())->findOrFail($id);
        $client->restore();
        session()->flash('status_banner', "Client '{$client->name}' restored.");
    }

    public function executeBulkAction(): void
    {
        $ids = collect($this->selectedIds)->map(fn ($v) => (int) $v)->filter()->values();
        if ($ids->isEmpty() || ! $this->bulkAction) {
            return;
        }

        $user = Auth::user();
        $clients = Client::withTrashed()->visibleTo($user)->whereIn('id', $ids)->get();

        switch ($this->bulkAction) {
            case 'change_status':
                if (! $this->bulkStatusId) {
                    return;
                }
                $newStatus = ClientStatus::findOrFail((int) $this->bulkStatusId);
                foreach ($clients as $c) {
                    $old = $c->status_id;
                    $c->update([
                        'status_id' => $newStatus->id,
                        'converted_at' => $newStatus->segment_type === 'converted' ? ($c->converted_at ?? now()) : $c->converted_at,
                        'do_not_contact' => $newStatus->segment_type === 'dnc' ? true : $c->do_not_contact,
                    ]);
                    if ((int) $old !== (int) $newStatus->id && Schema::hasTable('client_status_histories')) {
                        $c->statusHistories()->create([
                            'from_status_id' => $old,
                            'to_status_id' => $newStatus->id,
                            'changed_by' => $user->id,
                            'remark' => 'Bulk status update',
                        ]);
                    }
                }
                session()->flash('status_banner', "Updated status to '{$newStatus->name}' for {$clients->count()} clients.");
                break;

            case 'assign':
                if (! $user->canViewAllClients() || ! $this->bulkAssignedTo) {
                    return;
                }
                Client::visibleTo($user)->whereIn('id', $ids)->update(['assigned_to' => (int) $this->bulkAssignedTo]);
                session()->flash('status_banner', "Assigned {$clients->count()} clients.");
                break;

            case 'add_categories':
                $catIds = collect($this->bulkCategoryIds)->map(fn ($v) => (int) $v)->filter()->all();
                if (empty($catIds)) {
                    return;
                }
                foreach ($clients as $c) {
                    $c->categories()->syncWithoutDetaching($catIds);
                }
                session()->flash('status_banner', "Added selected categories to {$clients->count()} clients.");
                break;

            case 'remove_categories':
                $catIds = collect($this->bulkCategoryIds)->map(fn ($v) => (int) $v)->filter()->all();
                if (empty($catIds)) {
                    return;
                }
                foreach ($clients as $c) {
                    $c->categories()->detach($catIds);
                }
                session()->flash('status_banner', "Removed selected categories from {$clients->count()} clients.");
                break;

            case 'trash':
                Client::visibleTo($user)->whereIn('id', $ids)->delete();
                session()->flash('status_banner', "Moved {$clients->count()} clients to trash.");
                break;

            case 'restore':
                Client::onlyTrashed()->visibleTo($user)->whereIn('id', $ids)->restore();
                session()->flash('status_banner', "Restored {$clients->count()} clients.");
                break;
        }

        $this->selectedIds = [];
        $this->selectPage = false;
        $this->bulkAction = '';
        $this->bulkCategoryIds = [];
    }

    public function openImportModal(): void
    {
        $this->resetValidation();
        $this->csvFile = null;
        $this->importDuplicateMode = 'update';
        $this->importAssignedTo = Auth::id();
        $this->showImportModal = true;
    }

    public function importCsv(): void
    {
        $this->validate([
            'csvFile' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
            'importDuplicateMode' => ['required', 'in:skip,update'],
        ]);

        $user = Auth::user();
        $path = $this->csvFile->getRealPath();
        $handle = fopen($path, 'r');
        if (! $handle) {
            return;
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return;
        }

        // Strip UTF-8 BOM from first header cell if present
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $columns = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $defaultStatus = ClientStatus::where('is_default', true)->first() ?? ClientStatus::orderBy('sort_order')->first();
        $statusesByName = ClientStatus::all()->keyBy(fn ($s) => strtolower($s->name));
        $sourcesByName = ClientSource::all()->keyBy(fn ($s) => strtolower($s->name));
        $categoriesByName = ClientCategory::all()->keyBy(fn ($c) => strtolower($c->name));

        $created = 0;
        $updated = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $assoc = [];
            foreach ($columns as $idx => $col) {
                $assoc[$col] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            $name = $assoc['name'] ?? '';
            $mobile = Client::normalizePhone($assoc['mobile'] ?? $assoc['phone'] ?? '');
            if (! $name || ! $mobile) {
                $skipped++;

                continue;
            }

            $statusName = strtolower($assoc['status'] ?? '');
            $status = $statusesByName->get($statusName) ?? $defaultStatus;

            $sourceName = strtolower($assoc['source'] ?? '');
            $source = $sourcesByName->get($sourceName);

            $existing = Client::withTrashed()->where('mobile', $mobile)->first();
            if ($existing && $this->importDuplicateMode === 'skip') {
                $skipped++;

                continue;
            }

            $payload = [
                'name' => $name,
                'company' => ($assoc['company'] ?? '') ?: null,
                'mobile' => $mobile,
                'whatsapp_number' => Client::normalizePhone($assoc['whatsapp_number'] ?? $assoc['whatsapp'] ?? '') ?: $mobile,
                'alt_mobile' => Client::normalizePhone($assoc['alt_mobile'] ?? $assoc['alternate mobile'] ?? '') ?: null,
                'email' => ($assoc['email'] ?? '') ?: null,
                'city' => ($assoc['city'] ?? '') ?: null,
                'state' => ($assoc['state'] ?? '') ?: null,
                'pincode' => ($assoc['pincode'] ?? '') ?: null,
                'address' => ($assoc['address'] ?? '') ?: null,
                'deal_value' => is_numeric($assoc['deal_value'] ?? $assoc['deal value'] ?? null) ? (float) ($assoc['deal_value'] ?? $assoc['deal value']) : 0,
                'notes' => ($assoc['notes'] ?? '') ?: null,
                'status_id' => $status?->id,
                'source_id' => $source?->id,
            ];

            if ($existing) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update($payload);
                $client = $existing;
                $updated++;
            } else {
                $payload['assigned_to'] = ($user->canViewAllClients() && $this->importAssignedTo) ? $this->importAssignedTo : $user->id;
                $payload['created_by'] = $user->id;
                $client = Client::create($payload);
                $created++;
            }

            // Parse comma-separated categories
            $rawCats = $assoc['categories'] ?? $assoc['category'] ?? '';
            if ($rawCats !== '') {
                $catNames = array_filter(array_map('trim', explode(',', $rawCats)));
                $resolvedIds = [];
                foreach ($catNames as $cName) {
                    $lower = strtolower($cName);
                    $cat = $categoriesByName->get($lower);
                    if (! $cat) {
                        $cat = ClientCategory::create(['name' => $cName, 'color' => '#6366f1']);
                        $categoriesByName->put($lower, $cat);
                    }
                    $resolvedIds[] = $cat->id;
                }
                if (! empty($resolvedIds)) {
                    $client->syncCategoriesWithPrimary($resolvedIds, $resolvedIds[0]);
                }
            }
        }

        fclose($handle);
        $this->showImportModal = false;
        session()->flash('status_banner', "CSV Import complete: {$created} created, {$updated} updated, {$skipped} skipped.");
    }

    protected function buildFilteredQuery(): Builder
    {
        $user = Auth::user();
        $query = Client::query()
            ->visibleTo($user)
            ->with(['categories', 'status', 'suggestedStatus', 'source', 'assignee:id,name']);

        if ($this->quickSegment === 'trashed') {
            $query->onlyTrashed();
        } else {
            match ($this->quickSegment) {
                'open', 'interested', 'not_interested', 'converted', 'lost' => $query->whereHas(
                    'status',
                    fn (Builder $q) => $q->where('segment_type', $this->quickSegment)
                ),
                'hot' => $query->where('conversion_score', '>=', 7),
                'warm' => $query->whereBetween('conversion_score', [4, 6]),
                'cold' => $query->where('conversion_score', '<=', 3),
                default => null,
            };
        }

        if ($s = trim($this->search)) {
            $query->where(function (Builder $q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('company', 'like', "%{$s}%")
                    ->orWhere('mobile', 'like', "%{$s}%")
                    ->orWhere('whatsapp_number', 'like', "%{$s}%")
                    ->orWhere('alt_mobile', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('city', 'like', "%{$s}%");
            });
        }

        if (! empty($this->filterCategories)) {
            $ids = array_map('intval', $this->filterCategories);
            if ($this->categoryMatch === 'all') {
                foreach ($ids as $catId) {
                    $query->whereHas('categories', fn (Builder $q) => $q->where('client_categories.id', $catId));
                }
            } else {
                $query->whereHas('categories', fn (Builder $q) => $q->whereIn('client_categories.id', $ids));
            }
        }

        if ($this->filterStatusId !== '') {
            $query->where('status_id', (int) $this->filterStatusId);
        }

        if ($this->filterSourceId !== '') {
            $query->where('source_id', (int) $this->filterSourceId);
        }

        if ($this->filterAssignedTo !== '') {
            $query->where('assigned_to', (int) $this->filterAssignedTo);
        }

        if ($city = trim($this->filterCity)) {
            $query->where('city', 'like', "%{$city}%");
        }

        if ($this->minRating !== '') {
            $query->where('interest_rating', '>=', (int) $this->minRating);
        }

        if ($this->maxRating !== '') {
            $query->where('interest_rating', '<=', (int) $this->maxRating);
        }

        match ($this->sortBy) {
            'rating_desc' => $query->orderByDesc('interest_rating')->orderByDesc('id'),
            'conversion_desc' => $query->orderByDesc('conversion_score')->orderByDesc('id'),
            'follow_up' => $query->orderByRaw('next_follow_up_at IS NULL, next_follow_up_at ASC'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('id'),
        };

        return $query;
    }

    public function render()
    {
        $user = Auth::user();
        $baseVisible = fn () => Client::query()->visibleTo($user);

        $segmentCounts = [
            'all' => $baseVisible()->count(),
            'open' => $baseVisible()->whereHas('status', fn ($q) => $q->where('segment_type', 'open'))->count(),
            'interested' => $baseVisible()->whereHas('status', fn ($q) => $q->where('segment_type', 'interested'))->count(),
            'converted' => $baseVisible()->whereHas('status', fn ($q) => $q->where('segment_type', 'converted'))->count(),
            'not_interested' => $baseVisible()->whereHas('status', fn ($q) => $q->where('segment_type', 'not_interested'))->count(),
            'lost' => $baseVisible()->whereHas('status', fn ($q) => $q->where('segment_type', 'lost'))->count(),
            'hot' => $baseVisible()->where('conversion_score', '>=', 7)->count(),
            'warm' => $baseVisible()->whereBetween('conversion_score', [4, 6])->count(),
            'cold' => $baseVisible()->where('conversion_score', '<=', 3)->count(),
            'trashed' => Client::onlyTrashed()->visibleTo($user)->count(),
        ];

        $allCategories = ClientCategory::where('is_active', true)->orderBy('name')->get();
        $filteredModalCategories = $this->categorySearch !== ''
            ? $allCategories->filter(fn ($c) => str_contains(strtolower($c->name), strtolower($this->categorySearch)))
            : $allCategories;

        $exportQuery = http_build_query([
            'search' => $this->search,
            'categories' => implode(',', $this->filterCategories),
            'category_match' => $this->categoryMatch,
            'status_id' => $this->filterStatusId,
            'segment' => in_array($this->quickSegment, ['open', 'interested', 'not_interested', 'converted', 'lost'], true) ? $this->quickSegment : '',
        ]);

        return view('livewire.clients.index', [
            'clients' => $this->buildFilteredQuery()->paginate(15),
            'segmentCounts' => $segmentCounts,
            'categories' => $allCategories,
            'modalCategories' => $filteredModalCategories,
            'statuses' => ClientStatus::where('is_active', true)->orderBy('sort_order')->get(),
            'sources' => ClientSource::where('is_active', true)->orderBy('name')->get(),
            'staff' => User::where('is_active', true)->orderBy('name')->get(),
            'exportUrl' => route('clients.export') . ($exportQuery ? '?' . $exportQuery : ''),
        ]);
    }
}
