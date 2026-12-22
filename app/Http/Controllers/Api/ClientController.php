<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientStatus;
use App\Models\User;
use App\Notifications\CrmAlertNotification;
use App\Services\ClientScoringService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Client::query()
            ->visibleTo($user)
            ->with(['categories', 'status', 'source', 'assignee:id,name,role']);

        if ($request->input('trashed') === 'only') {
            $query->onlyTrashed();
        } elseif ($request->input('trashed') === 'with') {
            $query->withTrashed();
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('alt_mobile', 'like', "%{$search}%")
                    ->orWhere('whatsapp_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $categoryIds = collect((array) $request->input('category_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($categoryIds->isNotEmpty()) {
            $matchMode = $request->input('category_match', 'any');
            if ($matchMode === 'all') {
                foreach ($categoryIds as $catId) {
                    $query->whereHas('categories', fn (Builder $q) => $q->where('client_categories.id', $catId));
                }
            } else {
                $query->whereHas('categories', fn (Builder $q) => $q->whereIn('client_categories.id', $categoryIds));
            }
        }

        if ($statusId = $request->integer('status_id')) {
            $query->where('status_id', $statusId);
        }

        if ($segment = $request->input('segment')) {
            $query->whereHas('status', fn (Builder $q) => $q->where('segment_type', $segment));
        }

        if ($request->filled('min_rating')) {
            $query->where('interest_rating', '>=', (int) $request->input('min_rating'));
        }

        if ($request->filled('max_rating')) {
            $query->where('interest_rating', '<=', (int) $request->input('max_rating'));
        }

        if ($band = strtolower((string) $request->input('conversion_band', ''))) {
            match ($band) {
                'hot' => $query->where('conversion_score', '>=', 7),
                'warm' => $query->whereBetween('conversion_score', [4, 6]),
                'cold' => $query->where('conversion_score', '<=', 3),
                default => null,
            };
        }

        if ($sourceId = $request->integer('source_id')) {
            $query->where('source_id', $sourceId);
        }

        if ($assignedTo = $request->integer('assigned_to')) {
            $query->where('assigned_to', $assignedTo);
        }

        if ($city = trim((string) $request->input('city', ''))) {
            $query->where('city', 'like', "%{$city}%");
        }

        $sortBy = $request->input('sort_by', 'latest');
        match ($sortBy) {
            'rating_desc' => $query->orderByDesc('interest_rating')->orderByDesc('id'),
            'conversion_desc' => $query->orderByDesc('conversion_score')->orderByDesc('id'),
            'follow_up' => $query->orderByRaw('next_follow_up_at IS NULL, next_follow_up_at ASC'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('id'),
        };

        $perPage = min(100, max(5, $request->integer('per_page', 20)));
        $clients = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'clients' => $clients,
        ]);
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $request->validate([
            'mobile' => ['required', 'string'],
            'ignore_id' => ['nullable', 'integer'],
        ]);

        $match = Client::findByAnyPhone($request->input('mobile'), $request->integer('ignore_id') ?: null);

        return response()->json([
            'status' => true,
            'duplicate' => (bool) $match,
            'client' => $match ? [
                'id' => $match->id,
                'name' => $match->name,
                'company' => $match->company,
                'mobile' => $match->mobile,
                'trashed' => $match->trashed(),
            ] : null,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'mobile' => Client::normalizePhone($request->input('mobile')),
            'alt_mobile' => Client::normalizePhone($request->input('alt_mobile')),
            'whatsapp_number' => Client::normalizePhone($request->input('whatsapp_number')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20', 'unique:clients,mobile'],
            'alt_mobile' => ['nullable', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:15'],
            'source_id' => ['nullable', 'exists:client_sources,id'],
            'status_id' => ['nullable', 'exists:client_statuses,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:client_categories,id'],
            'primary_category_id' => ['nullable', 'integer', 'exists:client_categories,id'],
            'interest_rating' => ['nullable', 'integer', 'min:0', 'max:9'],
            'conversion_score' => ['nullable', 'integer', 'min:0', 'max:9'],
            'deal_value' => ['nullable', 'numeric', 'min:0'],
            'do_not_contact' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $user = $request->user();
        $defaultStatus = isset($validated['status_id'])
            ? ClientStatus::find($validated['status_id'])
            : (ClientStatus::where('is_default', true)->first() ?? ClientStatus::orderBy('sort_order')->first());

        $client = Client::create([
            'name' => $validated['name'],
            'company' => $validated['company'] ?? null,
            'mobile' => $validated['mobile'],
            'alt_mobile' => $validated['alt_mobile'] ?? null,
            'whatsapp_number' => $validated['whatsapp_number'] ?: $validated['mobile'],
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'source_id' => $validated['source_id'] ?? null,
            'status_id' => $defaultStatus?->id,
            'assigned_to' => ($user->canViewAllClients() && ! empty($validated['assigned_to'])) ? $validated['assigned_to'] : $user->id,
            'created_by' => $user->id,
            'interest_rating' => $validated['interest_rating'] ?? 0,
            'interest_rating_manual' => array_key_exists('interest_rating', $validated) && $validated['interest_rating'] !== null,
            'conversion_score' => $validated['conversion_score'] ?? 0,
            'conversion_probability' => isset($validated['conversion_score']) ? min(100, (int) round(($validated['conversion_score'] / 9) * 100)) : 0,
            'conversion_manual' => array_key_exists('conversion_score', $validated) && $validated['conversion_score'] !== null,
            'deal_value' => $validated['deal_value'] ?? 0,
            'do_not_contact' => ($validated['do_not_contact'] ?? false) || ($defaultStatus?->segment_type === 'dnc'),
            'converted_at' => $defaultStatus?->segment_type === 'converted' ? now() : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if (! empty($validated['category_ids'])) {
            $client->syncCategoriesWithPrimary(
                $validated['category_ids'],
                $validated['primary_category_id'] ?? null
            );
        }

        if ($defaultStatus && Schema::hasTable('client_status_histories')) {
            $client->statusHistories()->create([
                'from_status_id' => null,
                'to_status_id' => $defaultStatus->id,
                'changed_by' => $user->id,
                'remark' => 'Client created via API',
            ]);
        }

        if (class_exists(ClientScoringService::class)) {
            app(ClientScoringService::class)->recalculate($client);
        }

        if ($client->assigned_to && (int) $client->assigned_to !== (int) $user->id) {
            $assignee = User::where('id', $client->assigned_to)->where('is_active', true)->first();
            $assignee?->notify(CrmAlertNotification::leadAssigned($client, $user->name));
        }

        return response()->json([
            'status' => true,
            'message' => 'Client created successfully.',
            'client' => $client->fresh(['categories', 'status', 'source', 'assignee:id,name,role']),
        ], 201);
    }

    public function show(Request $request, Client $client): JsonResponse
    {
        $this->authorizeClientAccess($request, $client);

        $relations = ['categories', 'status', 'suggestedStatus', 'source', 'assignee:id,name,role,mobile'];
        if (Schema::hasTable('communications')) {
            $relations['communications'] = fn ($q) => $q->with('user:id,name')->limit(30);
        }
        if (Schema::hasTable('follow_ups')) {
            $relations['followUps'] = fn ($q) => $q->with('assignee:id,name')->orderByDesc('due_at')->limit(20);
        }
        if (Schema::hasTable('client_status_histories')) {
            $relations['statusHistories'] = fn ($q) => $q->with(['fromStatus:id,name,color', 'toStatus:id,name,color', 'changer:id,name'])->limit(20);
        }

        return response()->json([
            'status' => true,
            'client' => $client->load($relations),
        ]);
    }

    public function update(Request $request, Client $client): JsonResponse
    {
        $this->authorizeClientAccess($request, $client);

        if ($request->has('mobile')) {
            $request->merge(['mobile' => Client::normalizePhone($request->input('mobile'))]);
        }
        if ($request->has('alt_mobile')) {
            $request->merge(['alt_mobile' => Client::normalizePhone($request->input('alt_mobile'))]);
        }
        if ($request->has('whatsapp_number')) {
            $request->merge(['whatsapp_number' => Client::normalizePhone($request->input('whatsapp_number'))]);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'mobile' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('clients', 'mobile')->ignore($client->id)],
            'alt_mobile' => ['nullable', 'string', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:15'],
            'source_id' => ['nullable', 'exists:client_sources,id'],
            'status_id' => ['nullable', 'exists:client_statuses,id'],
            'status_remark' => ['nullable', 'string', 'max:255'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:client_categories,id'],
            'primary_category_id' => ['nullable', 'integer', 'exists:client_categories,id'],
            'interest_rating' => ['nullable', 'integer', 'min:0', 'max:9'],
            'interest_rating_manual' => ['nullable', 'boolean'],
            'conversion_score' => ['nullable', 'integer', 'min:0', 'max:9'],
            'conversion_manual' => ['nullable', 'boolean'],
            'deal_value' => ['nullable', 'numeric', 'min:0'],
            'do_not_contact' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $oldStatusId = $client->status_id;
        $oldAssigneeId = $client->assigned_to;
        $user = $request->user();

        if (! $user->canViewAllClients()) {
            unset($validated['assigned_to']);
        }

        $categoryIds = $validated['category_ids'] ?? null;
        $primaryCategoryId = $validated['primary_category_id'] ?? null;
        $statusRemark = $validated['status_remark'] ?? null;
        unset($validated['category_ids'], $validated['primary_category_id'], $validated['status_remark']);

        if (isset($validated['conversion_score'])) {
            $validated['conversion_probability'] = min(100, (int) round(($validated['conversion_score'] / 9) * 100));
        }

        if (isset($validated['status_id']) && (int) $validated['status_id'] !== (int) $oldStatusId) {
            $newStatus = ClientStatus::find($validated['status_id']);
            if ($newStatus?->segment_type === 'converted' && ! $client->converted_at) {
                $validated['converted_at'] = now();
            }
            if ($newStatus?->segment_type === 'dnc') {
                $validated['do_not_contact'] = true;
            }
            $validated['suggested_status_id'] = null;
            $validated['suggested_reason'] = null;
        }

        $client->update($validated);

        if (is_array($categoryIds)) {
            $client->syncCategoriesWithPrimary($categoryIds, $primaryCategoryId);
        }

        if (isset($validated['status_id']) && (int) $validated['status_id'] !== (int) $oldStatusId && Schema::hasTable('client_status_histories')) {
            $client->statusHistories()->create([
                'from_status_id' => $oldStatusId,
                'to_status_id' => $validated['status_id'],
                'changed_by' => $user->id,
                'remark' => $statusRemark ?: 'Status updated via API',
            ]);
        }

        if (class_exists(ClientScoringService::class)) {
            app(ClientScoringService::class)->recalculate($client);
        }

        if ($client->assigned_to &&
            (int) $client->assigned_to !== (int) $oldAssigneeId &&
            (int) $client->assigned_to !== (int) $user->id) {
            $newAssignee = User::where('id', $client->assigned_to)->where('is_active', true)->first();
            $newAssignee?->notify(CrmAlertNotification::leadAssigned($client, $user->name));
        }

        return response()->json([
            'status' => true,
            'message' => 'Client updated successfully.',
            'client' => $client->fresh(['categories', 'status', 'source', 'assignee:id,name,role']),
        ]);
    }

    public function syncCategories(Request $request, Client $client): JsonResponse
    {
        $this->authorizeClientAccess($request, $client);

        $validated = $request->validate([
            'category_ids' => ['present', 'array'],
            'category_ids.*' => ['integer', 'exists:client_categories,id'],
            'primary_category_id' => ['nullable', 'integer', 'exists:client_categories,id'],
        ]);

        $client->syncCategoriesWithPrimary(
            $validated['category_ids'],
            $validated['primary_category_id'] ?? null
        );

        return response()->json([
            'status' => true,
            'message' => 'Client categories synced successfully.',
            'categories' => $client->fresh('categories')->categories,
        ]);
    }

    public function destroy(Request $request, Client $client): JsonResponse
    {
        $this->authorizeClientAccess($request, $client);
        $client->delete();

        return response()->json([
            'status' => true,
            'message' => 'Client moved to trash.',
        ]);
    }

    protected function authorizeClientAccess(Request $request, Client $client): void
    {
        $user = $request->user();
        if (! $user->canViewAllClients() && (int) $client->assigned_to !== (int) $user->id) {
            abort(403, 'You are not authorized to access this client.');
        }
    }
}
