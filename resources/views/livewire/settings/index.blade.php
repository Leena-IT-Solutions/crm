<div>
    <header class="bg-white/80 dark:bg-gray-900/80 backdrop-blur border-b border-gray-200 dark:border-gray-800 sticky top-0 z-20">
        <div class="w-full py-5 px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-bold text-xl text-gray-900 dark:text-white leading-tight">
                        Team Roles &amp; Messaging Provider Settings
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Manage Admin, Manager, and Executive accounts (client visibility rules) and SMS / Meta WhatsApp API keys.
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
                {{ session('status_banner') }}
            </div>
        @endif

        <div class="border-b border-gray-200 dark:border-gray-800">
            <div role="tablist" aria-label="Settings sections" class="flex items-center gap-6">
                <button type="button" role="tab" aria-selected="{{ $tab === 'users' ? 'true' : 'false' }}" wire:click="setTab('users')"
                        class="pb-3 text-sm font-semibold {{ $tab === 'users' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                    Users &amp; Roles ({{ $users->count() }})
                </button>
                @if(auth()->user()->isAdmin())
                    <button type="button" role="tab" aria-selected="{{ $tab === 'providers' ? 'true' : 'false' }}" wire:click="setTab('providers')"
                            class="pb-3 text-sm font-semibold {{ $tab === 'providers' ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400' }}">
                        SMS &amp; WhatsApp API Credentials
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
        @else
            <form wire:submit="saveProviders" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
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

                <!-- Meta Facebook Lead Ads & External Website Lead Intake Card -->
                <div class="lg:col-span-2 rounded-3xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-gray-200 dark:border-gray-800 pb-3">
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Meta Facebook Lead Ads &amp; Website Lead Intake (TurfBooking)
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Automatically capture leads from Facebook Instant Lead Forms and turf.infoleena.com into CRM Clients &amp; Today's Follow-Ups.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="facebookPageAccessToken" value="Facebook Page Access Token (For Graph API Lead Fetch)" />
                            <x-text-input wire:model="facebookPageAccessToken" id="facebookPageAccessToken" name="facebook_page_access_token" type="password" autocomplete="off" class="mt-1 block w-full font-mono text-sm" placeholder="EAAG..." />
                            <p class="mt-1 text-[11px] text-gray-400">
                                Facebook Webhook URL: <code class="text-indigo-400">{{ url('/api/webhooks/facebook-leads') }}</code>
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

                        <div>
                            <x-input-label for="crmIntakeApiKey" value="Website Lead Intake API Key (X-CRM-Webhook-Key)" />
                            <x-text-input wire:model="crmIntakeApiKey" id="crmIntakeApiKey" name="crm_intake_api_key" type="text" autocorrect="off" autocapitalize="none" spellcheck="false" class="mt-1 block w-full font-mono text-sm" />
                            <p class="mt-1 text-[11px] text-gray-400">
                                Website Intake Endpoint: <code class="text-indigo-400">{{ url('/api/webhooks/lead-intake') }}</code>
                            </p>
                        </div>
                    </div>

                    <div class="pt-2 text-end">
                        <button type="submit" class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-2.5 text-xs font-semibold text-white shadow-md shadow-indigo-600/25">
                            Save Facebook &amp; Intake Settings
                        </button>
                    </div>
                </div>
            </form>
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
