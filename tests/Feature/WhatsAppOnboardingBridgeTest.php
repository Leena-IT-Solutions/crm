<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppOnboardingBridgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::create([
            'name' => 'Sandeep Rathod',
            'email' => 'sandeep198558@gmail.com',
            'mobile' => '9664588677',
            'role' => 'admin',
            'is_active' => true,
            'password' => bcrypt('password'),
        ]);

        Setting::set('turf_platform_url', 'https://turf.infoleena.com', 'facebook');
        Setting::set('crm_intake_api_key', 'lits_crm_intake_2026', 'facebook');
        Setting::set('whatsapp_auto_onboard_turf_leads', '1', 'whatsapp');
        Setting::set('whatsapp_provider', 'meta_cloud', 'whatsapp');
        Setting::set('whatsapp_phone_number_id', '1235536072981098', 'whatsapp');
        Setting::set('whatsapp_access_token', 'sys_wa_token_abc', 'whatsapp');
    }

    public function test_new_turf_booking_lead_automatically_triggers_whatsapp_turf_onboarding_invite(): void
    {
        Http::fake([
            'https://turf.infoleena.com/api/webhooks/whatsapp-onboarding/invite' => Http::response([
                'ok' => true,
                'session_id' => 10,
                'message' => 'WhatsApp onboarding prompt sent to 9820998877.',
            ], 200),
        ]);

        $this->withHeader('X-CRM-Webhook-Key', 'lits_crm_intake_2026')
            ->postJson('/api/webhooks/lead-intake', [
                'name' => 'Prashant Jadhav',
                'mobile' => '9820998877',
                'company' => 'Jadhav Box Cricket',
                'city' => 'Thane',
                'source' => 'Facebook Lead Ads',
                'category' => 'Turf Booking',
            ])
            ->assertCreated();

        Http::assertSent(function ($req) {
            return $req->url() === 'https://turf.infoleena.com/api/webhooks/whatsapp-onboarding/invite'
                && $req->header('X-CRM-Webhook-Key')[0] === 'lits_crm_intake_2026'
                && $req['mobile'] === '9820998877'
                && $req['use_template_first'] === true
                && $req['whatsapp_phone_number_id'] === '1235536072981098';
        });

        $client = Client::where('mobile', '9820998877')->firstOrFail();
        $this->assertTrue($client->communications()->where('channel', 'whatsapp')->where('direction', 'outbound')->exists());
    }

    public function test_inbound_whatsapp_reply_from_turf_owner_is_logged_in_crm_and_forwarded_to_turfbooking_bot(): void
    {
        Http::fake([
            'https://turf.infoleena.com/api/webhooks/whatsapp-onboarding*' => Http::response([
                'status' => 'PROCESSED',
                'processed' => 1,
            ], 200),
        ]);

        // Brand-new turf owner texts "Hi, want to onboard my box cricket turf" directly to WhatsApp Cloud API
        $this->postJson('/api/webhooks/whatsapp', [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'contacts' => [[
                            'wa_id' => '919811223344',
                            'profile' => ['name' => 'Nilesh Shinde'],
                        ]],
                        'messages' => [[
                            'from' => '919811223344',
                            'type' => 'text',
                            'text' => ['body' => 'Hi, I want to onboard my box cricket turf'],
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk();

        // Client is automatically created in CRM under Turf Booking category
        $client = Client::where('mobile', '9811223344')->first();
        $this->assertNotNull($client);
        $this->assertSame('Nilesh Shinde', $client->name);
        $this->assertTrue($client->categories()->where('name', 'Turf Booking')->exists());

        // And the WhatsApp message was forwarded to TurfBooking's Multi-Language Onboarding Bot
        Http::assertSent(function ($req) {
            return $req->url() === 'https://turf.infoleena.com/api/webhooks/whatsapp-onboarding'
                && ($req['payload']['from'] ?? '') === '919811223344';
        });
    }
}
