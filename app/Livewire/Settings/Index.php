<?php

namespace App\Livewire\Settings;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $tab = 'users'; // users | providers

    // Staff Modal
    public bool $showUserModal = false;
    public ?int $editingUserId = null;
    public string $uName = '';
    public string $uEmail = '';
    public string $uMobile = '';
    public string $uRole = 'executive';
    public string $uPassword = '';
    public bool $uActive = true;

    // Provider Settings
    public string $smsProvider = 'log';
    public string $smsSenderId = 'CRMSMS';
    public string $msg91AuthKey = '';
    public string $msg91DefaultTemplateId = '';
    public string $fast2smsApiKey = '';

    public string $whatsappProvider = 'log';
    public string $whatsappPhoneNumberId = '';
    public string $whatsappAccessToken = '';
    public string $whatsappVerifyToken = 'crm_meta_verify_2026';

    // Facebook Lead Ads & External Lead Intake Settings
    public string $facebookPageAccessToken = '';
    public string $facebookLeadsVerifyToken = 'crm_meta_verify_2026';
    public string $facebookLeadsDefaultCategory = 'Turf Booking';
    public string $crmIntakeApiKey = 'lits_crm_intake_2026';

    public function mount(): void
    {
        if (! Auth::user()->canViewAllClients()) {
            abort(403);
        }

        $this->smsProvider = (string) Setting::get('sms_provider', 'log');
        $this->smsSenderId = (string) Setting::get('sms_sender_id', 'CRMSMS');
        $this->msg91AuthKey = (string) Setting::get('msg91_auth_key', '');
        $this->msg91DefaultTemplateId = (string) Setting::get('msg91_default_template_id', '');
        $this->fast2smsApiKey = (string) Setting::get('fast2sms_api_key', '');

        $this->whatsappProvider = (string) Setting::get('whatsapp_provider', 'log');
        $this->whatsappPhoneNumberId = (string) Setting::get('whatsapp_phone_number_id', '');
        $this->whatsappAccessToken = (string) Setting::get('whatsapp_access_token', '');
        $this->whatsappVerifyToken = (string) Setting::get('whatsapp_verify_token', 'crm_meta_verify_2026');

        $this->facebookPageAccessToken = (string) Setting::get('facebook_page_access_token', '');
        $this->facebookLeadsVerifyToken = (string) Setting::get('facebook_leads_verify_token', 'crm_meta_verify_2026');
        $this->facebookLeadsDefaultCategory = (string) Setting::get('facebook_leads_default_category', 'Turf Booking');
        $this->crmIntakeApiKey = (string) Setting::get('crm_intake_api_key', 'lits_crm_intake_2026');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['users', 'providers'], true)) {
            $this->tab = $tab;
        }
    }

    public function openCreateUser(): void
    {
        $this->resetValidation();
        $this->editingUserId = null;
        $this->uName = '';
        $this->uEmail = '';
        $this->uMobile = '';
        $this->uRole = 'executive';
        $this->uPassword = '';
        $this->uActive = true;
        $this->showUserModal = true;
    }

    public function openEditUser(int $id): void
    {
        $this->resetValidation();
        $u = User::findOrFail($id);
        $this->editingUserId = $u->id;
        $this->uName = $u->name;
        $this->uEmail = $u->email;
        $this->uMobile = (string) $u->mobile;
        $this->uRole = $u->role ?: 'executive';
        $this->uPassword = '';
        $this->uActive = $u->is_active;
        $this->showUserModal = true;
    }

    public function saveUser(): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only Admins can create or modify staff roles.');
        }

        $rules = [
            'uName' => ['required', 'string', 'max:255'],
            'uEmail' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingUserId)],
            'uMobile' => ['required', 'string', 'max:20', Rule::unique('users', 'mobile')->ignore($this->editingUserId)],
            'uRole' => ['required', 'in:admin,manager,executive'],
            'uPassword' => $this->editingUserId ? ['nullable', 'string', 'min:6'] : ['required', 'string', 'min:6'],
        ];
        $this->validate($rules);

        $data = [
            'name' => trim($this->uName),
            'email' => strtolower(trim($this->uEmail)),
            'mobile' => preg_replace('/[^0-9]/', '', $this->uMobile),
            'role' => $this->uRole,
            'is_active' => $this->uActive,
        ];

        if ($this->uPassword !== '') {
            $data['password'] = Hash::make($this->uPassword);
        }

        if ($this->editingUserId) {
            User::findOrFail($this->editingUserId)->update($data);
            session()->flash('status_banner', 'Staff account updated.');
        } else {
            $data['email_verified_at'] = now();
            User::create($data);
            session()->flash('status_banner', 'New staff account created.');
        }

        $this->showUserModal = false;
    }

    public function saveProviders(): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403);
        }

        Setting::set('sms_provider', $this->smsProvider, 'sms');
        Setting::set('sms_sender_id', trim($this->smsSenderId), 'sms');
        Setting::set('msg91_auth_key', trim($this->msg91AuthKey), 'sms');
        Setting::set('msg91_default_template_id', trim($this->msg91DefaultTemplateId), 'sms');
        Setting::set('fast2sms_api_key', trim($this->fast2smsApiKey), 'sms');

        Setting::set('whatsapp_provider', $this->whatsappProvider, 'whatsapp');
        Setting::set('whatsapp_phone_number_id', trim($this->whatsappPhoneNumberId), 'whatsapp');
        Setting::set('whatsapp_access_token', trim($this->whatsappAccessToken), 'whatsapp');
        Setting::set('whatsapp_verify_token', trim($this->whatsappVerifyToken), 'whatsapp');

        Setting::set('facebook_page_access_token', trim($this->facebookPageAccessToken), 'facebook');
        Setting::set('facebook_leads_verify_token', trim($this->facebookLeadsVerifyToken) ?: 'crm_meta_verify_2026', 'facebook');
        Setting::set('facebook_leads_default_category', trim($this->facebookLeadsDefaultCategory) ?: 'Turf Booking', 'facebook');
        Setting::set('crm_intake_api_key', trim($this->crmIntakeApiKey) ?: 'lits_crm_intake_2026', 'facebook');

        session()->flash('status_banner', 'SMS, WhatsApp & Facebook Lead Ads settings saved successfully.');
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'users' => User::withCount('assignedClients')->orderBy('name')->get(),
        ]);
    }
}
