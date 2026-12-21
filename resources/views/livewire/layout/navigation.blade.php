<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name ?? 'U')))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');

    $clientsCount = \App\Models\Client::visibleTo($user)->count();
    $dueFollowUpsCount = \App\Models\FollowUp::visibleTo($user)
        ->where('status', 'pending')
        ->where('due_at', '<=', now()->endOfDay())
        ->count();
@endphp

<div x-data="{ sidebarOpen: false }">
    <!-- Mobile Top Header Navbar -->
    <div class="sticky top-0 z-30 flex items-center justify-between bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 px-4 py-3 lg:hidden">
        <div class="flex items-center gap-3">
            <button @click="sidebarOpen = true" type="button" class="inline-flex items-center justify-center rounded-xl p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-gray-200 focus:outline-none">
                <span class="sr-only">Open sidebar</span>
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-500/20 font-bold text-xs">
                    CRM
                </div>
                <span class="text-base font-bold tracking-tight text-gray-900 dark:text-white">{{ config('app.name', 'CRM') }}</span>
            </a>
        </div>

        <a href="{{ route('profile') }}" wire:navigate class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600/10 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300 font-semibold text-xs">
            {{ $initials }}
        </a>
    </div>

    <!-- Mobile Off-Canvas Backdrop -->
    <div x-show="sidebarOpen"
         x-transition:enter="transition-opacity ease-linear duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-gray-950/70 backdrop-blur-sm lg:hidden"
         style="display: none;"></div>

    <!-- Sidebar Drawer (Mobile Off-Canvas + Desktop Fixed Left Sidebar) -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 start-0 z-50 flex w-64 flex-col bg-white dark:bg-gray-900 border-e border-gray-200 dark:border-gray-800 transition-transform duration-300 ease-in-out lg:translate-x-0">

        <!-- Brand Header -->
        <div class="flex h-16 shrink-0 items-center justify-between px-5 border-b border-gray-200 dark:border-gray-800">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 group">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-500/30 group-hover:scale-105 transition-transform">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                    </svg>
                </div>
                <div>
                    <span class="block text-base font-bold tracking-tight text-gray-900 dark:text-white group-hover:text-indigo-400 transition-colors">{{ config('app.name', 'CRM') }}</span>
                    <span class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Leads, Calls &amp; Automation</span>
                </div>
            </a>

            <button @click="sidebarOpen = false" type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-200 lg:hidden">
                <span class="sr-only">Close sidebar</span>
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Primary Navigation Links -->
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                Pipeline &amp; Leads
            </div>

            <a href="{{ route('dashboard') }}" wire:navigate
               class="group flex items-center gap-3 rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                </svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('clients.index') }}" wire:navigate
               class="group flex items-center justify-between rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('clients.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('clients.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <span>Clients</span>
                </div>
                <span class="rounded-lg px-2 py-0.5 text-[11px] font-bold {{ request()->routeIs('clients.*') ? 'bg-white/20 text-white' : 'bg-indigo-500/10 text-indigo-400' }}">
                    {{ $clientsCount }}
                </span>
            </a>

            <a href="{{ route('follow-ups.index') }}" wire:navigate
               class="group flex items-center justify-between rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('follow-ups.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('follow-ups.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Follow-ups</span>
                </div>
                @if($dueFollowUpsCount > 0)
                    <span class="rounded-lg px-2 py-0.5 text-[11px] font-bold {{ request()->routeIs('follow-ups.*') ? 'bg-white/20 text-white' : 'bg-rose-500/15 text-rose-500' }}">
                        {{ $dueFollowUpsCount }}
                    </span>
                @endif
            </a>

            <a href="{{ route('communications.index') }}" wire:navigate
               class="group flex items-center gap-3 rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('communications.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('communications.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                </svg>
                <span>Communications</span>
            </a>

            <div class="pt-3 px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                Outreach &amp; Automation
            </div>

            <a href="{{ route('templates.index') }}" wire:navigate
               class="group flex items-center gap-3 rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('templates.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('templates.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                </svg>
                <span>Templates &amp; Logs</span>
            </a>

            <a href="{{ route('campaigns.index') }}" wire:navigate
               class="group flex items-center gap-3 rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('campaigns.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('campaigns.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 010 3.46" />
                </svg>
                <span>Periodic Campaigns</span>
            </a>

            <div class="pt-3 px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                Analytics &amp; Setup
            </div>

            <a href="{{ route('reports.index') }}" wire:navigate
               class="group flex items-center gap-3 rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('reports.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('reports.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                <span>Reports</span>
            </a>

            <a href="{{ route('masters.index') }}" wire:navigate
               class="group flex items-center gap-3 rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('masters.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('masters.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z" />
                </svg>
                <span>Categories &amp; Masters</span>
            </a>

            @if($user->canViewAllClients())
                <a href="{{ route('settings.index') }}" wire:navigate
                   class="group flex items-center gap-3 rounded-xl px-3.5 py-2 text-sm font-medium transition-all {{ request()->routeIs('settings.*') ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/25' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800/70' }}">
                    <svg class="h-5 w-5 shrink-0 {{ request()->routeIs('settings.*') ? 'text-white' : 'text-gray-400 group-hover:text-indigo-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                    </svg>
                    <span>Users &amp; API Settings</span>
                </a>
            @endif

            <div class="pt-3 px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                Mobile App
            </div>

            <a href="{{ route('app.download') }}"
               class="group flex items-center justify-between rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/25 px-3.5 py-2 text-sm font-semibold text-emerald-700 dark:text-emerald-400 transition-all">
                <span class="flex items-center gap-2.5">
                    <svg class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Download App</span>
                </span>
                <span class="rounded-md bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold uppercase text-white">APK</span>
            </a>
        </nav>

        <!-- Bottom User Card & Vertical Menu -->
        <div class="border-t border-gray-200 dark:border-gray-800 p-3">
            <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-3 border border-gray-200/60 dark:border-gray-700/60">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold text-sm shadow-sm">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1">
                            <p class="truncate text-sm font-semibold text-gray-900 dark:text-white"
                               x-data="{{ json_encode(['name' => $user->name]) }}"
                               x-text="name"
                               x-on:profile-updated.window="name = $event.detail.name"></p>
                            <span class="shrink-0 rounded-md bg-indigo-500/15 px-1.5 py-0.5 text-[9px] font-bold uppercase text-indigo-400">
                                {{ $user->role }}
                            </span>
                        </div>
                        <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                        @if($user->mobile)
                            <p class="truncate text-[11px] text-indigo-600 dark:text-indigo-400 font-medium">{{ $user->mobile }}</p>
                        @endif
                    </div>
                </div>

                <div class="mt-3 pt-2.5 border-t border-gray-200 dark:border-gray-700/70 space-y-1">
                    <a href="{{ route('profile') }}" wire:navigate
                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-200/70 dark:text-gray-300 dark:hover:bg-gray-700/60 transition">
                        <span>⚙️ Profile Settings</span>
                    </a>

                    <button wire:click="logout" type="button"
                            class="flex w-full items-center gap-2.5 rounded-xl px-2.5 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10 transition">
                        <span>🚪 Log Out</span>
                    </button>
                </div>
            </div>
        </div>
    </aside>
</div>
