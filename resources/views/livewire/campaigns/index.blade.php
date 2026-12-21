<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        Automated Periodic Campaigns (SMS / WhatsApp / Call Tasks)
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Schedule recurring messages or auto-generated call tasks aimed at multi-category segments and rating bands.
                    </p>
                </div>

                <button type="button" wire:click="openCreate"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    <span>+ New Periodic Campaign</span>
                </button>
            </div>
        </div>
    </header>

    <div class="py-6 px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status_banner'))
            <div role="status" class="rounded-2xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-300">
                {{ session('status_banner') }}
            </div>
        @endif

        <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4 sm:p-6 shadow-sm">
            <div tabindex="0" role="region" aria-label="Automated campaigns table" class="table-wrapper">
                <table class="w-full text-left text-sm responsive-stack-table">
                    <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="py-3.5 px-4 rounded-s-xl">Campaign</th>
                            <th class="py-3.5 px-4">Channel &amp; Template</th>
                            <th class="py-3.5 px-4">Cadence</th>
                            <th class="py-3.5 px-4">Audience</th>
                            <th class="py-3.5 px-4">Next Run / Runs</th>
                            <th class="py-3.5 px-4 text-end rounded-e-xl">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse($campaigns as $c)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                <th scope="row" class="py-3.5 px-4">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ $c->name }}</span>
                                    <span class="block text-xs mt-0.5 {{ $c->is_active ? 'text-emerald-500 font-semibold' : 'text-gray-400' }}">
                                        {{ $c->is_active ? '● Active' : '○ Paused / Completed' }}
                                    </span>
                                </th>
                                <td data-label="Channel" class="py-3.5 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-lg bg-indigo-500/15 px-2.5 py-0.5 text-xs font-bold uppercase text-indigo-500">{{ $c->channel }}</span>
                                        @if($c->channel !== 'call')
                                            <span class="rounded-lg px-2 py-0.5 text-[11px] font-bold {{ ($c->delivery_mode ?? 'api') === 'user_phone' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-sky-500/15 text-sky-600 dark:text-sky-400' }}">
                                                {{ ($c->delivery_mode ?? 'api') === 'user_phone' ? '📱 User Phone' : '☁️ Cloud API' }}
                                            </span>
                                        @endif
                                    </div>
                                    <span class="block text-xs text-gray-500 mt-0.5">{{ $c->channel === 'call' ? 'Generates Call Follow-ups' : ($c->template?->name ?? '—') }}</span>
                                    @if($c->pending_phone_batch_at)
                                        <span class="inline-block mt-1 rounded-md bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                            ● Ready on Mobile App
                                        </span>
                                    @endif
                                </td>
                                <td data-label="Cadence" class="py-3.5 px-4 text-xs text-gray-700 dark:text-gray-300">
                                    <strong class="uppercase">{{ $c->frequency === 'every_n_days' ? "Every {$c->interval_days} days" : $c->frequency }}</strong>
                                    <span class="block text-gray-400">At {{ $c->send_time }} IST</span>
                                </td>
                                <td data-label="Audience" class="py-3.5 px-4">
                                    <span class="rounded-xl bg-amber-500/15 px-2.5 py-1 font-mono text-xs font-bold text-amber-500">
                                        {{ $c->audience_count }} clients
                                    </span>
                                </td>
                                <td data-label="Next Run" class="py-3.5 px-4 text-xs text-gray-600 dark:text-gray-300">
                                    <span>{{ $c->next_run_at?->format('d M Y, h:i A') ?? '—' }}</span>
                                    <span class="block text-[11px] text-gray-400">Executed {{ $c->runs_count }}x</span>
                                </td>
                                <td data-label="Actions" class="py-3.5 px-4 text-end">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <button type="button" wire:click="runNow({{ $c->id }}, true)"
                                                class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white">
                                            {{ $c->channel === 'call' ? '▶ Generate Calls' : '☁️ Run via API' }}
                                        </button>
                                        @if($c->channel !== 'call')
                                            <button type="button" wire:click="runNow({{ $c->id }}, false)"
                                                    class="rounded-xl bg-indigo-600/15 hover:bg-indigo-600/25 border border-indigo-500/30 px-2.5 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                                                📱 Queue to Phone
                                            </button>
                                        @endif
                                        <button type="button" wire:click="toggleActive({{ $c->id }})"
                                                class="rounded-xl border border-gray-300 dark:border-gray-700 px-2.5 py-1.5 text-xs font-semibold">
                                            {{ $c->is_active ? 'Pause' : 'Resume' }}
                                        </button>
                                        <button type="button" wire:click="openEdit({{ $c->id }})"
                                                class="rounded-xl px-2.5 py-1.5 text-xs font-semibold text-indigo-500 hover:bg-indigo-500/10">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="deleteCampaign({{ $c->id }})" wire:confirm="Delete campaign '{{ $c->name }}'?"
                                                class="rounded-xl px-2 py-1.5 text-xs font-semibold text-rose-500 hover:bg-rose-500/10">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sm text-gray-500">
                                    No automated campaigns configured yet. Click <strong>+ New Periodic Campaign</strong> to automate SMS, WhatsApp, or Call schedules.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: Campaign Builder -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showModal = false"
            aria-labelledby="campaign-dialog-title"
            class="w-full max-w-2xl rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveCampaign" class="p-6 sm:p-7 space-y-5 max-h-[88vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="campaign-dialog-title" class="text-lg font-bold">{{ $editingId ? 'Edit Periodic Campaign' : 'Create Periodic Campaign' }}</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <x-input-label for="campName" value="Campaign Name *" />
                    <x-text-input wire:model="name" id="campName" name="name" type="text" class="mt-1 block w-full" placeholder="e.g. Weekly Warm School Follow-up" required autofocus />
                </div>
                <div>
                    <x-input-label for="campChannel" value="Action Channel *" />
                    <select wire:model.live="channel" id="campChannel" name="channel" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                        <option value="call">Call Tasks (Follow-ups)</option>
                    </select>
                </div>
            </div>

            @if($channel !== 'call')
                <fieldset class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4 space-y-3">
                    <legend class="px-2 text-xs font-bold uppercase text-indigo-500">Send Via (Delivery Method) *</legend>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label for="mode_api" class="flex items-start gap-2.5 rounded-2xl border p-3 cursor-pointer transition {{ $deliveryMode === 'api' ? 'border-indigo-500 bg-indigo-500/10' : 'border-gray-200 dark:border-gray-800' }}">
                            <input type="radio" wire:model.live="deliveryMode" id="mode_api" name="delivery_mode" value="api" class="mt-0.5 text-indigo-600" />
                            <span class="text-xs">
                                <strong class="block text-gray-900 dark:text-white">☁️ Official Cloud API</strong>
                                <span class="text-gray-500 dark:text-gray-400">100% automatic background dispatch via MSG91 / Fast2SMS or Meta WhatsApp Cloud API.</span>
                            </span>
                        </label>

                        <label for="mode_phone" class="flex items-start gap-2.5 rounded-2xl border p-3 cursor-pointer transition {{ $deliveryMode === 'user_phone' ? 'border-emerald-500 bg-emerald-500/10' : 'border-gray-200 dark:border-gray-800' }}">
                            <input type="radio" wire:model.live="deliveryMode" id="mode_phone" name="delivery_mode" value="user_phone" class="mt-0.5 text-emerald-600" />
                            <span class="text-xs">
                                <strong class="block text-gray-900 dark:text-white">📱 User's Phone (SIM / Personal WhatsApp)</strong>
                                <span class="text-gray-500 dark:text-gray-400">Sends from the user's Android SIM card (auto-SMS) or installed WhatsApp / WhatsApp Business app.</span>
                            </span>
                        </label>
                    </div>

                    @if($deliveryMode === 'user_phone')
                        <div class="pt-2 border-t border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                            <span class="font-semibold text-gray-600 dark:text-gray-300">Who sends from their phone?</span>
                            <div class="flex flex-wrap items-center gap-4">
                                <label for="scope_all" class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" wire:model="senderScope" id="scope_all" name="sender_scope" value="all" class="text-emerald-600" />
                                    <span>Single User (All Matching Clients)</span>
                                </label>
                                <label for="scope_assigned" class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="radio" wire:model="senderScope" id="scope_assigned" name="sender_scope" value="assigned_only" class="text-emerald-600" />
                                    <span>Each Executive (Assigned Clients Only)</span>
                                </label>
                            </div>
                        </div>
                    @endif
                </fieldset>

                <div>
                    <x-input-label for="campTemplate" value="Message Template *" />
                    <select wire:model="templateId" id="campTemplate" name="template_id" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm" required>
                        <option value="">Choose template...</option>
                        @foreach($templates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <!-- Schedule -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <x-input-label for="campFreq" value="Frequency *" />
                    <select wire:model.live="frequency" id="campFreq" name="frequency" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="every_n_days">Every N Days</option>
                        <option value="monthly">Monthly</option>
                        <option value="once">One-Time</option>
                    </select>
                </div>
                @if($frequency === 'every_n_days')
                    <div>
                        <x-input-label for="campInterval" value="Interval (Days)" />
                        <x-text-input wire:model="intervalDays" id="campInterval" name="interval_days" type="text" inputmode="numeric" class="mt-1 block w-full text-sm" />
                    </div>
                @endif
                <div>
                    <x-input-label for="campTime" value="Send Time (IST)" />
                    <x-text-input wire:model="sendTime" id="campTime" name="send_time" type="time" class="mt-1 block w-full text-sm" required />
                </div>
                <div>
                    <x-input-label for="campStart" value="Start Date" />
                    <x-text-input wire:model="startAt" id="campStart" name="start_at" type="date" class="mt-1 block w-full text-sm" required />
                </div>
            </div>

            <!-- Audience Filter Builder -->
            <fieldset class="rounded-2xl border border-gray-200 dark:border-gray-800 p-4 space-y-4">
                <legend class="px-2 text-xs font-bold uppercase text-indigo-500">Target Audience Segmentation</legend>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs font-semibold text-gray-500">Categories (Optional)</span>
                        @if(count($filterCategories) > 1)
                            <div class="flex items-center gap-3 text-xs">
                                <label class="inline-flex items-center gap-1"><input type="radio" wire:model.live="categoryMatch" value="any" /> Match Any</label>
                                <label class="inline-flex items-center gap-1"><input type="radio" wire:model.live="categoryMatch" value="all" /> Match All</label>
                            </div>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach($categories as $cat)
                            <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                <input type="checkbox" wire:model.live="filterCategories" value="{{ $cat->id }}" class="rounded text-indigo-600" />
                                <span>{{ $cat->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <span class="text-xs font-semibold text-gray-500 block mb-1.5">Pipeline Statuses (Optional)</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($statuses as $st)
                            @if($st->segment_type !== 'dnc')
                                <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                                    <input type="checkbox" wire:model.live="filterStatuses" value="{{ $st->id }}" class="rounded text-indigo-600" />
                                    <span>{{ $st->name }}</span>
                                </label>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <x-input-label for="campBand" value="Conversion Band" />
                        <select wire:model.live="conversionBand" id="campBand" name="conversion_band" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs">
                            <option value="">Any Band</option>
                            <option value="hot">Hot (7–9)</option>
                            <option value="warm">Warm (4–6)</option>
                            <option value="cold">Cold (0–3)</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label for="campMinR" value="Min Interest (0–9)" />
                        <select wire:model.live="minRating" id="campMinR" name="min_rating" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs">
                            <option value="">Any</option>
                            @for($r = 0; $r <= 9; $r++)
                                <option value="{{ $r }}">{{ $r }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <x-input-label for="campCity" value="City Filter" />
                        <x-text-input wire:model.live.debounce.300ms="city" id="campCity" name="city" type="text" class="mt-1 block w-full text-xs" placeholder="Any city" />
                    </div>
                </div>
            </fieldset>

            <div class="rounded-2xl bg-indigo-500/10 border border-indigo-500/30 p-3.5 text-xs font-semibold text-indigo-600 dark:text-indigo-300 flex items-center justify-between">
                <span>Live Audience Preview (Opt-out / Do Not Contact excluded):</span>
                <span class="text-base font-extrabold font-mono">{{ $previewCount }} clients</span>
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Save Campaign</button>
            </div>
        </form>
    </dialog>
</div>
