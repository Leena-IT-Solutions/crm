<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <a href="{{ route('clients.index') }}" wire:navigate
                       class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-gray-500 hover:text-indigo-500">
                        ←
                    </a>
                    <div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                                {{ $client->name }}
                            </h2>
                            @if($client->status)
                                <button type="button" wire:click="openStatusModal"
                                        class="inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1 text-xs font-semibold border hover:opacity-90"
                                        style="background-color: {{ $client->status->color }}1A; color: {{ $client->status->color }}; border-color: {{ $client->status->color }}45;">
                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $client->status->color }};"></span>
                                    {{ $client->status->name }} ▾
                                </button>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ $client->company ? $client->company . ' • ' : '' }}Mobile: {{ $client->mobile }}{{ $client->city ? ' • ' . $client->city : '' }}
                        </p>
                    </div>
                </div>

                <!-- Quick Action Buttons -->
                <div class="flex flex-wrap items-center gap-2">
                    <a href="tel:{{ $client->mobile }}"
                       @click="$wire.openCommModal('call')"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-white shadow-sm">
                        <span>📞 Call &amp; Rate</span>
                    </a>
                    <a href="https://wa.me/{{ $client->whatsapp_phone }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-green-600/15 border border-green-500/30 px-3.5 py-2 text-xs font-semibold text-green-600 dark:text-green-400 hover:bg-green-600/25">
                        <span>💬 Open WhatsApp</span>
                    </a>
                    <button type="button" wire:click="openMessageModal('whatsapp')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                        <span>✉ Send SMS / WA</span>
                    </button>
                    <button type="button" wire:click="startWhatsAppTurfOnboarding" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600/15 border border-emerald-500/40 px-3.5 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-600/25">
                        <span wire:loading.remove wire:target="startWhatsAppTurfOnboarding">🏟️ Start WA Turf Bot</span>
                        <span wire:loading wire:target="startWhatsAppTurfOnboarding">Sending Bot…</span>
                    </button>
                    <button type="button" wire:click="openCommModal('call')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-3.5 py-2 text-xs font-semibold text-white shadow-sm">
                        <span>+ Log Interaction</span>
                    </button>
                    <button type="button" wire:click="openFollowUpModal"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-500/30 bg-amber-500/10 px-3.5 py-2 text-xs font-semibold text-amber-600 dark:text-amber-400 hover:bg-amber-500/20">
                        <span>⏰ Schedule Follow-up</span>
                    </button>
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

        <!-- Auto-Segmentation Suggestion Banner -->
        @if($client->suggestedStatus)
            <div class="rounded-2xl bg-amber-500/10 border border-amber-500/30 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-amber-600 dark:text-amber-300">
                        ✨ Smart Stage Recommendation: Move to "{{ $client->suggestedStatus->name }}"
                    </p>
                    <p class="text-xs text-gray-600 dark:text-gray-400">
                        Reason: {{ $client->suggested_reason }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="acceptSuggestedStatus"
                            class="rounded-xl bg-amber-500 hover:bg-amber-400 px-3.5 py-2 text-xs font-bold text-gray-950">
                        Confirm Stage Change
                    </button>
                    <button type="button" wire:click="dismissSuggestedStatus"
                            class="rounded-xl border border-gray-300 dark:border-gray-700 px-3 py-2 text-xs font-semibold text-gray-600 dark:text-gray-400">
                        Dismiss
                    </button>
                </div>
            </div>
        @endif

        <!-- Top Profile & Scoring Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Client Overview Card -->
            <div class="lg:col-span-2 rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-400">Client Details &amp; Categories</h3>
                    <span class="text-xs text-gray-500">Assigned to: <strong class="text-gray-800 dark:text-gray-200">{{ $client->assignee?->name ?? 'Unassigned' }}</strong></span>
                </div>

                <div class="flex flex-wrap gap-2">
                    @forelse($client->categories as $cat)
                        <span class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1 text-xs font-semibold border"
                              style="background-color: {{ $cat->color }}18; color: {{ $cat->color }}; border-color: {{ $cat->color }}45;">
                            @if($cat->pivot?->is_primary)
                                <span>★</span>
                            @endif
                            {{ $cat->name }}
                        </span>
                    @empty
                        <span class="text-xs text-gray-400">No categories assigned</span>
                    @endforelse
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs pt-2">
                    <div>
                        <span class="text-gray-400 block">Primary Mobile</span>
                        <span class="font-mono font-semibold text-sm text-gray-900 dark:text-white">{{ $client->mobile }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block">WhatsApp / Alternate</span>
                        <span class="font-mono text-gray-800 dark:text-gray-200">{{ $client->whatsapp_number ?: '—' }} {{ $client->alt_mobile ? '/ ' . $client->alt_mobile : '' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block">Email</span>
                        <span class="text-gray-800 dark:text-gray-200">{{ $client->email ?: '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block">Lead Source</span>
                        <span class="text-gray-800 dark:text-gray-200">{{ $client->source?->name ?: '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block">Expected Deal Value</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">₹{{ number_format((float) $client->deal_value, 2) }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block">Location</span>
                        <span class="text-gray-800 dark:text-gray-200">{{ collect([$client->city, $client->state, $client->pincode])->filter()->implode(', ') ?: '—' }}</span>
                    </div>
                </div>

                @if($client->notes)
                    <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-3.5 text-xs text-gray-700 dark:text-gray-300 border border-gray-200/70 dark:border-gray-700/60">
                        <span class="font-semibold text-gray-400 uppercase text-[10px] block mb-1">Notes</span>
                        {{ $client->notes }}
                    </div>
                @endif
            </div>

            <!-- Interest 0-9 & Conversion Rating Card -->
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm flex flex-col justify-between space-y-4">
                <div>
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-400 pb-3 border-b border-gray-200 dark:border-gray-800">
                        Response &amp; Conversion Score
                    </h3>

                    <div class="mt-4 grid grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/70 p-4 border border-gray-200/60 dark:border-gray-700/60">
                            <span class="text-[11px] font-semibold uppercase text-gray-400">Interest (0–9)</span>
                            <div class="mt-1 text-3xl font-extrabold text-indigo-600 dark:text-indigo-400 font-mono">
                                {{ $client->interest_rating }}<span class="text-base text-gray-400">/9</span>
                            </div>
                            <span class="text-[11px] text-gray-500">{{ \App\Models\Communication::ratingLabel($client->interest_rating) }}</span>
                        </div>

                        <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/70 p-4 border border-gray-200/60 dark:border-gray-700/60">
                            <span class="text-[11px] font-semibold uppercase text-gray-400">Conversion</span>
                            <div class="mt-1 text-3xl font-extrabold font-mono {{ $client->conversion_band === 'Hot' ? 'text-rose-500' : ($client->conversion_band === 'Warm' ? 'text-amber-500' : 'text-sky-400') }}">
                                {{ $client->conversion_score }}<span class="text-base text-gray-400">/9</span>
                            </div>
                            <span class="text-[11px] font-bold uppercase {{ $client->conversion_band === 'Hot' ? 'text-rose-500' : ($client->conversion_band === 'Warm' ? 'text-amber-500' : 'text-sky-400') }}">
                                {{ $client->conversion_band }} ({{ $client->conversion_probability }}%)
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-gray-200 dark:border-gray-800 text-xs space-y-1 text-gray-500 dark:text-gray-400">
                    <div class="flex justify-between">
                        <span>Last Contacted:</span>
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $client->last_contacted_at?->diffForHumans() ?? 'Never' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Next Follow-up:</span>
                        <span class="font-medium {{ $client->next_follow_up_at?->isPast() ? 'text-rose-500 font-bold' : 'text-indigo-500' }}">
                            {{ $client->next_follow_up_at?->format('d M Y, h:i A') ?? 'None scheduled' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Timeline Tabs -->
        <div class="border-b border-gray-200 dark:border-gray-800 overflow-x-auto">
            <div role="tablist" aria-label="Client activity history" class="flex items-center gap-6 min-w-max">
                <button type="button" role="tab" id="tab-comm"
                        aria-selected="{{ $activeTab === 'communications' ? 'true' : 'false' }}"
                        wire:click="setTab('communications')"
                        class="pb-3.5 text-sm font-semibold {{ $activeTab === 'communications' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Communications ({{ $communications->count() }})
                </button>
                <button type="button" role="tab" id="tab-fu"
                        aria-selected="{{ $activeTab === 'follow_ups' ? 'true' : 'false' }}"
                        wire:click="setTab('follow_ups')"
                        class="pb-3.5 text-sm font-semibold {{ $activeTab === 'follow_ups' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Follow-ups ({{ $followUps->count() }})
                </button>
                <button type="button" role="tab" id="tab-sh"
                        aria-selected="{{ $activeTab === 'status_history' ? 'true' : 'false' }}"
                        wire:click="setTab('status_history')"
                        class="pb-3.5 text-sm font-semibold {{ $activeTab === 'status_history' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Stage Trail ({{ $statusHistories->count() }})
                </button>
                <button type="button" role="tab" id="tab-msg"
                        aria-selected="{{ $activeTab === 'messages' ? 'true' : 'false' }}"
                        wire:click="setTab('messages')"
                        class="pb-3.5 text-sm font-semibold {{ $activeTab === 'messages' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    SMS / WhatsApp Logs ({{ $messageLogs->count() }})
                </button>
            </div>
        </div>

        <!-- Communications Panel -->
        <div role="tabpanel" aria-labelledby="tab-comm" @if($activeTab !== 'communications') hidden @endif>
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                @forelse($communications as $comm)
                    <div class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-lg bg-indigo-500/15 px-2.5 py-0.5 text-xs font-bold uppercase text-indigo-500">
                                    {{ $comm->channel }}
                                </span>
                                <span class="text-xs text-gray-400 uppercase">{{ $comm->direction }}</span>
                                @if($comm->outcome)
                                    <span class="rounded-md bg-gray-100 dark:bg-gray-800 px-2 py-0.5 text-xs text-gray-600 dark:text-gray-300">
                                        {{ str_replace('_', ' ', ucfirst($comm->outcome)) }}
                                    </span>
                                @endif
                                @if($comm->duration_seconds)
                                    <span class="text-xs font-mono text-gray-400">⏱ {{ gmdate('i:s', $comm->duration_seconds) }}</span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-800 dark:text-gray-200 pt-1">{{ $comm->summary }}</p>
                            <p class="text-[11px] text-gray-400">
                                By {{ $comm->user?->name ?? 'System' }} • {{ $comm->communicated_at->format('d M Y, h:i A') }}
                            </p>
                        </div>

                        @if($comm->response_rating !== null)
                            <div class="shrink-0 text-end">
                                <span class="inline-flex items-center gap-1 rounded-xl px-3 py-1.5 font-mono text-xs font-bold {{ $comm->response_rating >= 7 ? 'bg-emerald-500/15 text-emerald-500' : ($comm->response_rating >= 4 ? 'bg-amber-500/15 text-amber-500' : 'bg-rose-500/15 text-rose-500') }}">
                                    Rating: {{ $comm->response_rating }}/9
                                </span>
                                <span class="block text-[10px] text-gray-400 mt-0.5">
                                    {{ \App\Models\Communication::ratingLabel($comm->response_rating) }}
                                </span>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-gray-500">No interactions recorded yet. Click <strong>+ Log Interaction</strong> above.</p>
                @endforelse
            </div>
        </div>

        <!-- Follow-ups Panel -->
        <div role="tabpanel" aria-labelledby="tab-fu" @if($activeTab !== 'follow_ups') hidden @endif>
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-3">
                @forelse($followUps as $fu)
                    <div class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-lg bg-amber-500/15 px-2.5 py-0.5 text-xs font-bold uppercase text-amber-500">{{ $fu->channel }}</span>
                                <span class="font-semibold text-sm text-gray-900 dark:text-white">{{ $fu->purpose }}</span>
                                <span class="rounded-md px-2 py-0.5 text-[11px] font-bold uppercase {{ $fu->status === 'done' ? 'bg-emerald-500/15 text-emerald-500' : ($fu->due_at->isPast() && $fu->status === 'pending' ? 'bg-rose-500/15 text-rose-500' : 'bg-sky-500/15 text-sky-400') }}">
                                    {{ $fu->status === 'pending' && $fu->due_at->isPast() ? 'overdue' : $fu->status }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                Due: {{ $fu->due_at->format('d M Y, h:i A') }} • Assignee: {{ $fu->assignee?->name ?? '—' }}
                                @if($fu->remarks) • {{ $fu->remarks }} @endif
                            </p>
                        </div>
                        @if($fu->status === 'pending')
                            <button type="button" wire:click="completeFollowUpQuick({{ $fu->id }})"
                                    class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-1.5 text-xs font-semibold text-white">
                                ✓ Mark Done
                            </button>
                        @endif
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-gray-500">No follow-ups scheduled for this client.</p>
                @endforelse
            </div>
        </div>

        <!-- Stage Trail Panel -->
        <div role="tabpanel" aria-labelledby="tab-sh" @if($activeTab !== 'status_history') hidden @endif>
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-3">
                @forelse($statusHistories as $sh)
                    <div class="flex items-center justify-between rounded-2xl border border-gray-200 dark:border-gray-800 p-3.5 text-xs">
                        <div>
                            <span class="font-semibold text-gray-500">{{ $sh->fromStatus?->name ?? 'Initial' }}</span>
                            <span class="mx-2 text-gray-400">→</span>
                            <span class="font-bold text-indigo-500">{{ $sh->toStatus?->name ?? 'Updated' }}</span>
                            @if($sh->remark)
                                <span class="ms-2 text-gray-500">({{ $sh->remark }})</span>
                            @endif
                        </div>
                        <span class="text-gray-400">{{ $sh->changer?->name ?? 'System' }} • {{ $sh->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-gray-500">No stage transitions logged yet.</p>
                @endforelse
            </div>
        </div>

        <!-- SMS / WhatsApp Message Logs Panel -->
        <div role="tabpanel" aria-labelledby="tab-msg" @if($activeTab !== 'messages') hidden @endif>
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-3">
                @forelse($messageLogs as $ml)
                    <div class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="uppercase font-bold text-indigo-500">{{ $ml->channel }}</span>
                                <span class="font-mono text-gray-500">To: {{ $ml->to }}</span>
                                <span class="rounded-md px-2 py-0.5 font-bold uppercase {{ in_array($ml->status, ['sent', 'delivered', 'read']) ? 'bg-emerald-500/15 text-emerald-500' : ($ml->status === 'failed' ? 'bg-rose-500/15 text-rose-500' : 'bg-amber-500/15 text-amber-500') }}">
                                    {{ $ml->status }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-800 dark:text-gray-200">{{ $ml->body }}</p>
                        </div>
                        <span class="text-gray-400 shrink-0">{{ $ml->created_at->format('d M Y, h:i A') }}</span>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-gray-500">No SMS or WhatsApp dispatches logged yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Modal: Log Communication & 0-9 Response Rating -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showCommModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showCommModal = false"
            aria-labelledby="comm-dialog-title"
            class="w-full max-w-2xl rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveCommunication" class="p-6 sm:p-7 space-y-5 max-h-[88vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-4">
                <h1 id="comm-dialog-title" class="text-lg font-bold">Record Communication &amp; Rate Response (0–9)</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="commChannel" value="Channel *" />
                    <select wire:model="commChannel" id="commChannel" name="channel"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="call">Phone Call</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                        <option value="meeting">Meeting</option>
                        <option value="visit">Site / Office Visit</option>
                        <option value="email">Email</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="commDirection" value="Direction *" />
                    <select wire:model="commDirection" id="commDirection" name="direction"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="outbound">Outbound (We contacted)</option>
                        <option value="inbound">Inbound (Client contacted)</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="commOutcome" value="Outcome" />
                    <select wire:model="commOutcome" id="commOutcome" name="outcome"
                            class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="connected">Connected / Discussed</option>
                        <option value="interested">Positive / Interested</option>
                        <option value="callback_requested">Asked to Call Back</option>
                        <option value="busy">Busy</option>
                        <option value="no_answer">No Answer / Ringing</option>
                        <option value="switched_off">Switched Off</option>
                        <option value="not_interested">Not Interested</option>
                        <option value="wrong_number">Wrong Number</option>
                        <option value="converted">Deal Closed / Converted</option>
                    </select>
                </div>
            </div>

            <!-- Interactive 0-9 Response Rating Bar -->
            <fieldset class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-4 border border-gray-200 dark:border-gray-800">
                <legend class="px-2 text-xs font-bold uppercase tracking-wider text-indigo-500">
                    Client Response Rating (0–9)
                </legend>
                <div class="grid grid-cols-5 sm:grid-cols-10 gap-1.5 pt-1">
                    @for($r = 0; $r <= 9; $r++)
                        <button type="button"
                                wire:click="$set('commRating', {{ $r }})"
                                aria-pressed="{{ $commRating === $r ? 'true' : 'false' }}"
                                class="h-10 rounded-xl font-mono text-sm font-bold border transition {{ $commRating === $r ? 'bg-indigo-600 text-white border-indigo-500 scale-105 shadow' : 'bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:border-indigo-400' }}">
                            {{ $r }}
                        </button>
                    @endfor
                </div>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                    Selected: <strong class="text-indigo-500">{{ $commRating !== null ? $commRating . '/9 — ' . \App\Models\Communication::ratingLabel($commRating) : 'Unrated' }}</strong>
                    (0 = No response, 1–3 = Not interested, 4–6 = Neutral, 7–8 = Interested, 9 = Ready to buy)
                </p>
            </fieldset>

            <div>
                <x-input-label for="commSummary" value="Discussion Summary / Remarks *" />
                <textarea wire:model="commSummary" id="commSummary" name="summary" rows="3" required autofocus
                          placeholder="What did the client say? Any pricing, requirement, or objection?"
                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900/80 text-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                <x-input-error :messages="$errors->get('commSummary')" class="mt-1" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="commDateTime" value="Interaction Date & Time *" />
                    <x-text-input wire:model="commDateTime" id="commDateTime" name="communicated_at" type="datetime-local" class="mt-1 block w-full text-sm" required />
                </div>
                <div>
                    <x-input-label for="commDuration" value="Call Duration (Seconds, optional)" />
                    <x-text-input wire:model="commDuration" id="commDuration" name="duration_seconds" type="text" inputmode="numeric" class="mt-1 block w-full text-sm" placeholder="e.g. 120" />
                </div>
            </div>

            <!-- Inline Follow-up Scheduler -->
            <div class="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="scheduleNextFollowUp" class="inline-flex items-center gap-2 cursor-pointer font-semibold text-sm text-amber-600 dark:text-amber-400">
                        <input type="checkbox" wire:model.live="scheduleNextFollowUp" id="scheduleNextFollowUp" name="schedule_next" class="rounded text-amber-500" />
                        <span>Schedule Next Follow-up</span>
                    </label>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" wire:click="applyQuickFollowUpOffset('2h')" class="rounded-lg bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-500 hover:bg-amber-500/25">+2 Hrs</button>
                        <button type="button" wire:click="applyQuickFollowUpOffset('tomorrow')" class="rounded-lg bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-500 hover:bg-amber-500/25">Tomorrow</button>
                        <button type="button" wire:click="applyQuickFollowUpOffset('3d')" class="rounded-lg bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-500 hover:bg-amber-500/25">+3 Days</button>
                        <button type="button" wire:click="applyQuickFollowUpOffset('7d')" class="rounded-lg bg-amber-500/15 px-2.5 py-1 text-[11px] font-bold text-amber-500 hover:bg-amber-500/25">+1 Week</button>
                    </div>
                </div>

                @if($scheduleNextFollowUp)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                        <div>
                            <x-input-label for="nextFollowUpAt" value="Due Date & Time" />
                            <x-text-input wire:model="nextFollowUpAt" id="nextFollowUpAt" name="next_follow_up_at" type="datetime-local" class="mt-1 block w-full text-xs" />
                        </div>
                        <div>
                            <x-input-label for="nextFollowUpChannel" value="Channel" />
                            <select wire:model="nextFollowUpChannel" id="nextFollowUpChannel" name="next_channel"
                                    class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs">
                                <option value="call">Call</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="sms">SMS</option>
                                <option value="meeting">Meeting</option>
                                <option value="visit">Visit</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label for="nextFollowUpPurpose" value="Purpose" />
                            <x-text-input wire:model="nextFollowUpPurpose" id="nextFollowUpPurpose" name="next_purpose" type="text" class="mt-1 block w-full text-xs" />
                        </div>
                    </div>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2.5 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    Save &amp; Recalculate Score
                </button>
            </div>
        </form>
    </dialog>

    <!-- Modal: Schedule Follow-up -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showFollowUpModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showFollowUpModal = false"
            aria-labelledby="fu-dialog-title"
            class="w-full max-w-lg rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveFollowUp" class="p-6 sm:p-7 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="fu-dialog-title" class="text-lg font-bold">Schedule Follow-up</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="fuDueAt" value="Due Date & Time *" />
                    <x-text-input wire:model="fuDueAt" id="fuDueAt" name="due_at" type="datetime-local" class="mt-1 block w-full text-sm" required />
                </div>
                <div>
                    <x-input-label for="fuChannel" value="Action Channel *" />
                    <select wire:model="fuChannel" id="fuChannel" name="channel" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="call">Phone Call</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                        <option value="meeting">Meeting</option>
                        <option value="visit">Visit</option>
                        <option value="email">Email</option>
                    </select>
                </div>
            </div>

            <div>
                <x-input-label for="fuPurpose" value="Follow-up Purpose *" />
                <x-text-input wire:model="fuPurpose" id="fuPurpose" name="purpose" type="text" class="mt-1 block w-full" placeholder="e.g. Confirm quotation approval" required autofocus />
            </div>

            <div>
                <x-input-label for="fuRemarks" value="Notes / Preparation" />
                <textarea wire:model="fuRemarks" id="fuRemarks" name="remarks" rows="2" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm"></textarea>
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Schedule</button>
            </div>
        </form>
    </dialog>

    <!-- Modal: Change Pipeline Status -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showStatusModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showStatusModal = false"
            aria-labelledby="stage-dialog-title"
            class="w-full max-w-md rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="updateStatus" class="p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="stage-dialog-title" class="text-lg font-bold">Change Pipeline Stage</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div>
                <x-input-label for="newStatusId" value="Select New Stage *" />
                <select wire:model="newStatusId" id="newStatusId" name="status_id" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                    @foreach($statuses as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-input-label for="statusRemark" value="Transition Remark" />
                <x-text-input wire:model="statusRemark" id="statusRemark" name="remark" type="text" class="mt-1 block w-full" placeholder="Reason for stage change..." />
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Update Stage</button>
            </div>
        </form>
    </dialog>

    <!-- Modal: Send SMS / WhatsApp Message -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showMessageModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showMessageModal = false"
            aria-labelledby="msg-dialog-title"
            class="w-full max-w-lg rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="sendDirectMessage" class="p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="msg-dialog-title" class="text-lg font-bold">Send SMS / WhatsApp to {{ $client->name }}</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="msgChannel" value="Channel *" />
                    <select wire:model.live="msgChannel" id="msgChannel" name="channel" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="msgTemplateId" value="Load Template (Optional)" />
                    <select wire:model.live="msgTemplateId" id="msgTemplateId" name="template_id" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="">Custom message...</option>
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <x-input-label for="msgBody" value="Message Content *" />
                <textarea wire:model.live="msgBody" id="msgBody" name="body" rows="4" required
                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm"></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-gray-200 dark:border-gray-800">
                @if($msgChannel === 'whatsapp')
                    <a href="https://wa.me/{{ $client->whatsapp_phone }}?text={{ urlencode($msgBody) }}" target="_blank" rel="noopener"
                       class="text-xs font-semibold text-emerald-500 hover:underline">
                        Open pre-filled in WhatsApp App ↗
                    </a>
                @else
                    <a href="sms:{{ $client->mobile }}?body={{ rawurlencode($msgBody) }}"
                       class="text-xs font-semibold text-indigo-400 hover:underline">
                        Open in Phone SMS App ↗
                    </a>
                @endif

                <div class="flex items-center gap-2">
                    <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                    <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Send via API &amp; Log</button>
                </div>
            </div>
        </form>
    </dialog>
</div>
