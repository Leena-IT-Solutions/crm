<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div>
                <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                    Global Communication Log
                </h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Complete audit log of calls, WhatsApp messages, SMS, meetings, and client 0–9 response ratings.
                </p>
            </div>
        </div>
    </header>

    <div class="py-6 px-4 sm:px-6 lg:px-8 space-y-5">
        <search class="block rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2">
                    <label for="comm-search" class="block text-xs font-semibold text-gray-500 mb-1">Search Client or Summary</label>
                    <x-text-input wire:model.live.debounce.300ms="search" id="comm-search" name="search" type="search"
                                  autocorrect="off" autocapitalize="none" spellcheck="false"
                                  placeholder="Client name, mobile, or note..." class="block w-full text-sm" />
                </div>
                <div>
                    <label for="comm-channel" class="block text-xs font-semibold text-gray-500 mb-1">Channel</label>
                    <select wire:model.live="channel" id="comm-channel" name="channel" class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="">All Channels</option>
                        <option value="call">Phone Call</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="sms">SMS</option>
                        <option value="meeting">Meeting</option>
                        <option value="visit">Visit</option>
                        <option value="email">Email</option>
                    </select>
                </div>
                <div>
                    <label for="comm-rating" class="block text-xs font-semibold text-gray-500 mb-1">Minimum Rating</label>
                    <select wire:model.live="minRating" id="comm-rating" name="min_rating" class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="">Any Rating</option>
                        @for($r = 0; $r <= 9; $r++)
                            <option value="{{ $r }}">{{ $r }}+ ({{ \App\Models\Communication::ratingLabel($r) }})</option>
                        @endfor
                    </select>
                </div>
                @if(auth()->user()->canViewAllClients())
                    <div>
                        <label for="comm-staff" class="block text-xs font-semibold text-gray-500 mb-1">Logged By</label>
                        <select wire:model.live="userId" id="comm-staff" name="user_id" class="block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                            <option value="">All Staff</option>
                            @foreach($staff as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </search>

        <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-4 sm:p-6 shadow-sm">
            <div tabindex="0" role="region" aria-label="Communications history table" class="table-wrapper">
                <table class="w-full text-left text-sm responsive-stack-table">
                    <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="py-3.5 px-4 rounded-s-xl">Client</th>
                            <th class="py-3.5 px-4">Channel</th>
                            <th class="py-3.5 px-4">Summary &amp; Outcome</th>
                            <th class="py-3.5 px-4">Rating (0–9)</th>
                            <th class="py-3.5 px-4">Staff</th>
                            <th class="py-3.5 px-4 text-end rounded-e-xl">When</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse($communications as $comm)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition">
                                <th scope="row" class="py-3.5 px-4">
                                    @if($comm->client)
                                        <a href="{{ route('clients.show', $comm->client_id) }}" wire:navigate class="font-bold text-gray-900 dark:text-white hover:text-indigo-500">
                                            {{ $comm->client->name }}
                                        </a>
                                        <span class="block font-mono text-xs text-gray-500">{{ $comm->client->mobile }}</span>
                                    @else
                                        <span class="text-gray-400">Archived Client</span>
                                    @endif
                                </th>
                                <td data-label="Channel" class="py-3.5 px-4">
                                    <span class="rounded-lg bg-indigo-500/15 px-2.5 py-1 text-xs font-bold uppercase text-indigo-500">{{ $comm->channel }}</span>
                                    <span class="block text-[10px] uppercase text-gray-400 mt-0.5">{{ $comm->direction }}</span>
                                </td>
                                <td data-label="Summary" class="py-3.5 px-4 max-w-md">
                                    <p class="text-gray-800 dark:text-gray-200">{{ $comm->summary }}</p>
                                    @if($comm->outcome)
                                        <span class="text-xs text-gray-400">Outcome: {{ str_replace('_', ' ', $comm->outcome) }}</span>
                                    @endif
                                </td>
                                <td data-label="Rating" class="py-3.5 px-4">
                                    @if($comm->response_rating !== null)
                                        <span class="inline-flex rounded-xl px-2.5 py-1 font-mono text-xs font-bold {{ $comm->response_rating >= 7 ? 'bg-emerald-500/15 text-emerald-500' : ($comm->response_rating >= 4 ? 'bg-amber-500/15 text-amber-500' : 'bg-rose-500/15 text-rose-500') }}">
                                            {{ $comm->response_rating }}/9
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">—</span>
                                    @endif
                                </td>
                                <td data-label="Staff" class="py-3.5 px-4 text-xs text-gray-600 dark:text-gray-300">
                                    {{ $comm->user?->name ?? 'System' }}
                                </td>
                                <td data-label="When" class="py-3.5 px-4 text-end text-xs text-gray-500">
                                    {{ $comm->communicated_at->format('d M Y, h:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-sm text-gray-500">No communication entries found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $communications->links() }}
            </div>
        </div>
    </div>
</div>
