<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        CRM Masters &amp; Pipeline Stages
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Manage multi-select client categories, pipeline segregation stages, and lead acquisition sources.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    @if($activeTab === 'categories')
                        <button wire:click="openCreateCategory" type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 transition">
                            <span>+ New Category</span>
                        </button>
                    @elseif($activeTab === 'statuses')
                        <button wire:click="openCreateStatus" type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 transition">
                            <span>+ New Stage / Status</span>
                        </button>
                    @else
                        <button wire:click="openCreateSource" type="button"
                                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 transition">
                            <span>+ New Lead Source</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </header>

    <div class="py-6 px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status_banner'))
            <div role="status" class="rounded-2xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-300">
                {{ session('status_banner') }}
            </div>
        @endif

        <!-- Accessible Single-Row Tablist -->
        <div class="border-b border-gray-200 dark:border-gray-800 overflow-x-auto">
            <div role="tablist" aria-label="CRM Master Tables" class="flex items-center gap-6 min-w-max">
                <button type="button" role="tab" id="tab-categories"
                        aria-selected="{{ $activeTab === 'categories' ? 'true' : 'false' }}"
                        wire:click="setTab('categories')"
                        class="pb-3.5 text-sm font-medium transition-colors {{ $activeTab === 'categories' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
                    Client Categories ({{ $categories->count() }})
                </button>
                <button type="button" role="tab" id="tab-statuses"
                        aria-selected="{{ $activeTab === 'statuses' ? 'true' : 'false' }}"
                        wire:click="setTab('statuses')"
                        class="pb-3.5 text-sm font-medium transition-colors {{ $activeTab === 'statuses' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
                    Segments &amp; Statuses ({{ $statuses->count() }})
                </button>
                <button type="button" role="tab" id="tab-sources"
                        aria-selected="{{ $activeTab === 'sources' ? 'true' : 'false' }}"
                        wire:click="setTab('sources')"
                        class="pb-3.5 text-sm font-medium transition-colors {{ $activeTab === 'sources' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200' }}">
                    Lead Sources ({{ $sources->count() }})
                </button>
            </div>
        </div>

        <!-- Panel 1: Categories -->
        <div role="tabpanel" aria-labelledby="tab-categories" @if($activeTab !== 'categories') hidden @endif>
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
                <div tabindex="0" role="region" aria-label="Client categories list" class="table-wrapper">
                    <table class="w-full text-left text-sm responsive-stack-table">
                        <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-3.5 px-4 rounded-s-xl">Category Badge</th>
                                <th class="py-3.5 px-4">Description</th>
                                <th class="py-3.5 px-4">Tagged Clients</th>
                                <th class="py-3.5 px-4">State</th>
                                <th class="py-3.5 px-4 text-end rounded-e-xl">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($categories as $cat)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                    <th scope="row" class="py-3.5 px-4 font-semibold text-gray-900 dark:text-white">
                                        <span class="inline-flex items-center gap-2 rounded-xl px-3 py-1 text-xs font-semibold border"
                                              style="background-color: {{ $cat->color }}1A; color: {{ $cat->color }}; border-color: {{ $cat->color }}40;">
                                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $cat->color }};"></span>
                                            {{ $cat->name }}
                                        </span>
                                    </th>
                                    <td data-label="Description" class="py-3.5 px-4 text-gray-600 dark:text-gray-400">
                                        {{ $cat->description ?: '—' }}
                                    </td>
                                    <td data-label="Tagged Clients" class="py-3.5 px-4">
                                        <span class="inline-flex items-center rounded-lg bg-indigo-500/10 px-2.5 py-1 text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $cat->clients_count }} {{ Str::plural('client', $cat->clients_count) }}
                                        </span>
                                    </td>
                                    <td data-label="State" class="py-3.5 px-4">
                                        @if($cat->is_active)
                                            <span class="rounded-lg bg-emerald-500/15 px-2.5 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">Active</span>
                                        @else
                                            <span class="rounded-lg bg-gray-500/15 px-2.5 py-1 text-xs font-semibold text-gray-500">Hidden</span>
                                        @endif
                                    </td>
                                    <td data-label="Actions" class="py-3.5 px-4 text-end space-x-2">
                                        <button wire:click="openEditCategory({{ $cat->id }})" type="button"
                                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-500/10">
                                            Edit
                                        </button>
                                        @if($cat->clients_count === 0)
                                            <button wire:click="deleteCategory({{ $cat->id }})"
                                                    wire:confirm="Delete category '{{ $cat->name }}'?"
                                                    type="button"
                                                    class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10">
                                                Delete
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Panel 2: Pipeline Statuses -->
        <div role="tabpanel" aria-labelledby="tab-statuses" @if($activeTab !== 'statuses') hidden @endif>
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
                <div tabindex="0" role="region" aria-label="Pipeline statuses list" class="table-wrapper">
                    <table class="w-full text-left text-sm responsive-stack-table">
                        <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-3.5 px-4 rounded-s-xl">Stage</th>
                                <th class="py-3.5 px-4">Order</th>
                                <th class="py-3.5 px-4">Segment Bucket</th>
                                <th class="py-3.5 px-4">Flags</th>
                                <th class="py-3.5 px-4">Clients</th>
                                <th class="py-3.5 px-4 text-end rounded-e-xl">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($statuses as $st)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                    <th scope="row" class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-2 rounded-xl px-3 py-1 text-xs font-semibold border"
                                              style="background-color: {{ $st->color }}1A; color: {{ $st->color }}; border-color: {{ $st->color }}40;">
                                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $st->color }};"></span>
                                            {{ $st->name }}
                                        </span>
                                    </th>
                                    <td data-label="Order" class="py-3.5 px-4 font-mono text-xs text-gray-600 dark:text-gray-300">#{{ $st->sort_order }}</td>
                                    <td data-label="Segment Bucket" class="py-3.5 px-4 text-xs uppercase font-semibold text-gray-600 dark:text-gray-300">
                                        {{ str_replace('_', ' ', $st->segment_type) }}
                                    </td>
                                    <td data-label="Flags" class="py-3.5 px-4 space-x-1">
                                        @if($st->is_default)
                                            <span class="rounded-md bg-sky-500/15 px-2 py-0.5 text-[11px] font-bold text-sky-500">Default</span>
                                        @endif
                                        @if($st->is_final)
                                            <span class="rounded-md bg-amber-500/15 px-2 py-0.5 text-[11px] font-bold text-amber-500">Final Stage</span>
                                        @endif
                                        @if(! $st->is_active)
                                            <span class="rounded-md bg-gray-500/15 px-2 py-0.5 text-[11px] font-bold text-gray-500">Inactive</span>
                                        @endif
                                    </td>
                                    <td data-label="Clients" class="py-3.5 px-4">
                                        <span class="rounded-lg bg-indigo-500/10 px-2.5 py-1 text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $st->clients_count }}
                                        </span>
                                    </td>
                                    <td data-label="Actions" class="py-3.5 px-4 text-end">
                                        <button wire:click="openEditStatus({{ $st->id }})" type="button"
                                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-500/10">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Panel 3: Lead Sources -->
        <div role="tabpanel" aria-labelledby="tab-sources" @if($activeTab !== 'sources') hidden @endif>
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
                <div tabindex="0" role="region" aria-label="Lead sources list" class="table-wrapper">
                    <table class="w-full text-left text-sm responsive-stack-table">
                        <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-3.5 px-4 rounded-s-xl">Source</th>
                                <th class="py-3.5 px-4">Clients Acquired</th>
                                <th class="py-3.5 px-4">State</th>
                                <th class="py-3.5 px-4 text-end rounded-e-xl">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($sources as $src)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                    <th scope="row" class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-2 rounded-xl px-3 py-1 text-xs font-semibold border"
                                              style="background-color: {{ $src->color }}1A; color: {{ $src->color }}; border-color: {{ $src->color }}40;">
                                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $src->color }};"></span>
                                            {{ $src->name }}
                                        </span>
                                    </th>
                                    <td data-label="Clients Acquired" class="py-3.5 px-4">
                                        <span class="rounded-lg bg-indigo-500/10 px-2.5 py-1 text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                            {{ $src->clients_count }}
                                        </span>
                                    </td>
                                    <td data-label="State" class="py-3.5 px-4">
                                        @if($src->is_active)
                                            <span class="rounded-lg bg-emerald-500/15 px-2.5 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">Active</span>
                                        @else
                                            <span class="rounded-lg bg-gray-500/15 px-2.5 py-1 text-xs font-semibold text-gray-500">Inactive</span>
                                        @endif
                                    </td>
                                    <td data-label="Actions" class="py-3.5 px-4 text-end">
                                        <button wire:click="openEditSource({{ $src->id }})" type="button"
                                                class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-500/10">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Native Modal Dialog: Category -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showCategoryModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showCategoryModal = false"
            aria-labelledby="category-dialog-title"
            class="w-full max-w-lg rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveCategory" class="p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-4">
                <h1 id="category-dialog-title" class="text-lg font-bold">
                    {{ $editingCategoryId ? 'Edit Client Category' : 'Create Client Category' }}
                </h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal"
                        class="rounded-xl p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
            </div>

            <div>
                <x-input-label for="categoryName" value="Category Name *" />
                <x-text-input wire:model="categoryName" id="categoryName" name="categoryName" type="text" class="mt-1 block w-full" required autofocus />
                <x-input-error :messages="$errors->get('categoryName')" class="mt-1" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="categoryColor" value="Badge Color *" />
                    <div class="mt-1 flex items-center gap-3">
                        <input wire:model="categoryColor" id="categoryColor" name="categoryColor" type="color"
                               class="h-11 w-16 rounded-xl border border-gray-300 dark:border-gray-700 bg-transparent p-1 cursor-pointer" />
                        <x-text-input wire:model="categoryColor" type="text" name="categoryColorHex" class="block w-full font-mono text-xs" autocorrect="off" autocapitalize="none" spellcheck="false" />
                    </div>
                </div>
                <div class="flex items-end pb-2">
                    <label for="categoryActive" class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input wire:model="categoryActive" id="categoryActive" name="categoryActive" type="checkbox"
                               class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 focus:ring-indigo-500" />
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Active for selection</span>
                    </label>
                </div>
            </div>

            <div>
                <x-input-label for="categoryDescription" value="Description" />
                <x-text-input wire:model="categoryDescription" id="categoryDescription" name="categoryDescription" type="text" class="mt-1 block w-full" placeholder="Optional note about this segment" />
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()"
                        class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    Save Category
                </button>
            </div>
        </form>
    </dialog>

    <!-- Native Modal Dialog: Status -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showStatusModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showStatusModal = false"
            aria-labelledby="status-dialog-title"
            class="w-full max-w-lg rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveStatus" class="p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-4">
                <h1 id="status-dialog-title" class="text-lg font-bold">
                    {{ $editingStatusId ? 'Edit Pipeline Status' : 'Create Pipeline Status' }}
                </h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal"
                        class="rounded-xl p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <x-input-label for="statusName" value="Status / Stage Name *" />
                    <x-text-input wire:model="statusName" id="statusName" name="statusName" type="text" class="mt-1 block w-full" required autofocus />
                </div>
                <div>
                    <x-input-label for="statusSortOrder" value="Sort Order *" />
                    <x-text-input wire:model="statusSortOrder" id="statusSortOrder" name="statusSortOrder" type="text" inputmode="numeric" class="mt-1 block w-full" required />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="statusSegmentType" value="Segregation Bucket *" />
                    <select wire:model="statusSegmentType" id="statusSegmentType" name="statusSegmentType"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                        <option value="open">Open / New</option>
                        <option value="interested">Interested / In Pipeline</option>
                        <option value="not_interested">Not Interested</option>
                        <option value="converted">Converted (Won)</option>
                        <option value="lost">Non-Converted / Lost</option>
                        <option value="dnc">Do Not Contact (Opt-out)</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="statusColor" value="Badge Color *" />
                    <div class="mt-1 flex items-center gap-2">
                        <input wire:model="statusColor" id="statusColor" name="statusColor" type="color"
                               class="h-10 w-14 rounded-xl border border-gray-300 dark:border-gray-700 bg-transparent p-1 cursor-pointer" />
                        <x-text-input wire:model="statusColor" type="text" name="statusColorHex" class="block w-full font-mono text-xs" autocorrect="off" autocapitalize="none" spellcheck="false" />
                    </div>
                </div>
            </div>

            <fieldset class="space-y-2 pt-1">
                <legend class="text-xs font-semibold uppercase tracking-wider text-gray-400">Stage Behavior</legend>
                <div class="flex flex-wrap gap-5 pt-1">
                    <label for="statusIsDefault" class="inline-flex items-center gap-2 cursor-pointer">
                        <input wire:model="statusIsDefault" id="statusIsDefault" name="statusIsDefault" type="checkbox" class="rounded text-indigo-600" />
                        <span class="text-sm">Default for new leads</span>
                    </label>
                    <label for="statusIsFinal" class="inline-flex items-center gap-2 cursor-pointer">
                        <input wire:model="statusIsFinal" id="statusIsFinal" name="statusIsFinal" type="checkbox" class="rounded text-indigo-600" />
                        <span class="text-sm">Closed / Final stage</span>
                    </label>
                    <label for="statusActive" class="inline-flex items-center gap-2 cursor-pointer">
                        <input wire:model="statusActive" id="statusActive" name="statusActive" type="checkbox" class="rounded text-indigo-600" />
                        <span class="text-sm">Active</span>
                    </label>
                </div>
            </fieldset>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()"
                        class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    Save Status
                </button>
            </div>
        </form>
    </dialog>

    <!-- Native Modal Dialog: Source -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showSourceModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showSourceModal = false"
            aria-labelledby="source-dialog-title"
            class="w-full max-w-md rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveSource" class="p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-4">
                <h1 id="source-dialog-title" class="text-lg font-bold">
                    {{ $editingSourceId ? 'Edit Lead Source' : 'Create Lead Source' }}
                </h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal"
                        class="rounded-xl p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
            </div>

            <div>
                <x-input-label for="sourceName" value="Source Name *" />
                <x-text-input wire:model="sourceName" id="sourceName" name="sourceName" type="text" class="mt-1 block w-full" required autofocus />
            </div>

            <div class="flex items-center justify-between gap-4">
                <div>
                    <x-input-label for="sourceColor" value="Color *" />
                    <input wire:model="sourceColor" id="sourceColor" name="sourceColor" type="color"
                           class="mt-1 h-10 w-20 rounded-xl border border-gray-300 dark:border-gray-700 bg-transparent p-1 cursor-pointer" />
                </div>
                <label for="sourceActive" class="inline-flex items-center gap-2 pt-5 cursor-pointer">
                    <input wire:model="sourceActive" id="sourceActive" name="sourceActive" type="checkbox" class="rounded text-indigo-600" />
                    <span class="text-sm">Active</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()"
                        class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    Save Source
                </button>
            </div>
        </form>
    </dialog>
</div>
