<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        Clients &amp; Lead Segregation
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Multi-category segmentation, 0–9 interest &amp; conversion ratings, bulk operations, and CSV import/export.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ $exportUrl }}"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/80 transition">
                        <span>↓ Export CSV</span>
                    </a>
                    <button wire:click="openImportModal" type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-500/30 bg-indigo-500/10 px-3.5 py-2.5 text-xs font-semibold text-indigo-600 dark:text-indigo-300 hover:bg-indigo-500/20 transition">
                        <span>↑ Import CSV</span>
                    </button>
                    <button wire:click="openCreateModal" type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 transition">
                        <span>+ Add Client</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <div class="py-6 px-4 sm:px-6 lg:px-8 space-y-5">
        @if (session('status_banner'))
            <div role="status" class="rounded-2xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-300">
                {{ session('status_banner') }}
            </div>
        @endif

        <!-- Quick Segregation Tabs -->
        <div class="overflow-x-auto pb-1">
            <div role="tablist" aria-label="Client segments" class="flex items-center gap-2 min-w-max border-b border-gray-200 dark:border-gray-800 pb-2">
                @php
                    $segments = [
                        'all' => 'All Clients',
                        'converted' => 'Converted',
                        'interested' => 'Interested',
                        'open' => 'New / Open',
                        'not_interested' => 'Not Interested',
                        'lost' => 'Non-Converted',
                        'hot' => 'Hot (7–9)',
                        'warm' => 'Warm (4–6)',
                        'cold' => 'Cold (0–3)',
                        'trashed' => 'Trash',
                    ];
                @endphp
                @foreach($segments as $key => $label)
                    <button type="button" role="tab"
                            aria-selected="{{ $quickSegment === $key ? 'true' : 'false' }}"
                            wire:click="setQuickSegment('{{ $key }}')"
                            class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold transition-colors {{ $quickSegment === $key ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200' }}">
                        <span>{{ $label }}</span>
                        <span class="rounded-lg px-2 py-0.5 text-[11px] font-bold {{ $quickSegment === $key ? 'bg-indigo-600 text-white' : 'bg-gray-200/80 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                            {{ $segmentCounts[$key] ?? 0 }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Search & Multi-Category Filter Card -->
        <search class="block rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 shadow-sm space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-6 gap-3">
                <div class="xl:col-span-2">
                    <label for="client-search" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Search Client / Mobile / Company</label>
                    <x-text-input wire:model.live.debounce.300ms="search" id="client-search" name="search" type="search"
                                  autocorrect="off" autocapitalize="none" spellcheck="false"
                                  placeholder="Name, company, phone, email, city..." class="block w-full text-sm" />
                </div>

                <div>
                    <label for="filter-status" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Pipeline Status</label>
                    <select wire:model.live="filterStatusId" id="filter-status" name="status_id"
                            class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-source" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Lead Source</label>
                    <select wire:model.live="filterSourceId" id="filter-source" name="source_id"
                            class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">All Sources</option>
                        @foreach($sources as $src)
                            <option value="{{ $src->id }}">{{ $src->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-rating-min" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Interest Rating (0–9)</label>
                    <div class="flex items-center gap-1.5">
                        <select wire:model.live="minRating" id="filter-rating-min" name="min_rating" aria-label="Minimum interest rating"
                                class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm">
                            <option value="">Min</option>
                            @for($r = 0; $r <= 9; $r++)
                                <option value="{{ $r }}">{{ $r }}</option>
                            @endfor
                        </select>
                        <span class="text-xs text-gray-400">–</span>
                        <select wire:model.live="maxRating" id="filter-rating-max" name="max_rating" aria-label="Maximum interest rating"
                                class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm">
                            <option value="">Max</option>
                            @for($r = 0; $r <= 9; $r++)
                                <option value="{{ $r }}">{{ $r }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                <div>
                    <label for="filter-sort" class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">Sort By</label>
                    <select wire:model.live="sortBy" id="filter-sort" name="sort_by"
                            class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="latest">Newest First</option>
                        <option value="conversion_desc">Highest Conversion</option>
                        <option value="rating_desc">Highest Rating (9→0)</option>
                        <option value="follow_up">Next Follow-up Soonest</option>
                        <option value="name">Name (A→Z)</option>
                    </select>
                </div>
            </div>

            <!-- Multi-Select Categories Filter Bar with Any / All Match -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pt-2 border-t border-gray-100 dark:border-gray-800">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 me-1">Categories:</span>
                    @foreach($categories as $cat)
                        @php $activeCat = in_array($cat->id, $filterCategories, true); @endphp
                        <button type="button"
                                wire:click="toggleFilterCategory({{ $cat->id }})"
                                aria-pressed="{{ $activeCat ? 'true' : 'false' }}"
                                class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1 text-xs font-semibold border transition {{ $activeCat ? 'ring-2 ring-offset-1 ring-indigo-500 dark:ring-offset-gray-900' : 'opacity-80 hover:opacity-100' }}"
                                style="background-color: {{ $cat->color }}{{ $activeCat ? '33' : '14' }}; color: {{ $cat->color }}; border-color: {{ $cat->color }}45;">
                            <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $cat->color }};"></span>
                            <span>{{ $cat->name }}</span>
                            @if($activeCat)
                                <span>✓</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if(count($filterCategories) > 1)
                        <div class="inline-flex items-center rounded-xl bg-gray-100 dark:bg-gray-800 p-1 text-xs font-semibold">
                            <button type="button" wire:click="$set('categoryMatch', 'any')"
                                    class="rounded-lg px-2.5 py-1 {{ $categoryMatch === 'any' ? 'bg-indigo-600 text-white' : 'text-gray-600 dark:text-gray-400' }}">
                                Match Any
                            </button>
                            <button type="button" wire:click="$set('categoryMatch', 'all')"
                                    class="rounded-lg px-2.5 py-1 {{ $categoryMatch === 'all' ? 'bg-indigo-600 text-white' : 'text-gray-600 dark:text-gray-400' }}">
                                Match All
                            </button>
                        </div>
                    @endif

                    @if(auth()->user()->canViewAllClients())
                        <select wire:model.live="filterAssignedTo" aria-label="Filter by assigned executive"
                                class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-xs py-1.5">
                            <option value="">All Staff</option>
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                    @endif

                    <button type="button" wire:click="clearFilters"
                            class="text-xs font-semibold text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400">
                        Reset Filters
                    </button>
                </div>
            </div>
        </search>

        <!-- Bulk Action Toolbar -->
        @if(count($selectedIds) > 0)
            <div class="rounded-2xl bg-indigo-600/10 border border-indigo-500/30 p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div class="text-xs font-bold text-indigo-700 dark:text-indigo-300">
                    {{ count($selectedIds) }} {{ Str::plural('client', count($selectedIds)) }} selected
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <select wire:model.live="bulkAction" aria-label="Choose bulk action"
                            class="rounded-xl border-indigo-500/40 dark:bg-gray-900 text-xs font-medium py-2">
                        <option value="">Choose Bulk Action...</option>
                        <option value="change_status">Change Pipeline Status</option>
                        <option value="add_categories">Add Categories</option>
                        <option value="remove_categories">Remove Categories</option>
                        @if(auth()->user()->canViewAllClients())
                            <option value="assign">Assign to Staff</option>
                        @endif
                        @if($quickSegment === 'trashed')
                            <option value="restore">Restore from Trash</option>
                        @else
                            <option value="trash">Move to Trash</option>
                        @endif
                    </select>

                    @if($bulkAction === 'change_status')
                        <select wire:model="bulkStatusId" aria-label="Select target status" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs py-2">
                            <option value="">Select Status...</option>
                            @foreach($statuses as $st)
                                <option value="{{ $st->id }}">{{ $st->name }}</option>
                            @endforeach
                        </select>
                    @elseif($bulkAction === 'assign')
                        <select wire:model="bulkAssignedTo" aria-label="Select staff member" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs py-2">
                            <option value="">Select Staff...</option>
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                    @elseif(in_array($bulkAction, ['add_categories', 'remove_categories'], true))
                        <div class="flex flex-wrap items-center gap-2 bg-white dark:bg-gray-900 rounded-xl px-3 py-1.5 border border-gray-200 dark:border-gray-700">
                            @foreach($categories as $cat)
                                <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                    <input type="checkbox" wire:model="bulkCategoryIds" value="{{ $cat->id }}" class="rounded text-indigo-600" />
                                    <span>{{ $cat->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <button type="button" wire:click="executeBulkAction"
                            class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow">
                        Apply
                    </button>
                </div>
            </div>
        @endif

        <!-- Responsive Clients Table -->
        <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4 sm:p-6 shadow-sm">
            <div tabindex="0" role="region" aria-label="Clients table" class="table-wrapper">
                <table class="w-full text-left text-sm responsive-stack-table">
                    <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="py-3.5 px-3 rounded-s-xl w-10">
                                <input type="checkbox" wire:model.live="selectPage" aria-label="Select all clients on page"
                                       class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 focus:ring-indigo-500" />
                            </th>
                            <th class="py-3.5 px-3">Client</th>
                            <th class="py-3.5 px-3">Contact</th>
                            <th class="py-3.5 px-3">Categories</th>
                            <th class="py-3.5 px-3">Segment / Status</th>
                            <th class="py-3.5 px-3">Rating &amp; Conversion</th>
                            <th class="py-3.5 px-3">Next Follow-up</th>
                            <th class="py-3.5 px-3">Owner</th>
                            <th class="py-3.5 px-3 text-end rounded-e-xl">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse($clients as $client)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                <td data-label="Select" class="py-3.5 px-3">
                                    <input type="checkbox" wire:model.live="selectedIds" value="{{ $client->id }}"
                                           aria-label="Select {{ $client->name }}"
                                           class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 focus:ring-indigo-500" />
                                </td>

                                <th scope="row" class="py-3.5 px-3 font-medium">
                                    <div class="flex flex-col">
                                        @if(Route::has('clients.show') && ! $client->trashed())
                                            <a href="{{ route('clients.show', $client) }}" wire:navigate
                                               class="font-bold text-gray-900 dark:text-white hover:text-indigo-500 transition">
                                                {{ $client->name }}
                                            </a>
                                        @else
                                            <span class="font-bold text-gray-900 dark:text-white">{{ $client->name }}</span>
                                        @endif
                                        @if($client->company)
                                            <span class="text-xs text-gray-500 dark:text-gray-400">{{ $client->company }}</span>
                                        @endif
                                        <div class="flex items-center gap-2 mt-0.5 text-[11px] text-gray-400">
                                            @if($client->city)
                                                <span>{{ $client->city }}</span>
                                            @endif
                                            @if($client->source)
                                                <span>• {{ $client->source->name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </th>

                                <td data-label="Contact" class="py-3.5 px-3">
                                    <div class="flex flex-col gap-1">
                                        <div class="flex items-center gap-2">
                                            <a href="tel:{{ $client->mobile }}" class="font-mono text-xs font-semibold text-gray-800 dark:text-gray-200 hover:text-indigo-500">
                                                {{ $client->mobile }}
                                            </a>
                                            <a href="https://wa.me/{{ $client->whatsapp_phone }}" target="_blank" rel="noopener"
                                               title="Open WhatsApp chat"
                                               class="rounded-md bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-bold text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/25">
                                                WA
                                            </a>
                                        </div>
                                        @if($client->email)
                                            <span class="text-xs text-gray-500 truncate max-w-[170px]">{{ $client->email }}</span>
                                        @endif
                                    </div>
                                </td>

                                <td data-label="Categories" class="py-3.5 px-3">
                                    <div class="flex flex-wrap gap-1.5 max-w-xs">
                                        @forelse($client->categories as $cat)
                                            <span class="inline-flex items-center gap-1 rounded-lg px-2 py-0.5 text-[11px] font-semibold border"
                                                  style="background-color: {{ $cat->color }}18; color: {{ $cat->color }}; border-color: {{ $cat->color }}40;">
                                                @if($cat->pivot?->is_primary)
                                                    <span title="Primary Category">★</span>
                                                @endif
                                                {{ $cat->name }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-gray-400">—</span>
                                        @endforelse
                                    </div>
                                </td>

                                <td data-label="Status" class="py-3.5 px-3">
                                    <div class="flex flex-col items-start gap-1">
                                        @if($client->status)
                                            <span class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1 text-xs font-semibold border"
                                                  style="background-color: {{ $client->status->color }}1A; color: {{ $client->status->color }}; border-color: {{ $client->status->color }}45;">
                                                <span class="h-1.5 w-1.5 rounded-full" style="background-color: {{ $client->status->color }};"></span>
                                                {{ $client->status->name }}
                                            </span>
                                        @endif
                                        @if($client->suggestedStatus)
                                            <span class="rounded-md bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-500"
                                                  title="{{ $client->suggested_reason }}">
                                                Suggested: {{ $client->suggestedStatus->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td data-label="Rating & Score" class="py-3.5 px-3">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center justify-center h-7 w-7 rounded-lg font-mono text-xs font-bold {{ $client->interest_rating >= 7 ? 'bg-emerald-500/15 text-emerald-500' : ($client->interest_rating >= 4 ? 'bg-amber-500/15 text-amber-500' : 'bg-gray-500/15 text-gray-400') }}"
                                              title="Interest Rating (0-9)">
                                            {{ $client->interest_rating }}/9
                                        </span>
                                        @php
                                            $bandColors = match($client->conversion_band) {
                                                'Hot' => 'bg-rose-500/15 text-rose-500 border-rose-500/30',
                                                'Warm' => 'bg-amber-500/15 text-amber-500 border-amber-500/30',
                                                default => 'bg-sky-500/15 text-sky-400 border-sky-500/30',
                                            };
                                        @endphp
                                        <span class="rounded-lg border px-2 py-0.5 text-[11px] font-bold {{ $bandColors }}">
                                            {{ $client->conversion_band }} ({{ $client->conversion_score }}/9)
                                        </span>
                                    </div>
                                </td>

                                <td data-label="Next Follow-up" class="py-3.5 px-3 text-xs">
                                    @if($client->next_follow_up_at)
                                        @php
                                            $isOverdue = $client->next_follow_up_at->isPast();
                                            $isToday = $client->next_follow_up_at->isToday();
                                        @endphp
                                        <span class="font-medium {{ $isOverdue ? 'text-rose-500 font-bold' : ($isToday ? 'text-amber-500 font-semibold' : 'text-gray-600 dark:text-gray-300') }}">
                                            {{ $client->next_follow_up_at->format('d M, h:i A') }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">Not scheduled</span>
                                    @endif
                                </td>

                                <td data-label="Owner" class="py-3.5 px-3 text-xs text-gray-600 dark:text-gray-300">
                                    {{ $client->assignee?->name ?? 'Unassigned' }}
                                </td>

                                <td data-label="Actions" class="py-3.5 px-3 text-end">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if(! $client->trashed())
                                            @if(Route::has('clients.show'))
                                                <a href="{{ route('clients.show', $client) }}" wire:navigate
                                                   class="rounded-lg bg-indigo-500/10 px-2.5 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-500/20">
                                                    Open
                                                </a>
                                            @endif
                                            <button type="button" wire:click="openEditModal({{ $client->id }})"
                                                    class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                                                Edit
                                            </button>
                                            <button type="button" wire:click="deleteClient({{ $client->id }})"
                                                    wire:confirm="Move '{{ $client->name }}' to trash?"
                                                    class="rounded-lg px-2 py-1.5 text-xs font-semibold text-rose-500 hover:bg-rose-500/10">
                                                Trash
                                            </button>
                                        @else
                                            <button type="button" wire:click="restoreClient({{ $client->id }})"
                                                    class="rounded-lg bg-emerald-500/15 px-3 py-1.5 text-xs font-semibold text-emerald-500 hover:bg-emerald-500/25">
                                                Restore
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No clients matched your current filters. Click <strong>+ Add Client</strong> or <strong>Import CSV</strong> to add leads.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $clients->links() }}
            </div>
        </div>
    </div>

    <!-- Native Modal Dialog: Create / Edit Client -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showClientModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showClientModal = false"
            aria-labelledby="client-dialog-title"
            class="w-full max-w-3xl rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveClient" class="p-6 sm:p-8 space-y-6 max-h-[88vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-4">
                <div>
                    <h1 id="client-dialog-title" class="text-lg font-bold">
                        {{ $editingClientId ? 'Edit Client Profile' : 'Add New Client' }}
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Assign multiple categories, pipeline status, and contact channels.</p>
                </div>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close client modal"
                        class="rounded-xl p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="formName" value="Client Full Name *" />
                    <x-text-input wire:model="formName" id="formName" name="name" type="text" autocomplete="name" class="mt-1 block w-full" required autofocus />
                    <x-input-error :messages="$errors->get('formName')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="formCompany" value="Company / Organization" />
                    <x-text-input wire:model="formCompany" id="formCompany" name="company" type="text" autocomplete="organization" class="mt-1 block w-full" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="formMobile" value="Primary Mobile *" />
                    <x-text-input wire:model.live.debounce.400ms="formMobile" id="formMobile" name="mobile" type="text" inputmode="numeric"
                                  autocorrect="off" autocapitalize="none" spellcheck="false"
                                  class="mt-1 block w-full font-mono" placeholder="98XXXXXXXX" required />
                    <x-input-error :messages="$errors->get('formMobile')" class="mt-1" />
                    @if($duplicateWarning)
                        <p class="mt-1 text-xs font-semibold text-amber-500">
                            ⚠ Matches existing client: {{ $duplicateWarning['name'] }} ({{ $duplicateWarning['mobile'] }})
                        </p>
                    @endif
                </div>
                <div>
                    <x-input-label for="formWhatsapp" value="WhatsApp Number" />
                    <x-text-input wire:model="formWhatsapp" id="formWhatsapp" name="whatsapp_number" type="text" inputmode="numeric"
                                  autocorrect="off" autocapitalize="none" spellcheck="false"
                                  class="mt-1 block w-full font-mono" placeholder="Defaults to mobile" />
                </div>
                <div>
                    <x-input-label for="formAltMobile" value="Alternate Phone" />
                    <x-text-input wire:model="formAltMobile" id="formAltMobile" name="alt_mobile" type="text" inputmode="numeric"
                                  autocorrect="off" autocapitalize="none" spellcheck="false"
                                  class="mt-1 block w-full font-mono" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="formEmail" value="Email Address" />
                    <x-text-input wire:model="formEmail" id="formEmail" name="email" type="email"
                                  autocorrect="off" autocapitalize="none" spellcheck="false"
                                  class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('formEmail')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="formDealValue" value="Expected Deal Value (₹)" />
                    <x-text-input wire:model="formDealValue" id="formDealValue" name="deal_value" type="text" inputmode="decimal" class="mt-1 block w-full" />
                </div>
            </div>

            <!-- Searchable Multi-Select Categories with Primary Toggle -->
            <fieldset class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4 space-y-3">
                <legend class="px-2 text-xs font-bold uppercase tracking-wider text-indigo-500">
                    Client Categories (Multi-Select • Click ★ to mark Primary)
                </legend>

                <x-text-input wire:model.live.debounce.200ms="categorySearch" type="search" name="category_search"
                              autocorrect="off" autocapitalize="none" spellcheck="false"
                              placeholder="Search categories..." class="block w-full text-xs py-2" />

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 max-h-44 overflow-y-auto pt-1">
                    @foreach($modalCategories as $cat)
                        @php
                            $isSelected = in_array($cat->id, $formCategoryIds, true);
                            $isPrimary = $formPrimaryCategoryId === $cat->id;
                        @endphp
                        <div class="flex items-center justify-between rounded-xl border px-3 py-2 text-xs transition {{ $isSelected ? 'border-indigo-500 bg-indigo-500/10' : 'border-gray-200 dark:border-gray-800' }}">
                            <label for="modal-cat-{{ $cat->id }}" class="inline-flex items-center gap-2 cursor-pointer flex-1 min-w-0">
                                <input type="checkbox"
                                       id="modal-cat-{{ $cat->id }}"
                                       name="category_ids[]"
                                       value="{{ $cat->id }}"
                                       @checked($isSelected)
                                       wire:click="toggleFormCategory({{ $cat->id }})"
                                       class="rounded text-indigo-600 focus:ring-indigo-500" />
                                <span class="h-2 w-2 rounded-full shrink-0" style="background-color: {{ $cat->color }};"></span>
                                <span class="font-semibold truncate">{{ $cat->name }}</span>
                            </label>
                            @if($isSelected)
                                <button type="button"
                                        wire:click="setPrimaryCategory({{ $cat->id }})"
                                        title="{{ $isPrimary ? 'Primary Category' : 'Set as Primary Category' }}"
                                        class="ms-1 text-sm {{ $isPrimary ? 'text-amber-400' : 'text-gray-400 hover:text-amber-400' }}">
                                    ★
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="formStatusId" value="Pipeline Status *" />
                    <select wire:model="formStatusId" id="formStatusId" name="status_id" required
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm">
                        @foreach($statuses as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="formSourceId" value="Lead Source" />
                    <select wire:model="formSourceId" id="formSourceId" name="source_id"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm">
                        <option value="">Select Source...</option>
                        @foreach($sources as $src)
                            <option value="{{ $src->id }}">{{ $src->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if(auth()->user()->canViewAllClients())
                    <div>
                        <x-input-label for="formAssignedTo" value="Assigned Executive" />
                        <select wire:model="formAssignedTo" id="formAssignedTo" name="assigned_to"
                                class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm">
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->name }} ({{ ucfirst($member->role) }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <!-- Interest & Conversion Score Manual Override -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-2xl bg-gray-50 dark:bg-gray-800/50 p-4 border border-gray-200 dark:border-gray-800">
                <div>
                    <div class="flex items-center justify-between">
                        <x-input-label for="formInterestRating" value="Interest Rating (0–9)" />
                        <label class="inline-flex items-center gap-1.5 text-xs text-gray-500 cursor-pointer">
                            <input type="checkbox" wire:model="formInterestManual" name="interest_manual" class="rounded text-indigo-600" />
                            <span>Lock manual override</span>
                        </label>
                    </div>
                    <select wire:model="formInterestRating" id="formInterestRating" name="interest_rating"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        @for($i = 0; $i <= 9; $i++)
                            <option value="{{ $i }}">{{ $i }} — {{ $i === 0 ? 'No Response' : ($i <= 3 ? 'Not Interested' : ($i <= 6 ? 'Neutral / Thinking' : ($i <= 8 ? 'Interested' : 'Ready to Buy'))) }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between">
                        <x-input-label for="formConversionScore" value="Conversion Score (0–9)" />
                        <label class="inline-flex items-center gap-1.5 text-xs text-gray-500 cursor-pointer">
                            <input type="checkbox" wire:model="formConversionManual" name="conversion_manual" class="rounded text-indigo-600" />
                            <span>Lock manual override</span>
                        </label>
                    </div>
                    <select wire:model="formConversionScore" id="formConversionScore" name="conversion_score"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        @for($i = 0; $i <= 9; $i++)
                            <option value="{{ $i }}">{{ $i }} ({{ $i >= 7 ? 'Hot' : ($i >= 4 ? 'Warm' : 'Cold') }})</option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="formCity" value="City" />
                    <x-text-input wire:model="formCity" id="formCity" name="city" type="text" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="formState" value="State" />
                    <x-text-input wire:model="formState" id="formState" name="state" type="text" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="formPincode" value="Pincode" />
                    <x-text-input wire:model="formPincode" id="formPincode" name="pincode" type="text" inputmode="numeric" autocomplete="postal-code" class="mt-1 block w-full" />
                </div>
            </div>

            <div>
                <x-input-label for="formAddress" value="Street Address" />
                <textarea wire:model="formAddress" id="formAddress" name="address" rows="2" autocomplete="street-address"
                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
            </div>

            <div>
                <x-input-label for="formNotes" value="Internal Notes" />
                <textarea wire:model="formNotes" id="formNotes" name="notes" rows="2"
                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 dark:text-gray-200 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
            </div>

            <div class="flex items-center justify-between pt-3 border-t border-gray-200 dark:border-gray-800">
                <label for="formDoNotContact" class="inline-flex items-center gap-2 cursor-pointer text-xs text-rose-500 font-semibold">
                    <input type="checkbox" wire:model="formDoNotContact" id="formDoNotContact" name="do_not_contact" class="rounded text-rose-600" />
                    <span>Opt-out / Do Not Contact (exclude from campaigns)</span>
                </label>

                <div class="flex items-center gap-3">
                    <button type="button" @click="$el.closest('dialog').close()"
                            class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Cancel
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                        {{ $editingClientId ? 'Save Changes' : 'Create Client' }}
                    </button>
                </div>
            </div>
        </form>
    </dialog>

    <!-- Native Modal Dialog: CSV Import -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showImportModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showImportModal = false"
            aria-labelledby="import-dialog-title"
            class="w-full max-w-lg rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="importCsv" class="p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-4">
                <h1 id="import-dialog-title" class="text-lg font-bold">Import Clients from CSV</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close import modal"
                        class="rounded-xl p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
            </div>

            <div class="rounded-2xl bg-indigo-500/10 border border-indigo-500/20 p-4 text-xs text-gray-700 dark:text-gray-300 space-y-2">
                <p>Put multiple categories as comma-separated values in the <code>categories</code> column (e.g. <code>Retail, School / Institute</code>). New categories are created automatically.</p>
                <a href="{{ route('clients.template') }}" class="inline-block font-bold text-indigo-600 dark:text-indigo-400 underline">
                    Download Sample CSV Template →
                </a>
            </div>

            <div>
                <x-input-label for="csvFile" value="Select CSV File *" />
                <input wire:model="csvFile" id="csvFile" name="csvFile" type="file" accept=".csv,.txt" required
                       class="mt-1 block w-full text-sm text-gray-600 dark:text-gray-300 file:me-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-500" />
                <x-input-error :messages="$errors->get('csvFile')" class="mt-1" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="importDuplicateMode" value="If Mobile Already Exists" />
                    <select wire:model="importDuplicateMode" id="importDuplicateMode" name="duplicate_mode"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="update">Update existing client</option>
                        <option value="skip">Skip duplicate row</option>
                    </select>
                </div>
                @if(auth()->user()->canViewAllClients())
                    <div>
                        <x-input-label for="importAssignedTo" value="Assign New Leads To" />
                        <select wire:model="importAssignedTo" id="importAssignedTo" name="assigned_to"
                                class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()"
                        class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    Import Clients
                </button>
            </div>
        </form>
    </dialog>
</div>
