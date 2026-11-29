<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        Follow-ups &amp; Scheduled Call Tasks
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Track due actions, overdue callbacks, upcoming visits, and monthly calendar schedule.
                    </p>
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

        <!-- Tabs & Filters -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-3">
            <div role="tablist" aria-label="Follow-up views" class="flex items-center gap-4 overflow-x-auto min-w-max">
                <button type="button" role="tab" aria-selected="{{ $tab === 'today' ? 'true' : 'false' }}" wire:click="setTab('today')"
                        class="pb-2.5 text-sm font-semibold {{ $tab === 'today' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Today ({{ $counts['today'] }})
                </button>
                <button type="button" role="tab" aria-selected="{{ $tab === 'overdue' ? 'true' : 'false' }}" wire:click="setTab('overdue')"
                        class="pb-2.5 text-sm font-semibold {{ $tab === 'overdue' ? 'text-rose-500' : 'text-gray-500 dark:text-gray-400' }}">
                    Overdue ({{ $counts['overdue'] }})
                </button>
                <button type="button" role="tab" aria-selected="{{ $tab === 'upcoming' ? 'true' : 'false' }}" wire:click="setTab('upcoming')"
                        class="pb-2.5 text-sm font-semibold {{ $tab === 'upcoming' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Upcoming ({{ $counts['upcoming'] }})
                </button>
                <button type="button" role="tab" aria-selected="{{ $tab === 'completed' ? 'true' : 'false' }}" wire:click="setTab('completed')"
                        class="pb-2.5 text-sm font-semibold {{ $tab === 'completed' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Completed ({{ $counts['completed'] }})
                </button>
                <button type="button" role="tab" aria-selected="{{ $tab === 'calendar' ? 'true' : 'false' }}" wire:click="setTab('calendar')"
                        class="pb-2.5 text-sm font-semibold {{ $tab === 'calendar' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    📅 Calendar View
                </button>
            </div>

            <search class="flex flex-wrap items-center gap-2.5">
                <select wire:model.live="filterChannel" aria-label="Filter by channel"
                        class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs py-2">
                    <option value="">All Channels</option>
                    <option value="call">Calls</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="sms">SMS</option>
                    <option value="meeting">Meetings</option>
                    <option value="visit">Visits</option>
                </select>

                @if(auth()->user()->canViewAllClients())
                    <select wire:model.live="filterAssignee" aria-label="Filter by assignee"
                            class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs py-2">
                        <option value="">All Staff</option>
                        @foreach($staff as $member)
                            <option value="{{ $member->id }}">{{ $member->name }}</option>
                        @endforeach
                    </select>
                @endif
            </search>
        </div>

        @if($tab === 'calendar')
            <!-- Monthly Calendar View -->
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 sm:p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <button type="button" wire:click="changeMonth(-1)" class="rounded-xl border border-gray-200 dark:border-gray-800 px-3 py-1.5 text-xs font-semibold">← Prev</button>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $monthTitle }}</h3>
                    <button type="button" wire:click="changeMonth(1)" class="rounded-xl border border-gray-200 dark:border-gray-800 px-3 py-1.5 text-xs font-semibold">Next →</button>
                </div>

                <div class="grid grid-cols-7 gap-2 text-center text-[11px] font-bold uppercase text-gray-400">
                    <div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div><div>Sun</div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-7 gap-2">
                    @foreach($calendarDays as $day)
                        <div class="min-h-28 rounded-2xl border p-2.5 flex flex-col gap-1 {{ $day['is_today'] ? 'border-indigo-500 bg-indigo-500/5' : ($day['in_month'] ? 'border-gray-200 dark:border-gray-800' : 'border-gray-100 dark:border-gray-900 opacity-45') }}">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span>{{ $day['date']->format('j M') }}</span>
                                @if($day['items']->count() > 0)
                                    <span class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] text-white">{{ $day['items']->count() }}</span>
                                @endif
                            </div>
                            <div class="space-y-1 overflow-y-auto max-h-24">
                                @foreach($day['items'] as $item)
                                    <a href="{{ route('clients.show', $item->client_id) }}" wire:navigate
                                       class="block truncate rounded-lg px-2 py-1 text-[11px] font-medium {{ $item->status === 'done' ? 'bg-emerald-500/15 text-emerald-500 line-through' : ($item->due_at->isPast() ? 'bg-rose-500/15 text-rose-500' : 'bg-amber-500/15 text-amber-500') }}">
                                        {{ $item->due_at->format('H:i') }} {{ $item->client?->name }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <!-- Follow-ups Table -->
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4 sm:p-6 shadow-sm">
                <div tabindex="0" role="region" aria-label="Follow-ups list" class="table-wrapper">
                    <table class="w-full text-left text-sm responsive-stack-table">
                        <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-3.5 px-4 rounded-s-xl">Client</th>
                                <th class="py-3.5 px-4">Due Time</th>
                                <th class="py-3.5 px-4">Channel &amp; Purpose</th>
                                <th class="py-3.5 px-4">Score</th>
                                <th class="py-3.5 px-4">Assignee</th>
                                <th class="py-3.5 px-4 text-end rounded-e-xl">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse($followUps as $fu)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                    <th scope="row" class="py-3.5 px-4">
                                        @if($fu->client)
                                            <a href="{{ route('clients.show', $fu->client_id) }}" wire:navigate class="font-bold text-gray-900 dark:text-white hover:text-indigo-500">
                                                {{ $fu->client->name }}
                                            </a>
                                            <div class="flex items-center gap-2 mt-0.5 text-xs text-gray-500">
                                                <a href="tel:{{ $fu->client->mobile }}" class="font-mono hover:text-indigo-500">{{ $fu->client->mobile }}</a>
                                                <a href="https://wa.me/{{ $fu->client->whatsapp_phone }}" target="_blank" rel="noopener" class="text-emerald-500 font-bold">WA ↗</a>
                                            </div>
                                        @else
                                            <span class="text-gray-400">Deleted Client</span>
                                        @endif
                                    </th>

                                    <td data-label="Due Time" class="py-3.5 px-4 text-xs">
                                        <span class="font-semibold {{ $fu->status === 'pending' && $fu->due_at->isPast() ? 'text-rose-500 font-bold' : 'text-gray-800 dark:text-gray-200' }}">
                                            {{ $fu->due_at->format('d M Y, h:i A') }}
                                        </span>
                                        <span class="block text-[11px] text-gray-400">{{ $fu->due_at->diffForHumans() }}</span>
                                    </td>

                                    <td data-label="Purpose" class="py-3.5 px-4">
                                        <span class="rounded-lg bg-indigo-500/15 px-2 py-0.5 text-[11px] font-bold uppercase text-indigo-500 me-1.5">{{ $fu->channel }}</span>
                                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $fu->purpose }}</span>
                                        @if($fu->remarks)
                                            <span class="block text-xs text-gray-500 mt-0.5">{{ $fu->remarks }}</span>
                                        @endif
                                    </td>

                                    <td data-label="Score" class="py-3.5 px-4">
                                        @if($fu->client)
                                            <span class="rounded-lg bg-gray-100 dark:bg-gray-800 px-2.5 py-1 font-mono text-xs font-bold">
                                                {{ $fu->client->interest_rating }}/9 • {{ $fu->client->conversion_band }}
                                            </span>
                                        @endif
                                    </td>

                                    <td data-label="Assignee" class="py-3.5 px-4 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $fu->assignee?->name ?? '—' }}
                                    </td>

                                    <td data-label="Actions" class="py-3.5 px-4 text-end">
                                        @if($fu->status === 'pending')
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                <button type="button" wire:click="openCompleteModal({{ $fu->id }})"
                                                        class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white">
                                                    ✓ Complete &amp; Rate
                                                </button>
                                                <button type="button" wire:click="openRescheduleModal({{ $fu->id }})"
                                                        class="rounded-xl border border-gray-300 dark:border-gray-700 px-2.5 py-1.5 text-xs font-semibold">
                                                    Reschedule
                                                </button>
                                                <button type="button" wire:click="markMissed({{ $fu->id }})"
                                                        class="rounded-xl px-2 py-1.5 text-xs font-semibold text-rose-500 hover:bg-rose-500/10">
                                                    Missed
                                                </button>
                                            </div>
                                        @else
                                            <span class="rounded-lg bg-emerald-500/15 px-2.5 py-1 text-xs font-bold text-emerald-500 uppercase">{{ $fu->status }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-sm text-gray-500">
                                        No follow-ups in this bucket.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $followUps->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Modal: Complete Follow-up & Rate 0-9 -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showCompleteModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showCompleteModal = false"
            aria-labelledby="complete-fu-title"
            class="w-full max-w-xl rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="submitCompletion" class="p-6 sm:p-7 space-y-5">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="complete-fu-title" class="text-lg font-bold">Complete Follow-up — {{ $completeClientName }}</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div>
                <x-input-label for="completeOutcome" value="Call / Interaction Outcome" />
                <select wire:model="completeOutcome" id="completeOutcome" name="outcome" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                    <option value="connected">Connected / Discussed</option>
                    <option value="interested">Interested</option>
                    <option value="callback_requested">Callback Requested</option>
                    <option value="busy">Busy</option>
                    <option value="no_answer">No Answer</option>
                    <option value="not_interested">Not Interested</option>
                    <option value="converted">Converted / Closed</option>
                </select>
            </div>

            <fieldset class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-4 border border-gray-200 dark:border-gray-800">
                <legend class="px-2 text-xs font-bold uppercase text-indigo-500">Response Rating (0–9)</legend>
                <div class="grid grid-cols-5 sm:grid-cols-10 gap-1.5 pt-1">
                    @for($r = 0; $r <= 9; $r++)
                        <button type="button" wire:click="$set('completeRating', {{ $r }})"
                                class="h-9 rounded-xl font-mono text-xs font-bold border {{ $completeRating === $r ? 'bg-indigo-600 text-white border-indigo-500' : 'bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-700' }}">
                            {{ $r }}
                        </button>
                    @endfor
                </div>
            </fieldset>

            <div>
                <x-input-label for="completeSummary" value="Outcome Summary *" />
                <textarea wire:model="completeSummary" id="completeSummary" name="summary" rows="3" required autofocus
                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm"></textarea>
            </div>

            <div class="space-y-2">
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-amber-500">
                    <input type="checkbox" wire:model.live="chainNextFollowUp" name="chain_next" class="rounded text-amber-500" />
                    <span>Schedule another follow-up after this</span>
                </label>
                @if($chainNextFollowUp)
                    <x-text-input wire:model="chainNextDueAt" name="next_due_at" type="datetime-local" class="block w-full text-sm" />
                @endif
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-5 py-2 text-xs font-semibold text-white">Save &amp; Complete</button>
            </div>
        </form>
    </dialog>

    <!-- Modal: Reschedule Follow-up -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showRescheduleModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showRescheduleModal = false"
            aria-labelledby="reschedule-fu-title"
            class="w-full max-w-md rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="submitReschedule" class="p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="reschedule-fu-title" class="text-lg font-bold">Reschedule Follow-up</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div>
                <x-input-label for="rescheduleDueAt" value="New Date & Time *" />
                <x-text-input wire:model="rescheduleDueAt" id="rescheduleDueAt" name="due_at" type="datetime-local" class="mt-1 block w-full text-sm" required autofocus />
            </div>

            <div>
                <x-input-label for="rescheduleRemarks" value="Reason / Note" />
                <x-text-input wire:model="rescheduleRemarks" id="rescheduleRemarks" name="remarks" type="text" class="mt-1 block w-full text-sm" placeholder="e.g. Client asked to call tomorrow" />
            </div>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Reschedule</button>
            </div>
        </form>
    </dialog>
</div>
