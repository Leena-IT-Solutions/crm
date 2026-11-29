<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        SMS &amp; WhatsApp Templates &amp; Delivery Logs
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Reusable message templates with dynamic placeholders (<code>{name}</code>, <code>{company}</code>), bulk dispatch, and webhook delivery tracking.
                    </p>
                </div>

                <button type="button" wire:click="openCreate"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    <span>+ New Template</span>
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

        <div class="border-b border-gray-200 dark:border-gray-800">
            <div role="tablist" aria-label="Messaging tabs" class="flex items-center gap-6">
                <button type="button" role="tab" aria-selected="{{ $tab === 'templates' ? 'true' : 'false' }}" wire:click="setTab('templates')"
                        class="pb-3 text-sm font-semibold {{ $tab === 'templates' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Message Templates ({{ $templates->count() }})
                </button>
                <button type="button" role="tab" aria-selected="{{ $tab === 'logs' ? 'true' : 'false' }}" wire:click="setTab('logs')"
                        class="pb-3 text-sm font-semibold {{ $tab === 'logs' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Delivery Logs
                </button>
            </div>
        </div>

        @if($tab === 'templates')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @forelse($templates as $tpl)
                    <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm flex flex-col justify-between space-y-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="rounded-lg px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $tpl->channel === 'whatsapp' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-sky-500/15 text-sky-400' }}">
                                        {{ $tpl->channel }}
                                    </span>
                                    <h3 class="mt-2 font-bold text-base text-gray-900 dark:text-white">{{ $tpl->name }}</h3>
                                </div>
                                @if($tpl->provider_template_id)
                                    <span class="font-mono text-[11px] text-gray-400">ID: {{ $tpl->provider_template_id }}</span>
                                @endif
                            </div>

                            <p class="rounded-2xl bg-gray-50 dark:bg-gray-800/70 p-3.5 text-xs leading-relaxed text-gray-700 dark:text-gray-300 border border-gray-200/70 dark:border-gray-700/60">
                                {{ $tpl->body }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
                            <button type="button" wire:click="openBulkSend({{ $tpl->id }})"
                                    class="rounded-xl bg-indigo-500/15 hover:bg-indigo-500/25 px-3.5 py-1.5 text-xs font-bold text-indigo-500">
                                🚀 Bulk Send Now
                            </button>

                            <div class="space-x-2">
                                <button type="button" wire:click="openEdit({{ $tpl->id }})" class="text-xs font-semibold text-gray-500 hover:text-indigo-500">Edit</button>
                                <button type="button" wire:click="deleteTemplate({{ $tpl->id }})" wire:confirm="Delete template '{{ $tpl->name }}'?" class="text-xs font-semibold text-rose-500 hover:underline">Delete</button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No templates found.</p>
                @endforelse
            </div>
        @else
            <div class="space-y-4">
                <search class="flex flex-wrap gap-3">
                    <select wire:model.live="logChannel" aria-label="Filter channel" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs py-2">
                        <option value="">All Channels</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                    </select>
                    <select wire:model.live="logStatus" aria-label="Filter delivery status" class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs py-2">
                        <option value="">All Statuses</option>
                        <option value="sent">Sent</option>
                        <option value="delivered">Delivered</option>
                        <option value="read">Read</option>
                        <option value="failed">Failed</option>
                    </select>
                </search>

                <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4 sm:p-6 shadow-sm">
                    <div tabindex="0" role="region" aria-label="Message delivery logs" class="table-wrapper">
                        <table class="w-full text-left text-sm responsive-stack-table">
                            <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <tr>
                                    <th class="py-3.5 px-4 rounded-s-xl">Recipient</th>
                                    <th class="py-3.5 px-4">Channel</th>
                                    <th class="py-3.5 px-4">Message</th>
                                    <th class="py-3.5 px-4">Delivery Status</th>
                                    <th class="py-3.5 px-4 text-end rounded-e-xl">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                @forelse($logs as $log)
                                    <tr>
                                        <th scope="row" class="py-3.5 px-4">
                                            @if($log->client)
                                                <a href="{{ route('clients.show', $log->client_id) }}" wire:navigate class="font-bold text-gray-900 dark:text-white hover:text-indigo-500">{{ $log->client->name }}</a>
                                            @endif
                                            <span class="block font-mono text-xs text-gray-400">{{ $log->to }}</span>
                                        </th>
                                        <td data-label="Channel" class="py-3.5 px-4 text-xs uppercase font-bold text-indigo-500">{{ $log->channel }}</td>
                                        <td data-label="Message" class="py-3.5 px-4 text-xs text-gray-700 dark:text-gray-300 max-w-md">{{ $log->body }}</td>
                                        <td data-label="Status" class="py-3.5 px-4">
                                            <span class="rounded-lg px-2.5 py-1 text-xs font-bold uppercase {{ in_array($log->status, ['sent', 'delivered', 'read']) ? 'bg-emerald-500/15 text-emerald-500' : 'bg-rose-500/15 text-rose-500' }}">
                                                {{ $log->status }}
                                            </span>
                                            @if($log->error_message)
                                                <span class="block text-[11px] text-rose-400 mt-0.5">{{ $log->error_message }}</span>
                                            @endif
                                        </td>
                                        <td data-label="Timestamp" class="py-3.5 px-4 text-end text-xs text-gray-500">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-10 text-center text-sm text-gray-500">No messages dispatched yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $logs->links() }}</div>
                </div>
            </div>
        @endif
    </div>

    <!-- Modal: Create / Edit Template -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showTemplateModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showTemplateModal = false"
            aria-labelledby="tpl-dialog-title"
            class="w-full max-w-xl rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveTemplate" class="p-6 sm:p-7 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="tpl-dialog-title" class="text-lg font-bold">{{ $editingId ? 'Edit Template' : 'Create Message Template' }}</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <x-input-label for="tplName" value="Template Name *" />
                    <x-text-input wire:model="tplName" id="tplName" name="name" type="text" class="mt-1 block w-full" required autofocus />
                </div>
                <div>
                    <x-input-label for="tplChannel" value="Channel *" />
                    <select wire:model="tplChannel" id="tplChannel" name="channel" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                    </select>
                </div>
            </div>

            <div>
                <x-input-label for="tplProviderId" value="DLT Template ID (SMS) / Meta Template Name (WhatsApp)" />
                <x-text-input wire:model="tplProviderId" id="tplProviderId" name="provider_template_id" type="text"
                              autocorrect="off" autocapitalize="none" spellcheck="false"
                              placeholder="Optional approved template identifier" class="mt-1 block w-full font-mono text-xs" />
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <x-input-label for="tplBody" value="Message Body *" />
                    <div class="flex flex-wrap gap-1">
                        @foreach(['name', 'company', 'mobile', 'city', 'executive'] as $v)
                            <button type="button" wire:click="appendPlaceholder('{{ $v }}')"
                                    class="rounded-md bg-indigo-500/15 px-2 py-0.5 font-mono text-[11px] font-semibold text-indigo-500 hover:bg-indigo-500/25">
                                +{<?= $v ?>}
                            </button>
                        @endforeach
                    </div>
                </div>
                <textarea wire:model.live="tplBody" id="tplBody" name="body" rows="4" required
                          class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm"></textarea>
            </div>

            <div class="rounded-2xl bg-emerald-500/5 border border-emerald-500/20 p-3.5 text-xs">
                <span class="font-bold uppercase text-[10px] text-emerald-500 block mb-1">Live Rendered Preview</span>
                <p class="text-gray-700 dark:text-gray-200">{{ $samplePreview }}</p>
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Save Template</button>
            </div>
        </form>
    </dialog>

    <!-- Modal: Instant Bulk Send -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showBulkModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showBulkModal = false"
            aria-labelledby="bulk-send-title"
            class="w-full max-w-lg rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="executeBulkSend" class="p-6 sm:p-7 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="bulk-send-title" class="text-lg font-bold">Bulk Send Message</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <fieldset class="space-y-2">
                <legend class="text-xs font-bold uppercase text-gray-400">Filter Categories (Leave empty for all)</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($categories as $cat)
                        <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                            <input type="checkbox" wire:model.live="bulkCategories" value="{{ $cat->id }}" class="rounded text-indigo-600" />
                            <span>{{ $cat->name }}</span>
                        </label>
                    @endforeach
                </div>
                @if(count($bulkCategories) > 1)
                    <div class="flex items-center gap-3 pt-1 text-xs">
                        <label class="inline-flex items-center gap-1"><input type="radio" wire:model.live="bulkCategoryMatch" value="any" /> Match Any</label>
                        <label class="inline-flex items-center gap-1"><input type="radio" wire:model.live="bulkCategoryMatch" value="all" /> Match All</label>
                    </div>
                @endif
            </fieldset>

            <fieldset class="space-y-2">
                <legend class="text-xs font-bold uppercase text-gray-400">Filter Pipeline Statuses (Leave empty for all)</legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($statuses as $st)
                        <label class="inline-flex items-center gap-2 text-xs cursor-pointer">
                            <input type="checkbox" wire:model.live="bulkStatuses" value="{{ $st->id }}" class="rounded text-indigo-600" />
                            <span>{{ $st->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="rounded-2xl bg-indigo-500/10 border border-indigo-500/30 p-3.5 text-xs font-semibold text-indigo-600 dark:text-indigo-300">
                Audience Preview: <strong>{{ $bulkPreviewCount }}</strong> eligible clients (Do Not Contact automatically excluded).
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Send to {{ $bulkPreviewCount }} Clients</button>
            </div>
        </form>
    </dialog>
</div>
