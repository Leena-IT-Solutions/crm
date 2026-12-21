<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'CRM') }} — Download Android Mobile App</title>

        <!-- Favicons & App Icons -->
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="manifest" href="{{ asset('site.webmanifest') }}">
        <meta name="theme-color" content="#4F46E5">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100 dark:bg-gray-950 text-gray-900 dark:text-gray-100 min-h-screen flex flex-col">
        <!-- Top Portal Header -->
        <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                    <x-application-logo class="h-10 w-10 shrink-0 rounded-xl shadow-lg shadow-indigo-500/30 group-hover:scale-105 transition-transform" />
                    <div>
                        <span class="block text-base font-bold tracking-tight text-gray-900 dark:text-white">{{ config('app.name', 'CRM') }}</span>
                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Official Mobile App Portal</span>
                    </div>
                </a>

                <div class="flex items-center gap-2.5">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 transition">
                            <span>Back to Dashboard</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                            <span>Web Portal Sign In</span>
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <!-- Main Download Section -->
        <main class="flex-1 py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
            <div class="max-w-4xl mx-auto space-y-6">
                @if(!empty($missingApkAlert))
                    <div role="alert" class="rounded-2xl bg-amber-500/10 border border-amber-500/30 px-4 py-3.5 text-sm font-medium text-amber-700 dark:text-amber-300">
                        {{ $missingApkAlert }}
                    </div>
                @endif

                <article class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 sm:p-10 shadow-sm space-y-6">
                    <header class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-gray-200 dark:border-gray-800 pb-6">
                        <div class="flex items-start gap-4">
                            <x-application-logo class="h-16 w-16 shrink-0 rounded-2xl shadow-lg shadow-indigo-500/30" />
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                                        {{ config('app.name', 'CRM') }} for Android
                                    </h1>
                                    <span class="rounded-full bg-emerald-500/15 border border-emerald-500/30 px-3 py-0.5 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                        v{{ $release['version_name'] }} (Build {{ $release['version_code'] }})
                                    </span>
                                </div>
                                <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">
                                    Manage leads, log calls with 0–9 interest ratings, send 1-tap WhatsApp &amp; SMS templates, and track follow-ups on the go.
                                </p>
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-1 text-xs text-gray-500 dark:text-gray-400 shrink-0">
                            <span class="font-mono font-bold text-sm text-gray-900 dark:text-white">{{ $release['size_formatted'] }}</span>
                            @if($release['updated_at'])
                                <span>Updated {{ $release['updated_at'] }}</span>
                            @endif
                        </div>
                    </header>

                    <div class="space-y-4">
                        <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200/70 dark:border-gray-700/60 p-4">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">What's Included in v{{ $release['version_name'] }}</h2>
                            <p class="mt-1.5 text-sm text-gray-700 dark:text-gray-300 leading-relaxed">
                                {{ $release['release_notes'] }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 p-3.5">
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">1. Download APK</span>
                                <p class="mt-1 text-gray-500 dark:text-gray-400">Tap <strong>Download Android APK</strong> below on your Android phone.</p>
                            </div>
                            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 p-3.5">
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">2. Install Package</span>
                                <p class="mt-1 text-gray-500 dark:text-gray-400">Open the downloaded <code>{{ $release['download_filename'] }}</code> file and allow installation if prompted.</p>
                            </div>
                            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 p-3.5">
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">3. Sign In &amp; Sync</span>
                                <p class="mt-1 text-gray-500 dark:text-gray-400">Log in using your CRM <strong>Email or Mobile Number</strong>; your session stays signed in automatically.</p>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-800 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="min-w-0">
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400">Direct APK Share Link</span>
                                <code id="portal-apk-url" class="block truncate font-mono text-xs text-indigo-600 dark:text-indigo-400">{{ $release['download_url'] }}</code>
                            </div>

                            <span class="copy-control shrink-0">
                                <button type="button"
                                        command="--copy"
                                        commandfor="portal-apk-url"
                                        class="copy-button inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 hover:bg-gray-100 dark:hover:bg-gray-800 px-3.5 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                                    <svg class="copy-icon-default h-4 w-4 text-gray-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75" />
                                    </svg>
                                    <svg class="copy-icon-done h-4 w-4 text-emerald-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                    </svg>
                                    <span>Copy Link</span>
                                </button>
                                <span class="copy-tip" role="status"></span>
                            </span>
                        </div>
                    </div>

                    <footer class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2 border-t border-gray-200 dark:border-gray-800">
                        @if($release['available'])
                            <a href="{{ $release['download_url'] }}"
                               download="{{ $release['download_filename'] }}"
                               class="inline-flex items-center justify-center gap-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/25 transition">
                                <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                <span>Download Android APK ({{ $release['size_formatted'] }})</span>
                            </a>
                        @else
                            <span class="inline-flex items-center gap-2 rounded-2xl bg-gray-200 dark:bg-gray-800 px-5 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400">
                                APK Build Pending Upload
                            </span>
                        @endif

                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Requires Android 7.0+ • Connected to <span class="font-mono text-gray-700 dark:text-gray-300">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'CRM Server' }}</span>
                        </p>
                    </footer>
                </article>
            </div>
        </main>
    </body>
</html>
