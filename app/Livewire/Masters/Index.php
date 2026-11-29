<?php

namespace App\Livewire\Masters;

use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\ClientStatus;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $activeTab = 'categories';

    // Category Modal State
    public bool $showCategoryModal = false;
    public ?int $editingCategoryId = null;
    public string $categoryName = '';
    public string $categoryColor = '#6366f1';
    public string $categoryDescription = '';
    public bool $categoryActive = true;

    // Status Modal State
    public bool $showStatusModal = false;
    public ?int $editingStatusId = null;
    public string $statusName = '';
    public string $statusColor = '#3b82f6';
    public string $statusSegmentType = 'open';
    public int $statusSortOrder = 1;
    public bool $statusIsDefault = false;
    public bool $statusIsFinal = false;
    public bool $statusActive = true;

    // Source Modal State
    public bool $showSourceModal = false;
    public ?int $editingSourceId = null;
    public string $sourceName = '';
    public string $sourceColor = '#10b981';
    public bool $sourceActive = true;

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['categories', 'statuses', 'sources'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function openCreateCategory(): void
    {
        $this->resetValidation();
        $this->editingCategoryId = null;
        $this->categoryName = '';
        $this->categoryColor = '#6366f1';
        $this->categoryDescription = '';
        $this->categoryActive = true;
        $this->showCategoryModal = true;
    }

    public function openEditCategory(int $id): void
    {
        $this->resetValidation();
        $cat = ClientCategory::findOrFail($id);
        $this->editingCategoryId = $cat->id;
        $this->categoryName = $cat->name;
        $this->categoryColor = $cat->color;
        $this->categoryDescription = (string) $cat->description;
        $this->categoryActive = $cat->is_active;
        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        $this->validate([
            'categoryName' => ['required', 'string', 'max:100'],
            'categoryColor' => ['required', 'string', 'max:20'],
            'categoryDescription' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'name' => trim($this->categoryName),
            'color' => $this->categoryColor,
            'description' => trim($this->categoryDescription) ?: null,
            'is_active' => $this->categoryActive,
        ];

        if ($this->editingCategoryId) {
            ClientCategory::findOrFail($this->editingCategoryId)->update($payload);
            session()->flash('status_banner', 'Category updated successfully.');
        } else {
            ClientCategory::create($payload);
            session()->flash('status_banner', 'Category created successfully.');
        }

        $this->showCategoryModal = false;
    }

    public function deleteCategory(int $id): void
    {
        ClientCategory::findOrFail($id)->delete();
        session()->flash('status_banner', 'Category removed.');
    }

    public function openCreateStatus(): void
    {
        $this->resetValidation();
        $this->editingStatusId = null;
        $this->statusName = '';
        $this->statusColor = '#3b82f6';
        $this->statusSegmentType = 'open';
        $this->statusSortOrder = ((int) ClientStatus::max('sort_order')) + 1;
        $this->statusIsDefault = false;
        $this->statusIsFinal = false;
        $this->statusActive = true;
        $this->showStatusModal = true;
    }

    public function openEditStatus(int $id): void
    {
        $this->resetValidation();
        $st = ClientStatus::findOrFail($id);
        $this->editingStatusId = $st->id;
        $this->statusName = $st->name;
        $this->statusColor = $st->color;
        $this->statusSegmentType = $st->segment_type;
        $this->statusSortOrder = $st->sort_order;
        $this->statusIsDefault = $st->is_default;
        $this->statusIsFinal = $st->is_final;
        $this->statusActive = $st->is_active;
        $this->showStatusModal = true;
    }

    public function saveStatus(): void
    {
        $this->validate([
            'statusName' => ['required', 'string', 'max:100'],
            'statusColor' => ['required', 'string', 'max:20'],
            'statusSegmentType' => ['required', 'in:open,interested,not_interested,converted,lost,dnc'],
            'statusSortOrder' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        if ($this->statusIsDefault) {
            ClientStatus::query()
                ->when($this->editingStatusId, fn ($q) => $q->where('id', '!=', $this->editingStatusId))
                ->update(['is_default' => false]);
        }

        $payload = [
            'name' => trim($this->statusName),
            'color' => $this->statusColor,
            'segment_type' => $this->statusSegmentType,
            'sort_order' => $this->statusSortOrder,
            'is_default' => $this->statusIsDefault,
            'is_final' => $this->statusIsFinal,
            'is_active' => $this->statusActive,
        ];

        if ($this->editingStatusId) {
            ClientStatus::findOrFail($this->editingStatusId)->update($payload);
            session()->flash('status_banner', 'Pipeline status updated.');
        } else {
            ClientStatus::create($payload);
            session()->flash('status_banner', 'Pipeline status created.');
        }

        $this->showStatusModal = false;
    }

    public function openCreateSource(): void
    {
        $this->resetValidation();
        $this->editingSourceId = null;
        $this->sourceName = '';
        $this->sourceColor = '#10b981';
        $this->sourceActive = true;
        $this->showSourceModal = true;
    }

    public function openEditSource(int $id): void
    {
        $this->resetValidation();
        $src = ClientSource::findOrFail($id);
        $this->editingSourceId = $src->id;
        $this->sourceName = $src->name;
        $this->sourceColor = $src->color;
        $this->sourceActive = $src->is_active;
        $this->showSourceModal = true;
    }

    public function saveSource(): void
    {
        $this->validate([
            'sourceName' => ['required', 'string', 'max:100'],
            'sourceColor' => ['required', 'string', 'max:20'],
        ]);

        $payload = [
            'name' => trim($this->sourceName),
            'color' => $this->sourceColor,
            'is_active' => $this->sourceActive,
        ];

        if ($this->editingSourceId) {
            ClientSource::findOrFail($this->editingSourceId)->update($payload);
            session()->flash('status_banner', 'Lead source updated.');
        } else {
            ClientSource::create($payload);
            session()->flash('status_banner', 'Lead source created.');
        }

        $this->showSourceModal = false;
    }

    public function render()
    {
        return view('livewire.masters.index', [
            'categories' => ClientCategory::withCount('clients')->orderBy('name')->get(),
            'statuses' => ClientStatus::withCount('clients')->orderBy('sort_order')->orderBy('id')->get(),
            'sources' => ClientSource::withCount('clients')->orderBy('name')->get(),
        ]);
    }
}
