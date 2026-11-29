<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\ClientStatus;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        $query = ClientCategory::query()->withCount('clients')->orderBy('name');
        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        return response()->json([
            'status' => true,
            'categories' => $query->get(),
        ]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category = ClientCategory::create([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#6366f1',
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Category created successfully.',
            'category' => $category,
        ], 201);
    }

    public function updateCategory(Request $request, ClientCategory $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Category updated successfully.',
            'category' => $category,
        ]);
    }

    public function destroyCategory(ClientCategory $category): JsonResponse
    {
        $category->delete();

        return response()->json([
            'status' => true,
            'message' => 'Category deleted successfully.',
        ]);
    }

    public function statuses(Request $request): JsonResponse
    {
        $query = ClientStatus::query()->withCount('clients')->orderBy('sort_order')->orderBy('id');
        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        return response()->json([
            'status' => true,
            'statuses' => $query->get(),
        ]);
    }

    public function storeStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:20'],
            'segment_type' => ['required', 'string', 'in:open,interested,not_interested,converted,lost,dnc'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['nullable', 'boolean'],
            'is_final' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            ClientStatus::query()->update(['is_default' => false]);
        }

        $status = ClientStatus::create([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#3b82f6',
            'segment_type' => $validated['segment_type'],
            'sort_order' => $validated['sort_order'] ?? ((int) ClientStatus::max('sort_order') + 1),
            'is_default' => $validated['is_default'] ?? false,
            'is_final' => $validated['is_final'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Status created successfully.',
            'client_status' => $status,
        ], 201);
    }

    public function updateStatus(Request $request, ClientStatus $status): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:20'],
            'segment_type' => ['required', 'string', 'in:open,interested,not_interested,converted,lost,dnc'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['nullable', 'boolean'],
            'is_final' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            ClientStatus::where('id', '!=', $status->id)->update(['is_default' => false]);
        }

        $status->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Status updated successfully.',
            'client_status' => $status,
        ]);
    }

    public function sources(Request $request): JsonResponse
    {
        $query = ClientSource::query()->withCount('clients')->orderBy('name');
        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        return response()->json([
            'status' => true,
            'sources' => $query->get(),
        ]);
    }

    public function storeSource(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $source = ClientSource::create([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#64748b',
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Source created successfully.',
            'source' => $source,
        ], 201);
    }

    public function updateSource(Request $request, ClientSource $source): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $source->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Source updated successfully.',
            'source' => $source,
        ]);
    }

    public function staff(): JsonResponse
    {
        $users = User::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'mobile', 'role']);

        return response()->json([
            'status' => true,
            'users' => $users,
        ]);
    }
}
