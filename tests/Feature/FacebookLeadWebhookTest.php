<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\FollowUp;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacebookLeadWebhookTest extends TestCase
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
    }

    public function test_facebook_leads_webhook_verification_succeeds(): void
    {
        Setting::set('facebook_leads_verify_token', 'crm_meta_verify_2026', 'facebook');

        $this->get('/api/webhooks/facebook-leads?hub.mode=subscribe&hub.verify_token=crm_meta_verify_2026&hub.challenge=987654')
            ->assertOk()
            ->assertSee('987654');

        $this->get('/api/webhooks/facebook-leads?hub.mode=subscribe&hub.verify_token=wrong_token&hub.challenge=987654')
            ->assertStatus(403);
    }

    public function test_facebook_leadgen_webhook_fetches_from_graph_api_and_creates_client_category_and_follow_up(): void
    {
        Setting::set('facebook_page_access_token', 'fake_page_token_123', 'facebook');
        Setting::set('facebook_leads_default_category', 'Turf Booking', 'facebook');

        Http::fake([
            'https://graph.facebook.com/v20.0/lead_555*' => Http::response([
                'id' => 'lead_555',
                'ad_name' => 'Turf Owners - 0% Commission 30 Days Trial',
                'campaign_name' => 'Turf Owner Onboarding Mumbai',
                'field_data' => [
                    ['name' => 'full_name', 'values' => ['VikramDeshmukh']],
                    ['name' => 'phone_number', 'values' => ['+919820112233']],
                    ['name' => 'email', 'values' => ['vikram@arena.in']],
                    ['name' => 'city', 'values' => ['Mumbai']],
                    ['name' => 'what_is_your_turf_name_&_city?', 'values' => ['Vikram Box Cricket Arena, Andheri']],
                    ['name' => 'do_you_own_or_manage_a_sports_turf_/_box_cricket_venue?', 'values' => ['Yes, I own/manage an existing turf']],
                ],
            ], 200),
        ]);

        $this->postJson('/api/webhooks/facebook-leads', [
            'object' => 'page',
            'entry' => [
                [
                    'id' => 'page_1',
                    'changes' => [
                        [
                            'field' => 'leadgen',
                            'value' => [
                                'leadgen_id' => 'lead_555',
                                'page_id' => 'page_1',
                                'form_id' => 'form_99',
                            ],
                        ],
                    ],
                ],
            ],
        ])->assertOk()->assertJsonPath('processed', 1);

        $client = Client::where('mobile', '9820112233')->first();
        $this->assertNotNull($client);
        $this->assertSame('VikramDeshmukh', $client->name);
        $this->assertSame('Vikram Box Cricket Arena, Andheri', $client->company);
        $this->assertSame('Mumbai', $client->city);
        $this->assertTrue($client->categories()->where('name', 'Turf Booking')->exists());
        $this->assertTrue(FollowUp::where('client_id', $client->id)->where('status', 'pending')->exists());
    }

    public function test_external_website_lead_intake_creates_client_in_crm(): void
    {
        Setting::set('crm_intake_api_key', 'lits_crm_intake_2026', 'facebook');

        $this->withHeader('X-CRM-Webhook-Key', 'lits_crm_intake_2026')
            ->postJson('/api/webhooks/lead-intake', [
                'name' => 'Karan Malhotra',
                'mobile' => '9876501234',
                'email' => 'karan@skylinearena.com',
                'company' => 'Skyline Turf Thane',
                'city' => 'Thane',
                'source' => 'TurfBooking Website',
                'category' => 'Turf Booking',
                'notes' => 'Registered as a new Turf Owner on turf.infoleena.com',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('clients', [
            'mobile' => '9876501234',
            'company' => 'Skyline Turf Thane',
            'city' => 'Thane',
        ]);
    }

    public function test_facebook_lead_ads_testing_tool_dummy_data_is_ingested_cleanly(): void
    {
        Setting::set('facebook_page_access_token', 'fake_page_token_123', 'facebook');

        Http::fake([
            'https://graph.facebook.com/v20.0/4162706200526608*' => Http::response([
                'id' => '4162706200526608',
                'field_data' => [
                    ['name' => 'full_name', 'values' => ['<test lead: dummy data for full_name>']],
                    ['name' => 'phone_number', 'values' => ['<test lead: dummy data for phone_number>']],
                    ['name' => 'email', 'values' => ['test@fb.com']],
                ],
            ], 200),
        ]);

        $this->postJson('/api/webhooks/facebook-leads', [
            'object' => 'page',
            'entry' => [
                [
                    'id' => '113283797112947',
                    'changes' => [
                        [
                            'field' => 'leadgen',
                            'value' => [
                                'leadgen_id' => '4162706200526608',
                                'page_id' => '113283797112947',
                                'form_id' => '1119013791009976',
                            ],
                        ],
                    ],
                ],
            ],
        ])->assertOk()->assertJsonPath('processed', 1);

        $this->assertDatabaseHas('clients', [
            'mobile' => '9900526608',
            'name' => 'Meta Test Turf Lead #6608',
        ]);
    }

    public function test_permanent_page_token_exchange_saves_never_expiring_token_and_subscribes_page(): void
    {
        Http::fake([
            'https://graph.facebook.com/v20.0/oauth/access_token*' => Http::response([
                'access_token' => 'long_lived_user_token_60d',
                'token_type' => 'bearer',
                'expires_in' => 5184000,
            ], 200),
            'https://graph.facebook.com/v20.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => '113283797112947',
                        'name' => 'Leena IT Solutions',
                        'access_token' => 'permanent_never_expiring_page_token_xyz',
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v20.0/113283797112947/subscribed_apps*' => Http::response([
                'success' => true,
            ], 200),
        ]);

        $service = app(\App\Services\FacebookLeadSyncService::class);
        $res = $service->exchangeForPermanentPageToken('1522114082545120', 'secret_abc', 'short_user_token_1h');

        $this->assertTrue($res['ok']);
        $this->assertTrue($res['subscribed']);
        $this->assertSame('permanent_never_expiring_page_token_xyz', Setting::get('facebook_page_access_token'));
        $this->assertSame('113283797112947', Setting::get('facebook_page_id'));
        $this->assertSame('Leena IT Solutions', Setting::get('facebook_page_name'));
    }

    public function test_sync_facebook_leads_command_imports_missed_leads_idempotently_and_skips_dummy_test_leads(): void
    {
        Setting::set('facebook_page_access_token', 'permanent_page_token', 'facebook');

        Http::fake([
            'https://graph.facebook.com/v20.0/me/leadgen_forms*' => Http::response([
                'data' => [
                    [
                        'id' => '1119013791009976',
                        'name' => 'Turf Owner Onboarding Form',
                        'status' => 'ACTIVE',
                    ],
                ],
            ], 200),
            'https://graph.facebook.com/v20.0/1119013791009976/leads*' => Http::response([
                'data' => [
                    [
                        'id' => 'lead_real_2',
                        'created_time' => '2026-12-04T10:15:00+0000',
                        'field_data' => [
                            ['name' => 'full_name', 'values' => ['Rohan Patil']],
                            ['name' => 'phone_number', 'values' => ['+919822001122']],
                            ['name' => 'city', 'values' => ['Pune']],
                            ['name' => 'turf_name', 'values' => ['GreenBox Turf Pune']],
                        ],
                    ],
                    [
                        'id' => 'lead_real_1',
                        'created_time' => '2026-12-02T09:00:00+0000',
                        'field_data' => [
                            ['name' => 'full_name', 'values' => ['Amit Shah']],
                            ['name' => 'phone_number', 'values' => ['9833445566']],
                            ['name' => 'city', 'values' => ['Surat']],
                        ],
                    ],
                    [
                        'id' => 'lead_dummy_test',
                        'created_time' => '2026-11-30T00:25:00+0000',
                        'field_data' => [
                            ['name' => 'full_name', 'values' => ['<test lead: dummy data for full_name>']],
                            ['name' => 'phone_number', 'values' => ['<test lead: dummy data for phone_number>']],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->artisan('crm:sync-facebook-leads')->assertSuccessful();

        $this->assertSame(2, Client::count());
        $this->assertDatabaseHas('clients', ['mobile' => '9822001122', 'company' => 'GreenBox Turf Pune']);
        $this->assertDatabaseHas('clients', ['mobile' => '9833445566', 'name' => 'Amit Shah']);

        // Running sync again must be 100% idempotent (no duplicate clients or duplicate communications)
        $service = app(\App\Services\FacebookLeadSyncService::class);
        $secondRun = $service->syncLeadsFromFacebook();
        $this->assertSame(0, $secondRun['imported']);
        $this->assertSame(2, $secondRun['already_synced']);
        $this->assertSame(1, Client::where('mobile', '9822001122')->first()->communications()->count());
    }
}
