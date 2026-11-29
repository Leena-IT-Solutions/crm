<?php

namespace Database\Seeders;

use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\ClientStatus;
use App\Models\MessageTemplate;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CrmMasterSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Corporate', 'slug' => 'corporate', 'color' => '#6366f1', 'description' => 'Private & enterprise corporate accounts'],
            ['name' => 'Retail', 'slug' => 'retail', 'color' => '#ec4899', 'description' => 'Retail shops & walk-in buyers'],
            ['name' => 'School / Institute', 'slug' => 'school-institute', 'color' => '#0ea5e9', 'description' => 'Schools, colleges, and coaching institutes'],
            ['name' => 'Wholesaler / Dealer', 'slug' => 'wholesaler-dealer', 'color' => '#f59e0b', 'description' => 'Bulk distributors and channel partners'],
            ['name' => 'Government / PSU', 'slug' => 'government-psu', 'color' => '#14b8a6', 'description' => 'Municipal, state, and central bodies'],
            ['name' => 'VIP / High Value', 'slug' => 'vip-high-value', 'color' => '#a855f7', 'description' => 'Priority high-ticket relationships'],
        ];

        foreach ($categories as $cat) {
            ClientCategory::updateOrCreate(['slug' => $cat['slug']], $cat + ['is_active' => true]);
        }

        $statuses = [
            ['name' => 'New', 'slug' => 'new', 'color' => '#3b82f6', 'segment_type' => 'open', 'sort_order' => 1, 'is_default' => true, 'is_final' => false],
            ['name' => 'Contacted', 'slug' => 'contacted', 'color' => '#8b5cf6', 'segment_type' => 'open', 'sort_order' => 2, 'is_default' => false, 'is_final' => false],
            ['name' => 'Interested', 'slug' => 'interested', 'color' => '#10b981', 'segment_type' => 'interested', 'sort_order' => 3, 'is_default' => false, 'is_final' => false],
            ['name' => 'Follow-up', 'slug' => 'follow-up', 'color' => '#f59e0b', 'segment_type' => 'interested', 'sort_order' => 4, 'is_default' => false, 'is_final' => false],
            ['name' => 'Not Interested', 'slug' => 'not-interested', 'color' => '#f97316', 'segment_type' => 'not_interested', 'sort_order' => 5, 'is_default' => false, 'is_final' => false],
            ['name' => 'Converted', 'slug' => 'converted', 'color' => '#059669', 'segment_type' => 'converted', 'sort_order' => 6, 'is_default' => false, 'is_final' => true],
            ['name' => 'Lost', 'slug' => 'lost', 'color' => '#ef4444', 'segment_type' => 'lost', 'sort_order' => 7, 'is_default' => false, 'is_final' => true],
            ['name' => 'Do Not Contact', 'slug' => 'do-not-contact', 'color' => '#6b7280', 'segment_type' => 'dnc', 'sort_order' => 8, 'is_default' => false, 'is_final' => true],
        ];

        foreach ($statuses as $st) {
            ClientStatus::updateOrCreate(['slug' => $st['slug']], $st + ['is_active' => true]);
        }

        $sources = [
            ['name' => 'Walk-in', 'slug' => 'walk-in', 'color' => '#10b981'],
            ['name' => 'Reference / Referral', 'slug' => 'reference', 'color' => '#6366f1'],
            ['name' => 'Website', 'slug' => 'website', 'color' => '#0ea5e9'],
            ['name' => 'WhatsApp Inquiry', 'slug' => 'whatsapp-inquiry', 'color' => '#22c55e'],
            ['name' => 'Social Media Ads', 'slug' => 'social-media-ads', 'color' => '#ec4899'],
            ['name' => 'Cold Call', 'slug' => 'cold-call', 'color' => '#f59e0b'],
            ['name' => 'Exhibition / Event', 'slug' => 'exhibition-event', 'color' => '#8b5cf6'],
        ];

        foreach ($sources as $src) {
            ClientSource::updateOrCreate(['slug' => $src['slug']], $src + ['is_active' => true]);
        }

        if (Schema::hasTable('message_templates')) {
            $templates = [
                [
                    'name' => 'Welcome Introduction (WhatsApp)',
                    'channel' => 'whatsapp',
                    'body' => 'Hello {name}, thank you for connecting with us! This is {executive}. Let us know a convenient time to discuss requirements for {company}.',
                ],
                [
                    'name' => 'Periodic Follow-up Check-in (WhatsApp)',
                    'channel' => 'whatsapp',
                    'body' => 'Hi {name}, hope everything is going great at {company}. Just checking in regarding our proposal—reply YES if you would like a quick callback today.',
                ],
                [
                    'name' => 'Follow-up Reminder (SMS)',
                    'channel' => 'sms',
                    'body' => 'Dear {name}, gentle follow-up from {executive} regarding your inquiry for {company}. Call or reply anytime for assistance.',
                ],
                [
                    'name' => 'Missed Call Follow-up (SMS)',
                    'channel' => 'sms',
                    'body' => 'Dear {name}, we tried reaching you on {mobile}. Please let us know a suitable time for a quick call. - {executive}',
                ],
            ];

            foreach ($templates as $tpl) {
                MessageTemplate::updateOrCreate(
                    ['name' => $tpl['name'], 'channel' => $tpl['channel']],
                    $tpl + ['is_active' => true]
                );
            }
        }

        if (Schema::hasTable('settings')) {
            $defaults = [
                'sms_provider' => ['log', 'sms'],
                'sms_sender_id' => ['CRMSMS', 'sms'],
                'whatsapp_provider' => ['log', 'whatsapp'],
                'whatsapp_verify_token' => ['crm_meta_verify_2026', 'whatsapp'],
                'default_followup_gap_days' => ['3', 'general'],
            ];
            foreach ($defaults as $key => [$val, $group]) {
                if (Setting::where('key', $key)->doesntExist()) {
                    Setting::set($key, $val, $group);
                }
            }
        }
    }
}
