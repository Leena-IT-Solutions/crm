<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        Conversion, Rating &amp; Messaging Reports
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Multi-category conversion breakdown, lead source ROI, 0–9 response distribution, staff output, and delivery stats.
                    </p>
                </div>

                <search>
                    <select wire:model.live="period" aria-label="Report time period"
                            class="rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-xs font-semibold py-2.5 px-4">
                        <option value="all">All Time</option>
                        <option value="month">This Month</option>
                        <option value="30d">Last 30 Days</option>
                        <option value="90d">Last 90 Days</option>
                    </select>
                </search>
            </div>
        </div>
    </header>

    <div class="py-6 px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- Category Conversion Report -->
        <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Conversion by Category (Multi-Category Attribution)</h3>
                <p class="text-xs text-gray-500">Clients belonging to multiple categories are counted under each assigned category.</p>
            </div>

            <div tabindex="0" role="region" aria-label="Category conversion table" class="table-wrapper">
                <table class="w-full text-left text-sm responsive-stack-table">
                    <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="py-3 px-4 rounded-s-xl">Category</th>
                            <th class="py-3 px-4">Total Clients</th>
                            <th class="py-3 px-4">Interested</th>
                            <th class="py-3 px-4">Converted</th>
                            <th class="py-3 px-4">Non-Converted</th>
                            <th class="py-3 px-4">Conversion %</th>
                            <th class="py-3 px-4 text-end rounded-e-xl">Pipeline Value (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @foreach($categoryRows as $row)
                            <tr>
                                <th scope="row" class="py-3 px-4">
                                    <span class="inline-flex items-center gap-2 rounded-xl px-2.5 py-1 text-xs font-semibold border"
                                          style="background-color: {{ $row['color'] }}18; color: {{ $row['color'] }}; border-color: {{ $row['color'] }}45;">
                                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $row['color'] }};"></span>
                                        {{ $row['name'] }}
                                    </span>
                                </th>
                                <td data-label="Total" class="py-3 px-4 font-mono font-semibold">{{ $row['total'] }}</td>
                                <td data-label="Interested" class="py-3 px-4 font-mono text-amber-500">{{ $row['interested'] }}</td>
                                <td data-label="Converted" class="py-3 px-4 font-mono font-bold text-emerald-500">{{ $row['converted'] }}</td>
                                <td data-label="Non-Converted" class="py-3 px-4 font-mono text-rose-500">{{ $row['non_converted'] }}</td>
                                <td data-label="Conversion %" class="py-3 px-4 font-mono font-bold text-indigo-500">{{ $row['rate'] }}%</td>
                                <td data-label="Pipeline ₹" class="py-3 px-4 text-end font-mono">₹{{ number_format($row['deal_value'], 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 0-9 Response Rating Histogram & Source Conversion -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">0–9 Client Response Rating Distribution</h3>
                    <p class="text-xs text-gray-500">Breakdown of recorded interaction ratings from 0 (No Response) to 9 (Ready to Buy)</p>
                </div>

                <div class="space-y-2.5">
                    @foreach($ratingHistogram as $item)
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-semibold">
                                    <span class="font-mono font-bold text-indigo-500 me-1">{{ $item['rating'] }}/9</span>
                                    {{ $item['label'] }}
                                </span>
                                <span class="font-mono text-gray-500">{{ $item['count'] }} ({{ $item['pct'] }}%)</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                <div class="h-full rounded-full {{ $item['rating'] >= 7 ? 'bg-emerald-500' : ($item['rating'] >= 4 ? 'bg-amber-500' : 'bg-rose-500') }}"
                                     style="width: {{ max($item['count'] > 0 ? 4 : 0, $item['pct']) }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-6">
                <!-- Conversion by Source -->
                <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Conversion by Lead Source</h3>
                    <div class="space-y-2">
                        @foreach($sourceRows as $s)
                            <div class="flex items-center justify-between rounded-2xl bg-gray-50 dark:bg-gray-800/60 px-4 py-2.5 text-xs">
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $s['name'] }}</span>
                                <span class="font-mono">
                                    <strong class="text-emerald-500">{{ $s['converted'] }}</strong> / {{ $s['total'] }}
                                    <span class="ms-1 text-indigo-500 font-bold">({{ $s['rate'] }}%)</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Message Delivery Stats -->
                <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">SMS &amp; WhatsApp Delivery Summary</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-center text-xs">
                        <div class="rounded-2xl bg-sky-500/10 p-3">
                            <span class="block text-gray-400">SMS Sent</span>
                            <span class="text-xl font-extrabold text-sky-400 font-mono">{{ $msgStats['sms_sent'] }}</span>
                        </div>
                        <div class="rounded-2xl bg-emerald-500/10 p-3">
                            <span class="block text-gray-400">WA Sent/Deliv.</span>
                            <span class="text-xl font-extrabold text-emerald-500 font-mono">{{ $msgStats['wa_sent'] + $msgStats['wa_delivered'] }}</span>
                        </div>
                        <div class="rounded-2xl bg-indigo-500/10 p-3">
                            <span class="block text-gray-400">WA Read</span>
                            <span class="text-xl font-extrabold text-indigo-400 font-mono">{{ $msgStats['wa_read'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Staff Performance Table (Admin & Manager) -->
        @if(auth()->user()->canViewAllClients())
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Team &amp; Executive Performance</h3>
                <div tabindex="0" role="region" aria-label="Staff performance table" class="table-wrapper">
                    <table class="w-full text-left text-sm responsive-stack-table">
                        <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-3 px-4 rounded-s-xl">Member</th>
                                <th class="py-3 px-4">Role</th>
                                <th class="py-3 px-4">Assigned Leads</th>
                                <th class="py-3 px-4">Converted</th>
                                <th class="py-3 px-4">Win %</th>
                                <th class="py-3 px-4">Interactions Logged</th>
                                <th class="py-3 px-4 text-end rounded-e-xl">Follow-ups (Done / Overdue)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($staffRows as $sr)
                                <tr>
                                    <th scope="row" class="py-3 px-4 font-bold text-gray-900 dark:text-white">{{ $sr['name'] }}</th>
                                    <td data-label="Role" class="py-3 px-4 uppercase text-xs font-bold text-indigo-400">{{ $sr['role'] }}</td>
                                    <td data-label="Assigned" class="py-3 px-4 font-mono">{{ $sr['total'] }}</td>
                                    <td data-label="Converted" class="py-3 px-4 font-mono font-bold text-emerald-500">{{ $sr['converted'] }}</td>
                                    <td data-label="Win %" class="py-3 px-4 font-mono font-bold">{{ $sr['rate'] }}%</td>
                                    <td data-label="Interactions" class="py-3 px-4 font-mono">{{ $sr['comms'] }}</td>
                                    <td data-label="Follow-ups" class="py-3 px-4 text-end font-mono">
                                        <span class="text-emerald-500 font-bold">{{ $sr['done_fu'] }}</span> /
                                        <span class="{{ $sr['overdue_fu'] > 0 ? 'text-rose-500 font-bold' : 'text-gray-400' }}">{{ $sr['overdue_fu'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
