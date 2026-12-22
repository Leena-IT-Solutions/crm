<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        Team Roles &amp; Messaging Provider Settings
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Manage Admin, Manager, and Executive accounts (client visibility rules) and SMS / Meta WhatsApp &amp; Lead Ads API keys.
                    </p>
                </div>

                @if($tab === 'users' && auth()->user()->isAdmin())
                    <button type="button" wire:click="openCreateUser"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                        <span>+ Add Staff Member</span>
                    </button>
                @endif
            </div>
        </div>
    </header>

    <div class="py-6 px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('status_banner'))
            <div role="status" class="rounded-2xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-300">
                ✓ {{ session('status_banner') }}
            </div>
        @endif

        <div class="border-b border-gray-200 dark:border-gray-800 overflow-x-auto">
            <div role="tablist" aria-label="Settings sections" class="flex items-center gap-6 min-w-max">
                <button type="button" role="tab" aria-selected="{{ $tab === 'users' ? 'true' : 'false' }}" wire:click="setTab('users')"
                        class="pb-3 text-sm font-semibold {{ $tab === 'users' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-500' : 'text-gray-500 dark:text-gray-400' }}">
                    Users &amp; Roles ({{ $users->count() }})
                </button>
                @if(auth()->user()->isAdmin())
                    <button type="button" role="tab" aria-selected="{{ $tab === 'providers' ? 'true' : 'false' }}" wire:click="setTab('providers')"
                            class="pb-3 text-sm font-semibold {{ $tab === 'providers' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-500' : 'text-gray-500 dark:text-gray-400' }}">
                        SMS, WhatsApp &amp; Facebook Lead Ads
                    </button>
                    <button type="button" role="tab" aria-selected="{{ $tab === 'mobile_app' ? 'true' : 'false' }}" wire:click="setTab('mobile_app')"
                            class="pb-3 text-sm font-semibold {{ $tab === 'mobile_app' ? 'text-indigo-600 dark:text-indigo-400 border-b-2 border-indigo-500' : 'text-gray-500 dark:text-gray-400' }}">
                        Mobile App (Android APK)
                    </button>
                @endif
            </div>
        </div>

        @if($tab === 'users')
            <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm">
                <div tabindex="0" role="region" aria-label="Staff directory" class="table-wrapper">
                    <table class="w-full text-left text-sm responsive-stack-table">
                        <thead class="bg-gray-50 dark:bg-gray-800/90 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="py-3.5 px-4 rounded-s-xl">Name</th>
                                <th class="py-3.5 px-4">Email &amp; Mobile</th>
                                <th class="py-3.5 px-4">Role &amp; Scope</th>
                                <th class="py-3.5 px-4">Assigned Clients</th>
                                <th class="py-3.5 px-4">Status</th>
                                <th class="py-3.5 px-4 text-end rounded-e-xl">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach($users as $u)
                                <tr>
                                    <th scope="row" class="py-3.5 px-4 font-bold text-gray-900 dark:text-white">{{ $u->name }}</th>
                                    <td data-label="Contact" class="py-3.5 px-4 text-xs">
                                        <span>{{ $u->email }}</span>
                                        <span class="block font-mono text-indigo-400">{{ $u->mobile }}</span>
                                    </td>
                                    <td data-label="Role" class="py-3.5 px-4">
                                        <span class="rounded-lg px-2.5 py-1 text-xs font-bold uppercase {{ $u->isAdmin() ? 'bg-purple-500/15 text-purple-400' : ($u->isManager() ? 'bg-indigo-500/15 text-indigo-400' : 'bg-sky-500/15 text-sky-400') }}">
                                            {{ $u->role }}
                                        </span>
                                        <span class="block text-[11px] text-gray-400 mt-0.5">
                                            {{ $u->canViewAllClients() ? 'Sees all clients' : 'Sees assigned clients only' }}
                                        </span>
                                    </td>
                                    <td data-label="Clients" class="py-3.5 px-4 font-mono font-bold">{{ $u->assigned_clients_count }}</td>
                                    <td data-label="Status" class="py-3.5 px-4">
                                        <span class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $u->is_active ? 'bg-emerald-500/15 text-emerald-500' : 'bg-rose-500/15 text-rose-500' }}">
                                            {{ $u->is_active ? 'Active' : 'Disabled' }}
                                        </span>
                                    </td>
                                    <td data-label="Action" class="py-3.5 px-4 text-end">
                                        @if(auth()->user()->isAdmin())
                                            <button type="button" wire:click="openEditUser({{ $u->id }})" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-500 hover:bg-indigo-500/10">
                                                Edit
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif($tab === 'providers')
            <form wire:submit="saveProviders" aria-label="Messaging and Facebook Lead Ads configuration" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Meta Facebook Lead Ads & External Website Lead Intake Card -->
                <div class="lg:col-span-2 rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-b border-gray-200 dark:border-gray-800 pb-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                    Meta Facebook Lead Ads &amp; Website Lead Intake (TurfBooking)
                                </h3>
                                @if($fbSavedPageName)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                        ● {{ $fbSavedPageName }} ({{ $fbSavedPageId }})
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Real-time <code class="text-emerald-500">leadgen</code> webhook + automatic 5-minute Graph API background sync (<code class="text-indigo-400">crm:sync-facebook-leads</code>) so no ad lead is ever missed.
                                @if($fbLastSyncAt)
                                    <span class="ml-1 text-gray-400">· Last synced: {{ \Carbon\Carbon::parse($fbLastSyncAt)->diffForHumans() }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    wire:click="checkFacebookConnection"
                                    wire:loading.attr="disabled"
                                    wire:target="checkFacebookConnection,syncFacebookLeadsNow,exchangePermanentFacebookToken"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 px-3.5 py-2 text-xs font-semibold text-gray-800 dark:text-gray-200">
                                <span wire:loading.remove wire:target="checkFacebookConnection">🔍 Check Token &amp; Forms</span>
                                <span wire:loading wire:target="checkFacebookConnection">Checking…</span>
                            </button>

                            <button type="button"
                                    wire:click="syncFacebookLeadsNow"
                                    wire:loading.attr="disabled"
                                    wire:target="checkFacebookConnection,syncFacebookLeadsNow,exchangePermanentFacebookToken"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-emerald-600/20">
                                <span wire:loading.remove wire:target="syncFacebookLeadsNow">⬇ Sync Missing Facebook Leads Now</span>
                                <span wire:loading wire:target="syncFacebookLeadsNow">Syncing Leads…</span>
                            </button>
                        </div>
                    </div>

                    <!-- Live Status Banners -->
                    @if($fbExchangeResult)
                        <div role="status" aria-live="polite"
                             class="rounded-2xl border px-4 py-3 text-xs leading-relaxed {{ !empty($fbExchangeResult['ok']) ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700 dark:text-emerald-300' : 'bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300' }}">
                            <p class="font-bold">{{ !empty($fbExchangeResult['ok']) ? '✓ Permanent Page Token Generated' : '✕ Token Exchange Failed' }}</p>
                            <p class="mt-0.5">{{ $fbExchangeResult['message'] ?? '' }}</p>
                        </div>
                    @endif

                    @if($fbSyncResult)
                        <div role="status" aria-live="polite"
                             class="rounded-2xl border px-4 py-3 text-xs leading-relaxed {{ !empty($fbSyncResult['ok']) ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/10 border-amber-500/30 text-amber-700 dark:text-amber-300' }}">
                            <p class="font-bold">
                                {{ !empty($fbSyncResult['ok']) ? '✓ Facebook Lead Sync Complete' : '⚠ Facebook Lead Sync Issue' }}
                            </p>
                            <p class="mt-0.5">{{ $fbSyncResult['message'] ?? '' }}</p>
                        </div>
                    @endif

                    @if($fbDiagnostics)
                        <div role="status" aria-live="polite"
                             class="rounded-2xl border p-4 text-xs space-y-2 {{ !empty($fbDiagnostics['ok']) ? 'bg-indigo-500/10 border-indigo-500/30 text-gray-800 dark:text-gray-200' : 'bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300' }}">
                            <div class="font-bold flex flex-wrap items-center gap-2">
                                <span>{{ !empty($fbDiagnostics['ok']) ? '✓ Token Active' : '✕ Token Expired / Invalid' }}:</span>
                                <span>{{ $fbDiagnostics['message'] ?? '' }}</span>
                            </div>

                            @if(!empty($fbDiagnostics['ok']))
                                @if($fbDiagnostics['is_permanent'] === false)
                                    <p class="text-amber-600 dark:text-amber-400 font-semibold">
                                        ⚠ Warning: Your current token is temporary and will expire! Open "Generate Never-Expiring Page Token" below so it never expires.
                                    </p>
                                @endif

                                @if(!empty($fbDiagnostics['subscribed_apps']))
                                    <p class="text-gray-600 dark:text-gray-300">
                                        <span class="font-semibold">Subscribed Webhook Apps:</span>
                                        {{ implode(' · ', $fbDiagnostics['subscribed_apps']) }}
                                    </p>
                                @else
                                    <p class="text-amber-600 dark:text-amber-400">
                                        ⚠ No apps currently shown under Page subscribed_apps (5-minute automatic lead sync will still pull leads directly from your forms).
                                    </p>
                                @endif

                                @if(!empty($fbDiagnostics['forms']))
                                    <div>
                                        <span class="font-semibold">Lead Forms Found on Page ({{ count($fbDiagnostics['forms']) }}):</span>
                                        <ul class="mt-1 list-disc list-inside space-y-0.5 font-mono text-[11px]">
                                            @foreach($fbDiagnostics['forms'] as $f)
                                                <li>
                                                    {{ $f['name'] }} (ID: {{ $f['id'] }}) — {{ $f['status'] }}
                                                    @if($f['leads_count'] !== null)
                                                        · <strong>{{ $f['leads_count'] }} lead(s)</strong>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @elseif(!empty($fbDiagnostics['forms_error']))
                                    <p class="text-rose-500">Lead Forms API Error: {{ $fbDiagnostics['forms_error'] }}</p>
                                @endif
                            @endif
                        </div>
                    @endif

                    <!-- 1-Click Never-Expiring Permanent Page Token Generator -->
                    <details class="rounded-2xl border border-indigo-500/30 bg-indigo-500/5 p-4" @if(empty($facebookPageAccessToken)) open @endif>
                        <summary class="cursor-pointer text-xs font-bold text-indigo-600 dark:text-indigo-400 select-none">
                            🔐 Generate Never-Expiring (Permanent) Page Token &amp; Auto-Sync All Leads (Recommended — Fixes 1-Hour Graph Explorer Expiry)
                        </summary>
                        <div class="mt-4 space-y-4 text-xs">
                            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                                Tokens copied directly from Meta's <strong>Graph API Explorer</strong> expire after <strong>1 hour</strong>. Paste your <strong>App ID</strong>, <strong>App Secret</strong> (from <em>Meta App Dashboard → App settings → Basic</em>), and a fresh 1-hour <strong>User Token</strong> (from Graph API Explorer with <code class="text-indigo-400">User Token</code> selected and <code class="text-indigo-400">leads_retrieval, pages_show_list, pages_read_engagement, pages_manage_ads, pages_manage_metadata</code> checked). Clicking the button below exchanges it into a <strong>Never-Expiring Page Token</strong> and immediately imports all missed leads!
                            </p>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <x-input-label for="facebookAppId" value="Meta App ID" />
                                    <x-text-input wire:model="facebookAppId" id="facebookAppId" name="facebook_app_id" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-xs" placeholder="1522114082545120" />
                                </div>

                                <div>
                                    <x-input-label for="facebookAppSecret" value="Meta App Secret" />
                                    <x-text-input wire:model="facebookAppSecret" id="facebookAppSecret" name="facebook_app_secret" type="password" autocomplete="off" class="mt-1 block w-full font-mono text-xs" placeholder="Paste App Secret from Basic Settings" />
                                </div>

                                <div>
                                    <x-input-label for="facebookShortLivedUserToken" value="Fresh User Token (from Graph Explorer)" />
                                    <x-text-input wire:model="facebookShortLivedUserToken" id="facebookShortLivedUserToken" name="facebook_short_lived_user_token" type="password" autocomplete="off" class="mt-1 block w-full font-mono text-xs" placeholder="EAA... (keep 'User Token' selected)" />
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="button"
                                        wire:click="exchangePermanentFacebookToken"
                                        wire:loading.attr="disabled"
                                        wire:target="exchangePermanentFacebookToken"
                                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                                    <span wire:loading.remove wire:target="exchangePermanentFacebookToken">⚡ Generate Permanent Token &amp; Import Missed Leads</span>
                                    <span wire:loading wire:target="exchangePermanentFacebookToken">Exchanging Token &amp; Importing Leads…</span>
                                </button>
                            </div>
                        </div>
                    </details>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="facebookPageAccessToken" value="Saved Facebook Page Access Token (Leena IT Solutions)" />
                            <x-text-input wire:model="facebookPageAccessToken" id="facebookPageAccessToken" name="facebook_page_access_token" type="password" autocomplete="off" class="mt-1 block w-full font-mono text-sm" placeholder="EAAG..." />
                            <p class="mt-1 text-[11px] text-gray-400">
                                Webhook Callback URL: <code class="text-indigo-400">{{ url('/api/webhooks/facebook-leads') }}</code>
                            </p>
                        </div>

                        <div>
                            <x-input-label for="facebookLeadFormId" value="Primary Lead Form ID (Optional — Auto-detects all Page forms)" />
                            <x-text-input wire:model="facebookLeadFormId" id="facebookLeadFormId" name="facebook_lead_form_id" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" placeholder="1119013791009976" />
                            <p class="mt-1 text-[11px] text-gray-400">
                                Pre-filled with your <strong>Turf Owner Onboarding Form</strong> (<code class="text-emerald-400">1119013791009976</code>).
                            </p>
                        </div>

                        <div>
                            <x-input-label for="facebookLeadsVerifyToken" value="Facebook Leads Webhook Verify Token" />
                            <x-text-input wire:model="facebookLeadsVerifyToken" id="facebookLeadsVerifyToken" name="facebook_leads_verify_token" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" />
                            <p class="mt-1 text-[11px] text-gray-400">
                                Subscribe to the <code class="text-emerald-400">leadgen</code> webhook field on your Meta App / Page.
                            </p>
                        </div>

                        <div>
                            <x-input-label for="facebookLeadsDefaultCategory" value="Default Category Tag for Incoming Facebook Leads" />
                            <x-text-input wire:model="facebookLeadsDefaultCategory" id="facebookLeadsDefaultCategory" name="facebook_leads_default_category" type="text" class="mt-1 block w-full text-sm" placeholder="Turf Booking" />
                        </div>

                        <div class="md:col-span-2">
                            <x-input-label for="crmIntakeApiKey" value="Website Lead Intake API Key (X-CRM-Webhook-Key)" />
                            <x-text-input wire:model="crmIntakeApiKey" id="crmIntakeApiKey" name="crm_intake_api_key" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" />
                            <p class="mt-1 text-[11px] text-gray-400">
                                Website Intake Endpoint: <code class="text-indigo-400">{{ url('/api/webhooks/lead-intake') }}</code>
                            </p>
                        </div>

                        <div>
                            <x-input-label for="turfPlatformUrl" value="TurfBooking Platform URL (Multi-Language WhatsApp Onboarding Bot)" />
                            <x-text-input wire:model="turfPlatformUrl" id="turfPlatformUrl" name="turf_platform_url" type="url" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" placeholder="https://turf.infoleena.com" />
                        </div>

                        <div>
                            <x-input-label for="whatsappOnboardingTemplate" value="Approved Meta WhatsApp Onboarding Template (Optional — For Cold Leads)" />
                            <x-text-input wire:model="whatsappOnboardingTemplate" id="whatsappOnboardingTemplate" name="whatsapp_onboarding_template" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" placeholder="e.g. turf_partner_welcome" />
                        </div>

                        <div class="md:col-span-2 rounded-2xl border border-emerald-500/25 bg-emerald-500/5 p-3.5">
                            <div class="flex items-start gap-2.5">
                                <input type="checkbox" wire:model="whatsappAutoOnboardTurfLeads" id="whatsappAutoOnboardTurfLeads" name="whatsapp_auto_onboard_turf_leads" class="mt-0.5 rounded text-emerald-600" />
                                <label for="whatsappAutoOnboardTurfLeads" class="text-xs text-gray-700 dark:text-gray-200 cursor-pointer leading-relaxed">
                                    <strong>Auto-Start Multi-Language WhatsApp Turf Onboarding Bot</strong> as soon as a new Facebook Lead Ad or Website inquiry arrives under <em>Turf Booking</em> (guides the owner in English, हिन्दी, मराठी, ગુજરાતી, Hinglish, Tamil, Telugu, Kannada &amp; auto-creates their Turf &amp; 30-day Free Trial account).
                                </label>
                            </div>
                        </div>
                    </div>

                    @if(!empty($fbRecentLogs))
                        <details class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-950/50 p-3.5">
                            <summary class="cursor-pointer text-xs font-semibold text-gray-600 dark:text-gray-300 select-none">
                                📋 Recent Facebook Webhook &amp; Sync Activity Log ({{ count($fbRecentLogs) }})
                            </summary>
                            <div class="mt-3 space-y-1.5 max-h-56 overflow-y-auto font-mono text-[11px]">
                                @foreach($fbRecentLogs as $entry)
                                    <div class="flex flex-wrap items-start gap-2 rounded-lg px-2.5 py-1.5 {{ ($entry['status'] ?? '') === 'ok' ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-rose-500/10 text-rose-700 dark:text-rose-300' }}">
                                        <span class="opacity-75 shrink-0">[{{ $entry['time'] ?? '' }}]</span>
                                        <span class="uppercase font-bold shrink-0">[{{ $entry['type'] ?? 'log' }}]</span>
                                        <span class="break-all">{{ $entry['message'] ?? '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    <div class="pt-2 text-end">
                        <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                            Save Facebook &amp; Intake Settings
                        </button>
                    </div>
                </div>

                <!-- SMS Provider Card -->
                <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white border-b border-gray-200 dark:border-gray-800 pb-3">
                        SMS Gateway Configuration (DLT)
                    </h3>

                    <div>
                        <x-input-label for="smsProvider" value="Active SMS Driver" />
                        <select wire:model.live="smsProvider" id="smsProvider" name="sms_provider" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                            <option value="log">Sandbox / Log Mode (Testing)</option>
                            <option value="msg91">MSG91 (India DLT Flow)</option>
                            <option value="fast2sms">Fast2SMS</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="smsSenderId" value="6-Char DLT Sender ID" />
                        <x-text-input wire:model="smsSenderId" id="smsSenderId" name="sms_sender_id" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" />
                    </div>

                    <div>
                        <x-input-label for="msg91AuthKey" value="MSG91 Auth Key" />
                        <x-text-input wire:model="msg91AuthKey" id="msg91AuthKey" name="msg91_auth_key" type="password" autocomplete="off" class="mt-1 block w-full font-mono text-sm" />
                    </div>

                    <div>
                        <x-input-label for="fast2smsApiKey" value="Fast2SMS API Key" />
                        <x-text-input wire:model="fast2smsApiKey" id="fast2smsApiKey" name="fast2sms_api_key" type="password" autocomplete="off" class="mt-1 block w-full font-mono text-sm" />
                    </div>
                </div>

                <!-- WhatsApp Cloud API Card -->
                <div class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white border-b border-gray-200 dark:border-gray-800 pb-3">
                        Meta WhatsApp Cloud API
                    </h3>

                    <div>
                        <x-input-label for="whatsappProvider" value="Active WhatsApp Driver" />
                        <select wire:model.live="whatsappProvider" id="whatsappProvider" name="whatsapp_provider" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                            <option value="log">Sandbox / Log Mode (Testing)</option>
                            <option value="meta_cloud">Meta WhatsApp Cloud API</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="whatsappPhoneNumberId" value="Meta Phone Number ID" />
                        <x-text-input wire:model="whatsappPhoneNumberId" id="whatsappPhoneNumberId" name="whatsapp_phone_number_id" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" />
                    </div>

                    <div>
                        <x-input-label for="whatsappAccessToken" value="Permanent System User Access Token" />
                        <x-text-input wire:model="whatsappAccessToken" id="whatsappAccessToken" name="whatsapp_access_token" type="password" autocomplete="off" class="mt-1 block w-full font-mono text-sm" />
                    </div>

                    <div>
                        <x-input-label for="whatsappVerifyToken" value="Webhook Verify Token" />
                        <x-text-input wire:model="whatsappVerifyToken" id="whatsappVerifyToken" name="whatsapp_verify_token" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" />
                        <p class="mt-1 text-[11px] text-gray-400">
                            Callback URL: <code class="text-indigo-400">{{ url('/api/webhooks/whatsapp') }}</code>
                        </p>
                    </div>

                    <div class="pt-2 text-end">
                        <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                            Save All Provider Credentials
                        </button>
                    </div>
                </div>
            </form>
        @elseif($tab === 'mobile_app')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Current APK Status Card -->
                <article class="rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                    <header class="flex items-center justify-between gap-2 border-b border-gray-200 dark:border-gray-800 pb-3">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Live APK Status</h3>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $appRelease['available'] ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}">
                            {{ $appRelease['available'] ? 'Ready to Download' : 'APK Missing' }}
                        </span>
                    </header>

                    <dl class="space-y-3 text-xs">
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-500">Current Version</dt>
                            <dd class="font-mono font-bold text-gray-900 dark:text-white">v{{ $appRelease['version_name'] }} (Build {{ $appRelease['version_code'] }})</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-500">Package Size</dt>
                            <dd class="font-mono font-semibold text-gray-800 dark:text-gray-200">{{ $appRelease['size_formatted'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-gray-500">Total Downloads</dt>
                            <dd class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ number_format($appRelease['download_count']) }}</dd>
                        </div>
                        @if($appRelease['updated_at'])
                            <div class="flex items-center justify-between">
                                <dt class="text-gray-500">Last Updated</dt>
                                <dd class="text-gray-700 dark:text-gray-300">{{ $appRelease['updated_at'] }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="rounded-2xl bg-gray-50 dark:bg-gray-800/60 p-3 border border-gray-200/60 dark:border-gray-700/60 space-y-2">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400">Public Download URL</span>
                        <code id="settings-apk-url" class="block break-all font-mono text-[11px] text-indigo-600 dark:text-indigo-400">{{ $appRelease['download_url'] }}</code>
                    </div>

                    <footer class="flex flex-wrap items-center gap-2 pt-2">
                        @if($appRelease['available'])
                            <a href="{{ $appRelease['download_url'] }}"
                               class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2 text-xs font-semibold text-white shadow-sm">
                                <span>⬇ Download APK</span>
                            </a>
                        @endif
                        <a href="{{ $appRelease['portal_url'] }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 px-3.5 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800">
                            <span>Open Public Portal ↗</span>
                        </a>
                        <span class="copy-control">
                            <button type="button"
                                    command="--copy"
                                    commandfor="settings-apk-url"
                                    class="copy-button inline-flex items-center gap-1 rounded-xl border border-gray-300 dark:border-gray-700 px-3 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800">
                                <svg class="copy-icon-default h-3.5 w-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <svg class="copy-icon-done h-3.5 w-3.5 text-emerald-500" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                <span>Copy URL</span>
                            </button>
                            <span class="copy-tip" role="status"></span>
                        </span>
                    </footer>
                </article>

                <!-- Release Metadata & APK Upload Form -->
                <form wire:submit="saveMobileAppRelease" aria-label="Android APK release configuration" class="lg:col-span-2 rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                    <div class="border-b border-gray-200 dark:border-gray-800 pb-3">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Publish / Update Android Mobile App (.apk)</h3>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            Update version metadata or upload a new release APK to replace <code>public/downloads/CRM-App.apk</code> across the Dashboard &amp; Web Portal.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="appVersionName" value="Version Name *" />
                            <x-text-input wire:model="appVersionName" id="appVersionName" name="app_version_name" type="text" class="mt-1 block w-full font-mono text-sm" placeholder="1.0.0" required />
                            <x-input-error :messages="$errors->get('appVersionName')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="appVersionCode" value="Build / Version Code *" />
                            <x-text-input wire:model="appVersionCode" id="appVersionCode" name="app_version_code" type="number" min="1" class="mt-1 block w-full font-mono text-sm" required />
                            <x-input-error :messages="$errors->get('appVersionCode')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="appReleaseNotes" value="Release Notes / Highlights" />
                        <textarea wire:model="appReleaseNotes" id="appReleaseNotes" name="app_release_notes" rows="3"
                                  class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm text-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500"
                                  placeholder="What changed in this version?"></textarea>
                        <x-input-error :messages="$errors->get('appReleaseNotes')" class="mt-1" />
                    </div>

                    <label class="flex items-start gap-2.5 rounded-2xl border border-gray-200 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 p-3.5 cursor-pointer">
                        <input type="checkbox" wire:model="appForceUpdate" name="app_force_update" class="mt-0.5 rounded text-indigo-600 focus:ring-indigo-500" />
                        <span class="text-xs">
                            <strong class="block text-gray-900 dark:text-white">Mandatory Auto-Update (Force Update)</strong>
                            <span class="text-gray-500 dark:text-gray-400">When enabled, older Flutter app builds must install this update before continuing; when unchecked, users get an in-app auto-update prompt with a "Later" option.</span>
                        </span>
                    </label>

                    <div>
                        <x-input-label for="apkUpload" value="Upload New Release APK (Optional — replaces current APK)" />
                        <input wire:model="apkUpload" id="apkUpload" name="apk_upload" type="file" accept=".apk,application/vnd.android.package-archive"
                               class="mt-1 block w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 px-3.5 py-2.5 text-xs text-gray-700 dark:text-gray-200 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-indigo-500" />
                        <div wire:loading wire:target="apkUpload" class="mt-1.5 text-xs font-medium text-indigo-500">
                            Uploading APK package to server…
                        </div>
                        <x-input-error :messages="$errors->get('apkUpload')" class="mt-1" />
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="apkUpload,saveMobileAppRelease"
                                class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 disabled:opacity-50">
                            <span wire:loading.remove wire:target="saveMobileAppRelease">Save Mobile App Release</span>
                            <span wire:loading wire:target="saveMobileAppRelease">Publishing Release…</span>
                        </button>
                    </div>
                </form>

                <!-- Firebase Cloud Messaging (FCM HTTP v1 — Instant Push Notifications) -->
                <article class="lg:col-span-3 rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-5">
                    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 dark:border-gray-800 pb-4">
                        <div>
                            <h3 id="fcm-settings-heading" class="text-base font-bold text-gray-900 dark:text-white">
                                Firebase Cloud Messaging (FCM HTTP v1 — 1-Second Instant Push)
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                Delivers instant lock-screen push alerts (New Leads, WhatsApp Replies, Assignments, Follow-ups &amp; Phone Campaigns) via Google Play Services even when the app is closed. Credentials are stored encrypted/private in your database and never committed to GitHub.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-3 py-1 text-[11px] font-bold {{ $fcmConfigured ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}">
                                {{ $fcmConfigured ? '● FCM Connected' : '○ Service Account Needed' }}
                            </span>
                            <span class="rounded-full bg-indigo-500/15 px-3 py-1 text-[11px] font-bold text-indigo-600 dark:text-indigo-400">
                                {{ number_format($fcmDevicesCount) }} Registered Phone(s)
                            </span>
                        </div>
                    </header>

                    @if($fcmConfigured)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/60 p-4 text-xs">
                            <div>
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Firebase Project ID</span>
                                <code class="font-mono font-bold text-gray-900 dark:text-white">{{ $fcmProjectId }}</code>
                            </div>
                            <div>
                                <span class="block text-[11px] font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Service Account Email</span>
                                <code class="break-all font-mono text-[11px] text-gray-800 dark:text-gray-200">{{ $fcmClientEmail }}</code>
                            </div>
                        </div>
                    @endif

                    @if($fcmDiagnostics)
                        <div role="status" aria-live="polite"
                             class="rounded-2xl p-3.5 text-xs font-medium border {{ !empty($fcmDiagnostics['ok']) ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-950/40 border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-300' }}">
                            {{ !empty($fcmDiagnostics['ok']) ? '✓ ' : '✕ ' }}{{ $fcmDiagnostics['message'] ?? '' }}
                        </div>
                    @endif

                    @if($fcmTestResult)
                        <div role="status" aria-live="polite"
                             class="rounded-2xl p-3.5 text-xs font-medium border {{ !empty($fcmTestResult['ok']) ? 'bg-indigo-50 dark:bg-indigo-950/40 border-indigo-300 dark:border-indigo-800 text-indigo-800 dark:text-indigo-300' : 'bg-amber-50 dark:bg-amber-950/40 border-amber-300 dark:border-amber-800 text-amber-800 dark:text-amber-300' }}">
                            {{ !empty($fcmTestResult['ok']) ? '🔔 ' : '⚠ ' }}{{ $fcmTestResult['message'] ?? '' }}
                        </div>
                    @endif

                    <form wire:submit="saveFcmCredentials" aria-labelledby="fcm-settings-heading" class="space-y-4">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="fcmJsonUpload" value="Upload Firebase Service Account (.json)" />
                                <input wire:model="fcmJsonUpload"
                                       id="fcmJsonUpload"
                                       name="fcm_json_upload"
                                       type="file"
                                       accept=".json,application/json"
                                       class="mt-1 block w-full rounded-xl border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/60 px-3.5 py-2.5 text-xs text-gray-700 dark:text-gray-200 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-indigo-500" />
                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    Select <code>leena-it-solutions-50777-firebase-adminsdk-*.json</code> from Firebase Console → Project Settings → Service Accounts.
                                </p>
                                <div wire:loading wire:target="fcmJsonUpload" class="mt-1 text-xs font-medium text-indigo-500">
                                    Reading JSON key file…
                                </div>
                                <x-input-error :messages="$errors->get('fcmJsonUpload')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="fcmServiceAccountJson" value="Or Paste Service Account JSON Contents" />
                                <textarea wire:model="fcmServiceAccountJson"
                                          id="fcmServiceAccountJson"
                                          name="fcm_service_account_json"
                                          rows="3"
                                          spellcheck="false"
                                          autocorrect="off"
                                          autocapitalize="none"
                                          class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 font-mono text-xs text-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:ring-indigo-500"
                                          placeholder='{"type":"service_account","project_id":"leena-it-solutions-50777", ...}'></textarea>
                                <x-input-error :messages="$errors->get('fcmServiceAccountJson')" class="mt-1" />
                            </div>
                        </div>

                        <footer class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button"
                                        wire:click="verifyFcmConnection"
                                        wire:loading.attr="disabled"
                                        class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 disabled:opacity-50">
                                    <span wire:loading.remove wire:target="verifyFcmConnection">Verify Google OAuth2 Token</span>
                                    <span wire:loading wire:target="verifyFcmConnection">Verifying…</span>
                                </button>

                                <button type="button"
                                        wire:click="sendFcmTestBroadcast"
                                        wire:loading.attr="disabled"
                                        class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2 text-xs font-semibold text-white shadow-sm disabled:opacity-50">
                                    <span wire:loading.remove wire:target="sendFcmTestBroadcast">🔔 Send Test FCM Push to Phones</span>
                                    <span wire:loading wire:target="sendFcmTestBroadcast">Sending FCM Push…</span>
                                </button>
                            </div>

                            <button type="submit"
                                    wire:loading.attr="disabled"
                                    wire:target="fcmJsonUpload,saveFcmCredentials"
                                    class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25 disabled:opacity-50">
                                <span wire:loading.remove wire:target="saveFcmCredentials">{{ $fcmConfigured ? 'Update FCM Service Account' : 'Save & Connect FCM' }}</span>
                                <span wire:loading wire:target="saveFcmCredentials">Connecting FCM…</span>
                            </button>
                        </footer>
                    </form>
                </article>
            </div>
        @endif
    </div>

    <!-- Modal: Create / Edit Staff -->
    <dialog wire:ignore.self
            x-data
            x-effect="$wire.showUserModal ? (!$el.open && $el.showModal()) : ($el.open && $el.close())"
            @close="$wire.showUserModal = false"
            aria-labelledby="staff-dialog-title"
            class="w-full max-w-lg rounded-3xl bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-gray-200 dark:border-gray-800 p-0 shadow-2xl">
        <form wire:submit="saveUser" class="p-6 sm:p-7 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-200 dark:border-gray-800 pb-3">
                <h1 id="staff-dialog-title" class="text-lg font-bold">{{ $editingUserId ? 'Edit Staff Member' : 'Add Staff Member' }}</h1>
                <button type="button" @click="$el.closest('dialog').close()" aria-label="Close modal" class="rounded-xl p-2 text-gray-400">✕</button>
            </div>

            <div>
                <x-input-label for="uName" value="Full Name *" />
                <x-text-input wire:model="uName" id="uName" name="name" type="text" class="mt-1 block w-full" required autofocus />
                <x-input-error :messages="$errors->get('uName')" class="mt-1" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="uEmail" value="Email *" />
                    <x-text-input wire:model="uEmail" id="uEmail" name="email" type="email" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('uEmail')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="uMobile" value="Mobile Number *" />
                    <x-text-input wire:model="uMobile" id="uMobile" name="mobile" type="text" inputmode="numeric" autocorrect="off" class="mt-1 block w-full font-mono" required />
                    <x-input-error :messages="$errors->get('uMobile')" class="mt-1" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="uRole" value="Role *" />
                    <select wire:model="uRole" id="uRole" name="role" class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        <option value="executive">Executive (Own Clients Only)</option>
                        <option value="manager">Manager (All Clients)</option>
                        <option value="admin">Admin (Full Control)</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="uPassword" value="{{ $editingUserId ? 'New Password (Optional)' : 'Password *' }}" />
                    <x-text-input wire:model="uPassword" id="uPassword" name="password" type="password" autocomplete="new-password" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('uPassword')" class="mt-1" />
                </div>
            </div>

            <label class="inline-flex items-center gap-2 cursor-pointer text-sm">
                <input type="checkbox" wire:model="uActive" name="is_active" class="rounded text-indigo-600" />
                <span>Account is active (allowed to log in on Web &amp; Flutter App)</span>
            </label>

            <div class="flex justify-end gap-3 pt-3 border-t border-gray-200 dark:border-gray-800">
                <button type="button" @click="$el.closest('dialog').close()" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold">Cancel</button>
                <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-5 py-2 text-xs font-semibold text-white">Save Staff</button>
            </div>
        </form>
    </dialog>
</div>
