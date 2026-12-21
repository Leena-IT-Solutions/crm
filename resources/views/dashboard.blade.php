@php
    $user = auth()->user();
    $baseClients = fn () => \App\Models\Client::query()->visibleTo($user);

    $totalClients = $baseClients()->count();
    $convertedCount = $baseClients()->whereHas('status', fn ($q) => $q->where('segment_type', 'converted'))->count();
    $interestedCount = $baseClients()->whereHas('status', fn ($q) => $q->where('segment_type', 'interested'))->count();
    $conversionRate = $totalClients > 0 ? round(($convertedCount / $totalClients) * 100, 1) : 0;

    $hotLeads = $baseClients()->where('conversion_score', '>=', 7)->count();
    $warmLeads = $baseClients()->whereBetween('conversion_score', [4, 6])->count();
    $coldLeads = $baseClients()->where('conversion_score', '<=', 3)->count();
    $pipelineValue = (float) $baseClients()->sum('deal_value');

    $todayFollowUps = \App\Models\FollowUp::visibleTo($user)
        ->with(['client:id,name,company,mobile', 'assignee:id,name'])
        ->where('status', 'pending')
        ->whereDate('due_at', today())
        ->orderBy('due_at')
        ->limit(6)
        ->get();

    $overdueFollowUps = \App\Models\FollowUp::visibleTo($user)
        ->with(['client:id,name,company,mobile', 'assignee:id,name'])
        ->where('status', 'pending')
        ->where('due_at', '<', now())
        ->orderBy('due_at')
        ->limit(6)
        ->get();

    $overdueTotal = \App\Models\FollowUp::visibleTo($user)->where('status', 'pending')->where('due_at', '<', now())->count();
    $todayTotal = \App\Models\FollowUp::visibleTo($user)->where('status', 'pending')->whereDate('due_at', today())->count();

    $funnelStages = \App\Models\ClientStatus::where('is_active', true)->orderBy('sort_order')->get()->map(function ($st) use ($user, $totalClients) {
        $c = \App\Models\Client::visibleTo($user)->where('status_id', $st->id)->count();
        return [
            'name' => $st->name,
            'color' => $st->color,
            'count' => $c,
            'pct' => $totalClients > 0 ? round(($c / $totalClients) * 100, 1) : 0,
        ];
    });

    $categoryStats = \App\Models\ClientCategory::where('is_active', true)->orderBy('name')->get()->map(function ($cat) use ($user) {
        $c = \App\Models\Client::visibleTo($user)->whereHas('categories', fn ($q) => $q->where('client_categories.id', $cat->id))->count();
        return ['name' => $cat->name, 'color' => $cat->color, 'count' => $c];
    });

    $recentCommunications = \App\Models\Communication::visibleTo($user)
        ->with(['client:id,name,mobile', 'user:id,name'])
        ->orderByDesc('communicated_at')
        ->limit(6)
        ->get();

    $appRelease = \App\Http\Controllers\MobileAppController::releaseInfo();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight flex items-center gap-2.5">
                    <span>CRM Command Center</span>
                    <span class="rounded-lg bg-indigo-500/15 border border-indigo-500/30 px-2.5 py-0.5 text-xs font-bold uppercase text-indigo-400">
                        {{ $user->role }}
                    </span>
                </h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Welcome back, {{ $user->name }} • {{ now()->format('d M Y, h:i A') }} ({{ config('app.timezone') }})
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('app.download') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-emerald-600/25 transition">
                    <svg class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Download App (APK)</span>
                </a>
                <a href="{{ route('clients.index') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                    <span>+ Manage Clients</span>
                </a>
                <a href="{{ route('follow-ups.index') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200">
                    <span>⏰ Follow-ups ({{ $todayTotal + $overdueTotal }})</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 px-4 sm:px-6 lg:px-8 space-y-6">
        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">Total Clients</div>
                <div class="mt-2 text-2xl font-extrabold text-gray-900 dark:text-white">{{ $totalClients }}</div>
                <div class="mt-1 text-xs text-gray-500">{{ $interestedCount }} active in pipeline</div>
            </div>

            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">Converted &amp; Rate</div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-500">{{ $convertedCount }} <span class="text-sm font-bold text-gray-400">({{ $conversionRate }}%)</span></div>
                <div class="mt-1 text-xs text-gray-500">Won accounts</div>
            </div>

            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">Hot Leads (7–9)</div>
                <div class="mt-2 text-2xl font-extrabold text-rose-500">{{ $hotLeads }}</div>
                <div class="mt-1 text-xs text-gray-500">Warm: {{ $warmLeads }} • Cold: {{ $coldLeads }}</div>
            </div>

            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">Follow-ups Due</div>
                <div class="mt-2 text-2xl font-extrabold {{ $overdueTotal > 0 ? 'text-amber-500' : 'text-indigo-500' }}">
                    {{ $todayTotal }} <span class="text-xs font-bold text-rose-500">({{ $overdueTotal }} overdue)</span>
                </div>
                <div class="mt-1 text-xs text-gray-500">Scheduled today &amp; past due</div>
            </div>

            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-gray-400">Pipeline Deal Value</div>
                <div class="mt-2 text-2xl font-extrabold text-indigo-500">₹{{ number_format($pipelineValue, 0) }}</div>
                <div class="mt-1 text-xs text-gray-500">Cumulative value</div>
            </div>
        </div>

        <!-- CRM Mobile App Download Banner Card -->
        <article class="rounded-3xl bg-gradient-to-r from-emerald-500/10 via-indigo-500/5 to-white dark:from-emerald-500/15 dark:via-gray-900 dark:to-gray-900 border border-emerald-500/30 dark:border-emerald-500/25 p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <header class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/25">
                    <svg class="h-6 w-6" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            Download {{ config('app.name', 'CRM') }} Mobile App (Android APK)
                        </h3>
                        <span class="rounded-full bg-emerald-500/15 border border-emerald-500/30 px-2.5 py-0.5 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                            v{{ $appRelease['version_name'] }} • {{ $appRelease['size_formatted'] }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        Install the Android app on your phone for 1-tap client calling, instant 0–9 response rating, pre-filled WhatsApp/SMS outreach, and follow-up alerts.
                        <span class="hidden sm:inline text-gray-400">Share link:</span>
                        <code id="dashboard-apk-url" class="font-mono text-[11px] text-indigo-600 dark:text-indigo-400">{{ $appRelease['download_url'] }}</code>
                    </p>
                </div>
            </header>

            <footer class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ $appRelease['download_url'] }}"
                   download="{{ $appRelease['download_filename'] }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-bold text-white shadow-md shadow-emerald-600/25 transition">
                    <svg class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Download APK</span>
                </a>

                <span class="copy-control">
                    <button type="button"
                            command="--copy"
                            commandfor="dashboard-apk-url"
                            class="copy-button inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-3.5 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                        <svg class="copy-icon-default h-4 w-4 text-gray-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        <svg class="copy-icon-done h-4 w-4 text-emerald-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Copy Link</span>
                    </button>
                    <span class="copy-tip" role="status"></span>
                </span>

                <a href="{{ $appRelease['portal_url'] }}"
                   class="inline-flex items-center gap-1 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-3.5 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                    <span>App Portal</span>
                </a>

                @if($user->isAdmin())
                    <a href="{{ route('settings.index', ['tab' => 'mobile_app']) }}" wire:navigate
                       class="inline-flex items-center gap-1 rounded-xl px-2.5 py-2 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                        <span>Manage Release</span>
                    </a>
                @endif
            </footer>
        </article>

        <!-- Pipeline Funnel & Category Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Pipeline Stage Segregation Funnel</h3>
                        <p class="text-xs text-gray-500">Distribution of leads from New → Interested → Converted / Non-Converted</p>
                    </div>
                    <a href="{{ route('clients.index') }}" wire:navigate class="text-xs font-semibold text-indigo-500 hover:underline">Filter Leads →</a>
                </div>

                <div class="space-y-3 pt-1">
                    @foreach($funnelStages as $stage)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $stage['color'] }};"></span>
                                    {{ $stage['name'] }}
                                </span>
                                <span class="font-mono text-gray-500">{{ $stage['count'] }} ({{ $stage['pct'] }}%)</span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300"
                                     style="width: {{ max($stage['count'] > 0 ? 4 : 0, $stage['pct']) }}%; background-color: {{ $stage['color'] }};"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Category-wise Counts</h3>
                        <p class="text-xs text-gray-500">Multi-category client membership</p>
                    </div>
                    <a href="{{ route('masters.index') }}" wire:navigate class="text-xs font-semibold text-indigo-500 hover:underline">Manage</a>
                </div>

                <div class="space-y-2.5">
                    @foreach($categoryStats as $cat)
                        <div class="flex items-center justify-between rounded-2xl bg-gray-50 dark:bg-gray-800/60 px-3.5 py-2.5 border border-gray-200/60 dark:border-gray-700/60">
                            <span class="inline-flex items-center gap-2 text-xs font-semibold text-gray-800 dark:text-gray-200">
                                <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $cat['color'] }};"></span>
                                {{ $cat['name'] }}
                            </span>
                            <span class="rounded-lg bg-white dark:bg-gray-900 px-2.5 py-0.5 font-mono text-xs font-bold text-indigo-500">
                                {{ $cat['count'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Due/Overdue Follow-ups & Recent Communications -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Priority Follow-ups (Overdue &amp; Today)</h3>
                    <a href="{{ route('follow-ups.index') }}" wire:navigate class="text-xs font-semibold text-indigo-500 hover:underline">Open All →</a>
                </div>

                <div class="space-y-2.5">
                    @forelse($overdueFollowUps->concat($todayFollowUps)->unique('id')->take(6) as $fu)
                        <div class="flex items-center justify-between rounded-2xl border border-gray-200 dark:border-gray-800 p-3.5 text-xs">
                            <div>
                                @if($fu->client)
                                    <a href="{{ route('clients.show', $fu->client_id) }}" wire:navigate class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-500">
                                        {{ $fu->client->name }}
                                    </a>
                                @endif
                                <p class="text-gray-500 mt-0.5">{{ strtoupper($fu->channel) }} • {{ $fu->purpose }}</p>
                            </div>
                            <span class="rounded-xl px-2.5 py-1 font-semibold {{ $fu->due_at->isPast() ? 'bg-rose-500/15 text-rose-500' : 'bg-amber-500/15 text-amber-500' }}">
                                {{ $fu->due_at->format('d M, h:i A') }}
                            </span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-gray-500">All caught up! No pending follow-ups due today.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Recent Client Communications</h3>
                    <a href="{{ route('communications.index') }}" wire:navigate class="text-xs font-semibold text-indigo-500 hover:underline">View Log →</a>
                </div>

                <div class="space-y-2.5">
                    @forelse($recentCommunications as $comm)
                        <div class="flex items-start justify-between gap-3 rounded-2xl border border-gray-200 dark:border-gray-800 p-3.5 text-xs">
                            <div class="min-w-0">
                                @if($comm->client)
                                    <a href="{{ route('clients.show', $comm->client_id) }}" wire:navigate class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-500">
                                        {{ $comm->client->name }}
                                    </a>
                                @endif
                                <p class="text-gray-600 dark:text-gray-300 truncate mt-0.5">{{ strtoupper($comm->channel) }}: {{ $comm->summary }}</p>
                                <span class="text-[11px] text-gray-400">{{ $comm->communicated_at->diffForHumans() }} by {{ $comm->user?->name ?? 'System' }}</span>
                            </div>
                            @if($comm->response_rating !== null)
                                <span class="shrink-0 rounded-lg px-2 py-1 font-mono font-bold {{ $comm->response_rating >= 7 ? 'bg-emerald-500/15 text-emerald-500' : ($comm->response_rating >= 4 ? 'bg-amber-500/15 text-amber-500' : 'bg-rose-500/15 text-rose-500') }}">
                                    {{ $comm->response_rating }}/9
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-gray-500">No communications logged yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Git Self-Updater & Diagnostics Control Widget -->
        <div x-data="{
                loadingInfo: false,
                updating: false,
                info: {
                    branch: 'Loading...',
                    commit: 'Loading...',
                    remote: 'Loading...',
                    clean: true,
                    changes: '',
                    timestamp: '--'
                },
                consoleOutput: 'Ready. Click \'Refresh Status\' or \'Pull & Update\' to execute commands.',
                async fetchGitInfo() {
                    this.loadingInfo = true;
                    try {
                        const res = await fetch('{{ route('git.info') }}', {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        this.info = data;
                        this.consoleOutput = `[${data.timestamp}] Repository Diagnostics:\nBranch : ${data.branch}\nCommit : ${data.commit}\nRemote : ${data.remote}\nStatus : ${data.changes}`;
                    } catch (e) {
                        this.consoleOutput = 'Error fetching git info: ' + e.message;
                    } finally {
                        this.loadingInfo = false;
                    }
                },
                async runGitUpdate() {
                    this.updating = true;
                    this.consoleOutput = 'Executing git pull, database migrations, and cache flush...\n';
                    try {
                        const res = await fetch('{{ route('git.update') }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')
                            }
                        });
                        const data = await res.json();
                        this.consoleOutput = `[${data.timestamp}]\n` + data.output;
                        await this.fetchGitInfo();
                    } catch (e) {
                        this.consoleOutput = 'Error executing update: ' + e.message;
                    } finally {
                        this.updating = false;
                    }
                }
            }"
            x-init="fetchGitInfo()"
            class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 sm:p-8 shadow-sm">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-gray-200 dark:border-gray-800">
                <div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2.5">
                        <svg class="h-5 w-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span>Git Self-Updater &amp; Deployment Console</span>
                    </h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Inspect repository diagnostics, pull latest commits from origin, run database migrations, and flush caches.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <button @click="fetchGitInfo()" :disabled="loadingInfo || updating" type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/80 transition disabled:opacity-50">
                        <span>Refresh Status</span>
                    </button>

                    <button @click="runGitUpdate()" :disabled="updating" type="button"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 transition disabled:opacity-50">
                        <span x-text="updating ? 'Updating...' : 'Pull & Update'">Pull &amp; Update</span>
                    </button>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-4 border border-gray-200/60 dark:border-gray-700/60">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Active Branch</span>
                    <p class="mt-1 font-mono text-sm font-bold text-indigo-600 dark:text-indigo-400" x-text="info.branch"></p>
                </div>

                <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-4 border border-gray-200/60 dark:border-gray-700/60">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Latest Commit</span>
                    <p class="mt-1 font-mono text-xs font-medium text-gray-800 dark:text-gray-200 truncate" x-text="info.commit"></p>
                </div>

                <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-4 border border-gray-200/60 dark:border-gray-700/60">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Remote Origin</span>
                    <p class="mt-1 font-mono text-xs font-medium text-gray-800 dark:text-gray-200 truncate" x-text="info.remote"></p>
                </div>
            </div>

            <div class="mt-6">
                <div class="flex items-center justify-between rounded-t-2xl bg-gray-900 px-4 py-2.5 border border-b-0 border-gray-800">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                        <span class="ms-2 font-mono text-xs text-gray-400">stdout — bash</span>
                    </div>
                    <span class="font-mono text-[11px] text-gray-500" x-text="info.timestamp"></span>
                </div>
                <pre class="rounded-b-2xl bg-gray-950 p-4 font-mono text-xs leading-relaxed text-emerald-400 overflow-x-auto border border-gray-800 max-h-72 overflow-y-auto" x-text="consoleOutput"></pre>
            </div>
        </div>
    </div>
</x-app-layout>
