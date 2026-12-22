<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientStatus;
use App\Models\DeviceToken;
use App\Models\FollowUp;
use App\Models\MessageTemplate;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CrmMasterSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class CrmWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            UserSeeder::class,
            CrmMasterSeeder::class,
        ]);
    }

    public function test_sanctum_dual_login_by_email_and_mobile(): void
    {
        $resEmail = $this->postJson('/api/login', [
            'login' => 'sandeep198558@gmail.com',
            'password' => 'password',
        ]);
        $resEmail->assertOk()->assertJsonPath('status', true)->assertJsonStructure(['token', 'user']);

        $resMobile = $this->postJson('/api/login', [
            'login' => '9769409405',
            'password' => 'password',
        ]);
        $resMobile->assertOk()->assertJsonPath('user.name', 'Leena Adam');
    }

    public function test_multi_category_client_crud_and_any_all_filtering(): void
    {
        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        Sanctum::actingAs($admin);

        $catSchool = ClientCategory::where('slug', 'school-institute')->firstOrFail();
        $catVip = ClientCategory::where('slug', 'vip-high-value')->firstOrFail();
        $catRetail = ClientCategory::where('slug', 'retail')->firstOrFail();

        // Client 1: School + VIP (VIP primary)
        $res1 = $this->postJson('/api/clients', [
            'name' => 'St. Xavier Principal',
            'company' => 'St. Xavier School',
            'mobile' => '9811112222',
            'category_ids' => [$catSchool->id, $catVip->id],
            'primary_category_id' => $catVip->id,
            'deal_value' => 75000,
        ]);
        $res1->assertCreated()->assertJsonCount(2, 'client.categories');

        // Client 2: School only
        $this->postJson('/api/clients', [
            'name' => 'City High Admin',
            'mobile' => '9811113333',
            'category_ids' => [$catSchool->id],
        ])->assertCreated();

        // Filter Match ANY (School or VIP) -> 2 clients
        $anyRes = $this->getJson('/api/clients?' . http_build_query([
            'category_ids' => [$catSchool->id, $catVip->id],
            'category_match' => 'any',
        ]));
        $anyRes->assertOk()->assertJsonPath('clients.total', 2);

        // Filter Match ALL (School AND VIP) -> 1 client
        $allRes = $this->getJson('/api/clients?' . http_build_query([
            'category_ids' => [$catSchool->id, $catVip->id],
            'category_match' => 'all',
        ]));
        $allRes->assertOk()->assertJsonPath('clients.total', 1);

        // Duplicate check endpoint
        $dupRes = $this->postJson('/api/clients/check-duplicate', ['mobile' => '+91 98111-12222']);
        $dupRes->assertOk()->assertJsonPath('duplicate', true);

        // Dedicated category sync endpoint
        $client1Id = $res1->json('client.id');
        $this->postJson("/api/clients/{$client1Id}/categories", [
            'category_ids' => [$catRetail->id],
        ])->assertOk()->assertJsonCount(1, 'categories');
    }

    public function test_communications_0_to_9_rating_conversion_scoring_and_auto_segmentation(): void
    {
        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        Sanctum::actingAs($admin);

        $newStatus = ClientStatus::where('slug', 'new')->firstOrFail();
        $client = Client::create([
            'name' => 'Anand Joshi',
            'mobile' => '9922334455',
            'status_id' => $newStatus->id,
            'assigned_to' => $admin->id,
        ]);

        // Log a high-interest call rated 8/9 and chain a follow-up
        $commRes = $this->postJson("/api/clients/{$client->id}/communications", [
            'channel' => 'call',
            'direction' => 'outbound',
            'summary' => 'Very interested in corporate annual package',
            'outcome' => 'interested',
            'response_rating' => 8,
            'duration_seconds' => 185,
            'next_follow_up_at' => now()->format('Y-m-d H:i:s'),
            'follow_up_purpose' => 'Send final quotation',
        ]);

        $commRes->assertCreated()
            ->assertJsonPath('client_scores.interest_rating', 8);

        $client->refresh();
        $this->assertEquals(8, $client->interest_rating);
        $this->assertGreaterThanOrEqual(6, $client->conversion_score);
        $this->assertNotNull($client->suggested_status_id); // Suggests 'Interested'
        $this->assertNotNull($client->next_follow_up_at);

        // Confirm auto-segmentation suggestion & verify status history trail
        $this->postJson("/api/clients/{$client->id}/accept-suggestion")
            ->assertOk();

        $this->assertDatabaseHas('client_status_histories', [
            'client_id' => $client->id,
            'from_status_id' => $newStatus->id,
        ]);

        // Complete today's follow-up with rating 9/9
        $followUp = FollowUp::where('client_id', $client->id)->firstOrFail();
        $this->postJson("/api/follow-ups/{$followUp->id}/complete", [
            'remarks' => 'Approved quotation, ready to proceed',
            'outcome' => 'converted',
            'response_rating' => 9,
        ])->assertOk();

        $client->refresh();
        $this->assertEquals('Hot', $client->conversion_band);
    }

    public function test_periodic_campaigns_whatsapp_webhook_and_executive_isolation(): void
    {
        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        $exec = User::create([
            'name' => 'Sales Exec One',
            'email' => 'exec1@crm.local',
            'mobile' => '9000011111',
            'password' => 'password',
            'role' => 'executive',
            'is_active' => true,
        ]);

        $catCorp = ClientCategory::where('slug', 'corporate')->firstOrFail();
        $statusInterested = ClientStatus::where('slug', 'interested')->firstOrFail();

        $adminClient = Client::create([
            'name' => 'Admin Owned Lead',
            'mobile' => '9111122222',
            'whatsapp_number' => '9111122222',
            'status_id' => $statusInterested->id,
            'assigned_to' => $admin->id,
        ]);
        $adminClient->syncCategoriesWithPrimary([$catCorp->id]);

        $execClient = Client::create([
            'name' => 'Exec Owned Lead',
            'mobile' => '9333344444',
            'whatsapp_number' => '9333344444',
            'status_id' => $statusInterested->id,
            'assigned_to' => $exec->id,
        ]);
        $execClient->syncCategoriesWithPrimary([$catCorp->id]);

        // Executive can only see their own assigned client
        Sanctum::actingAs($exec);
        $this->getJson('/api/clients')
            ->assertOk()
            ->assertJsonPath('clients.total', 1)
            ->assertJsonPath('clients.data.0.name', 'Exec Owned Lead');
        $this->getJson("/api/clients/{$adminClient->id}")->assertForbidden();

        // Admin sees all 2 clients and can run WhatsApp & Call campaigns
        Sanctum::actingAs($admin);
        $this->getJson('/api/clients')->assertOk()->assertJsonPath('clients.total', 2);

        $tpl = MessageTemplate::where('channel', 'whatsapp')->firstOrFail();
        $waCampaign = Campaign::create([
            'name' => 'Corporate Check-in',
            'channel' => 'whatsapp',
            'template_id' => $tpl->id,
            'audience_filters' => ['category_ids' => [$catCorp->id]],
            'frequency' => 'weekly',
            'send_time' => '10:00',
            'start_at' => today(),
            'next_run_at' => now()->subMinute(),
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->artisan('crm:process-campaigns')->assertSuccessful();
        $this->assertEquals(2, $waCampaign->fresh()->messageLogs()->count());

        // Call-task campaign creates pending follow-ups
        $callCampaign = Campaign::create([
            'name' => 'Weekly Corporate Calls',
            'channel' => 'call',
            'audience_filters' => ['category_ids' => [$catCorp->id]],
            'frequency' => 'weekly',
            'send_time' => '11:00',
            'start_at' => today(),
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $this->postJson("/api/campaigns/{$callCampaign->id}/run-now")->assertOk();
        $this->assertEquals(2, FollowUp::where('campaign_id', $callCampaign->id)->count());

        // Meta WhatsApp Webhook verification & inbound reply logging
        $verifyToken = Setting::get('whatsapp_verify_token', 'crm_meta_verify_2026');
        $this->get("/api/webhooks/whatsapp?hub_mode=subscribe&hub_verify_token={$verifyToken}&hub_challenge=12345")
            ->assertOk()
            ->assertSee('12345');

        $this->postJson('/api/webhooks/whatsapp', [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'from' => '919333344444',
                            'text' => ['body' => 'Yes, please call me at 4 PM!'],
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk();

        $this->assertDatabaseHas('communications', [
            'client_id' => $execClient->id,
            'channel' => 'whatsapp',
            'direction' => 'inbound',
            'summary' => 'Yes, please call me at 4 PM!',
        ]);
    }

    public function test_all_crm_web_screens_render_cleanly(): void
    {
        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        $status = ClientStatus::where('slug', 'new')->firstOrFail();
        $client = Client::create([
            'name' => 'Web Render Check',
            'mobile' => '9876500001',
            'status_id' => $status->id,
            'assigned_to' => $admin->id,
        ]);

        $this->actingAs($admin);

        foreach ([
            '/dashboard',
            '/clients',
            "/clients/{$client->id}",
            '/clients/export',
            '/clients/import-template',
            '/follow-ups',
            '/follow-ups?tab=calendar',
            '/communications',
            '/templates',
            '/campaigns',
            '/reports',
            '/masters',
            '/settings',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }

        // Verify Add Client modal Livewire flow end-to-end
        $cat = ClientCategory::firstOrFail();
        Livewire::actingAs($admin)
            ->test(\App\Livewire\Clients\Index::class)
            ->call('openCreateModal')
            ->assertSet('showClientModal', true)
            ->set('formName', 'Livewire Modal Client')
            ->set('formMobile', '9844556677')
            ->call('toggleFormCategory', $cat->id)
            ->call('saveClient')
            ->assertHasNoErrors()
            ->assertSet('showClientModal', false);

        $this->assertDatabaseHas('clients', [
            'name' => 'Livewire Modal Client',
            'mobile' => '9844556677',
        ]);

        // Verify persistent 365-day session lifetime & keep-alive endpoint
        $this->assertGreaterThanOrEqual(525600, config('session.lifetime'));
        $this->getJson('/keep-alive')
            ->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonStructure(['csrf_token']);

        // Verify Dashboard renders Mobile App download link & Settings Mobile App tab works
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Download App (APK)')
            ->assertSee(route('app.download'));

        $this->get('/settings?tab=mobile_app')
            ->assertOk()
            ->assertSee('Publish / Update Android Mobile App');
    }

    public function test_mobile_app_portal_download_route_and_release_settings(): void
    {
        // Public login web portal and dedicated /app portal expose the download link without auth
        $this->get('/login')
            ->assertOk()
            ->assertSee('Download APK')
            ->assertSee(route('app.download'));

        $this->get('/app')
            ->assertOk()
            ->assertSee('Download Android APK')
            ->assertSee(route('app.download'));

        // Public JSON version check endpoint
        $this->getJson('/api/app-version')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('version_name', '1.4.0')
            ->assertJsonPath('version_code', 6)
            ->assertJsonPath('force_update', false)
            ->assertJsonPath('download_url', route('app.download'));

        // Admin can update release version metadata & force_update flag
        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        Livewire::actingAs($admin)
            ->test(\App\Livewire\Settings\Index::class)
            ->call('setTab', 'mobile_app')
            ->set('appVersionName', '1.5.0')
            ->set('appVersionCode', 7)
            ->set('appForceUpdate', true)
            ->set('appReleaseNotes', 'Faster lead sync and in-app auto-update.')
            ->call('saveMobileAppRelease')
            ->assertHasNoErrors();

        $this->assertEquals('1.5.0', Setting::get('app_version_name'));
        $this->assertEquals('7', Setting::get('app_version_code'));
        $this->assertEquals('1', Setting::get('app_force_update'));

        $this->getJson('/api/app-version')
            ->assertOk()
            ->assertJsonPath('version_name', '1.5.0')
            ->assertJsonPath('version_code', 7)
            ->assertJsonPath('force_update', true);

        // Public /download-app serves the bundled Android APK with proper MIME header & filename
        if (is_file(public_path('downloads/CRM-App.apk'))) {
            $dl = $this->get('/download-app');
            $dl->assertOk();
            $this->assertStringContainsString(
                'application/vnd.android.package-archive',
                (string) $dl->headers->get('Content-Type')
            );
            $this->assertStringContainsString(
                'CRM-v1.5.0.apk',
                (string) $dl->headers->get('Content-Disposition')
            );
            $this->assertEquals('1', Setting::get('app_download_count'));
        }
    }

    public function test_user_phone_and_api_dual_campaign_delivery_modes(): void
    {
        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        $exec = User::create([
            'name' => 'Phone Queue Exec',
            'email' => 'phone_exec@crm.local',
            'mobile' => '9000099999',
            'password' => 'password',
            'role' => 'executive',
            'is_active' => true,
        ]);

        $status = ClientStatus::where('slug', 'interested')->firstOrFail();
        $client1 = Client::create([
            'name' => 'Vikram Patil',
            'company' => 'Patil Sports Turf',
            'mobile' => '9822001100',
            'city' => 'Pune',
            'status_id' => $status->id,
            'assigned_to' => $exec->id,
        ]);
        $client2 = Client::create([
            'name' => 'Sneha Kulkarni',
            'company' => 'Kulkarni Academy',
            'mobile' => '9822002200',
            'city' => 'Mumbai',
            'status_id' => $status->id,
            'assigned_to' => $admin->id,
        ]);

        $tpl = MessageTemplate::where('channel', 'whatsapp')->firstOrFail();

        // Create a User's Phone WhatsApp campaign scoped to assigned_only
        Sanctum::actingAs($admin);
        $createRes = $this->postJson('/api/campaigns', [
            'name' => 'Personal WhatsApp Turf Outreach',
            'channel' => 'whatsapp',
            'delivery_mode' => 'user_phone',
            'sender_scope' => 'assigned_only',
            'template_id' => $tpl->id,
            'frequency' => 'weekly',
            'send_time' => '10:30',
            'start_at' => today()->format('Y-m-d'),
        ]);
        $createRes->assertCreated()
            ->assertJsonPath('campaign.delivery_mode', 'user_phone')
            ->assertJsonPath('campaign.sender_scope', 'assigned_only');

        $campaignId = $createRes->json('campaign.id');

        // Scheduled background run marks pending_phone_batch_at & notifies assignees without calling Cloud API
        $campaign = Campaign::findOrFail($campaignId);
        $campaign->update(['next_run_at' => now()->subMinute()]);
        $this->artisan('crm:process-campaigns')->assertSuccessful();

        $campaign->refresh();
        $this->assertNotNull($campaign->pending_phone_batch_at);
        $this->assertEquals(0, $campaign->messageLogs()->count());
        $this->assertGreaterThanOrEqual(1, $exec->notifications()->count());

        // Executive fetches their personalized phone queue (only sees their own assigned client1)
        Sanctum::actingAs($exec);
        $queueRes = $this->getJson("/api/campaigns/{$campaignId}/phone-queue");
        $queueRes->assertOk()
            ->assertJsonPath('summary.total', 1)
            ->assertJsonPath('summary.pending', 1)
            ->assertJsonPath('queue.0.client_id', $client1->id)
            ->assertJsonPath('queue.0.to', '919822001100');

        // Executive logs phone WhatsApp dispatch & completes batch
        $renderedBody = $queueRes->json('queue.0.message');
        $this->postJson("/api/campaigns/{$campaignId}/log-phone-dispatch", [
            'client_id' => $client1->id,
            'status' => 'sent',
            'to' => '919822001100',
            'body' => $renderedBody,
            'provider' => 'user_whatsapp_business',
            'complete_batch' => true,
        ])->assertOk();

        $this->assertDatabaseHas('message_logs', [
            'campaign_id' => $campaignId,
            'client_id' => $client1->id,
            'sent_by' => $exec->id,
            'provider' => 'user_whatsapp_business',
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('communications', [
            'client_id' => $client1->id,
            'user_id' => $exec->id,
            'channel' => 'whatsapp',
            'outcome' => 'message_sent',
        ]);

        // Re-fetching phone queue now marks client1 as already_sent_today = true
        $this->getJson("/api/campaigns/{$campaignId}/phone-queue")
            ->assertOk()
            ->assertJsonPath('summary.sent_today', 1)
            ->assertJsonPath('summary.pending', 0)
            ->assertJsonPath('queue.0.already_sent_today', true);

        // Admin can STILL force-run the same campaign via Official Cloud API on demand
        Sanctum::actingAs($admin);
        $this->postJson("/api/campaigns/{$campaignId}/run-now", ['force_api' => true])
            ->assertOk();
        $this->assertDatabaseHas('message_logs', [
            'campaign_id' => $campaignId,
            'client_id' => $client2->id,
            'status' => 'sent',
        ]);
    }

    public function test_mobile_notifications_for_new_leads_assignments_replies_and_read_controls(): void
    {
        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        $exec = User::create([
            'name' => 'Alert Exec',
            'email' => 'alert_exec@crm.local',
            'mobile' => '9111199999',
            'password' => 'password',
            'role' => 'executive',
            'is_active' => true,
        ]);

        // 1. External lead intake triggers new_lead notification to Admin
        $intakeKey = Setting::get('crm_intake_api_key', 'lits_crm_intake_2026');
        $this->postJson('/api/webhooks/lead-intake', [
            'name' => 'Rohan Arena Owner',
            'mobile' => '9833445566',
            'company' => 'Rohan Box Cricket',
            'city' => 'Thane',
            'source' => 'TurfBooking Website',
        ], ['X-CRM-Webhook-Key' => $intakeKey])->assertCreated();

        $this->assertGreaterThanOrEqual(1, $admin->unreadNotifications()->count());

        // 2. Admin assigns a client & follow-up to Executive -> Executive receives lead_assigned & follow_up_assigned
        Sanctum::actingAs($admin);
        $clientRes = $this->postJson('/api/clients', [
            'name' => 'Assigned Sports Club',
            'mobile' => '9833445577',
            'assigned_to' => $exec->id,
        ])->assertCreated();
        $assignedClientId = $clientRes->json('client.id');

        $this->postJson("/api/clients/{$assignedClientId}/follow-ups", [
            'due_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'channel' => 'call',
            'purpose' => 'Demo call with club manager',
            'user_id' => $exec->id,
        ])->assertCreated();

        // 3. Inbound WhatsApp reply from assigned client triggers whatsapp_reply notification to Executive
        $this->postJson('/api/webhooks/whatsapp', [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'from' => '919833445577',
                            'text' => ['body' => 'Please share pricing PDF!'],
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk();

        // 4. Executive fetches structured notifications, marks one read, marks all read, and clears read
        Sanctum::actingAs($exec);
        $notifRes = $this->getJson('/api/notifications');
        $notifRes->assertOk()
            ->assertJsonPath('unread_count', 3)
            ->assertJsonCount(3, 'notifications');

        $firstNotifId = $notifRes->json('notifications.0.id');
        $this->postJson("/api/notifications/{$firstNotifId}/read")
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        $this->postJson('/api/notifications/mark-read')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->deleteJson('/api/notifications/clear-read')
            ->assertOk();

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(0, 'notifications');
    }

    public function test_fcm_device_token_registration_and_http_v1_push_dispatch_with_stale_token_pruning(): void
    {
        // Generate an ephemeral RSA key pair in memory for RS256 JWT signing verification
        $pkey = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        $privateKeyPem = '';
        openssl_pkey_export($pkey, $privateKeyPem);

        Setting::set('fcm_service_account_json', (string) json_encode([
            'type' => 'service_account',
            'project_id' => 'test-crm-fcm-project',
            'client_email' => 'firebase-adminsdk@test-crm-fcm-project.iam.gserviceaccount.com',
            'private_key' => $privateKeyPem,
        ]), 'fcm');

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'ya29.fake_fcm_oauth_access_token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/v1/projects/test-crm-fcm-project/messages:send' => function ($request) {
                $token = $request['message']['token'] ?? '';
                if ($token === 'stale_uninstalled_fcm_token_1234567890') {
                    return Http::response([
                        'error' => [
                            'code' => 404,
                            'message' => 'Requested entity was not found.',
                            'status' => 'NOT_FOUND',
                            'details' => [['errorCode' => 'UNREGISTERED']],
                        ],
                    ], 404);
                }

                return Http::response(['name' => 'projects/test-crm-fcm-project/messages/0:12345'], 200);
            },
        ]);

        // 1. Login registers fcm_token automatically
        $loginRes = $this->postJson('/api/login', [
            'login' => 'sandeep198558@gmail.com',
            'password' => 'password',
            'device_name' => 'Vivo CRM Phone',
            'fcm_token' => 'live_vivo_fcm_token_abcdefghijklmnopqrstuvwxyz',
            'device_type' => 'android',
        ])->assertOk();

        $this->assertDatabaseHas('device_tokens', [
            'device_token' => 'live_vivo_fcm_token_abcdefghijklmnopqrstuvwxyz',
            'device_type' => 'android',
        ]);

        $admin = User::where('email', 'sandeep198558@gmail.com')->firstOrFail();
        Sanctum::actingAs($admin);

        // 2. Register a second (stale) token via POST /api/device-token
        $this->postJson('/api/device-token', [
            'device_token' => 'stale_uninstalled_fcm_token_1234567890',
            'device_type' => 'android',
            'device_name' => 'Old Phone',
        ])->assertOk()->assertJsonPath('fcm_configured', true);

        $this->assertSame(2, DeviceToken::where('user_id', $admin->id)->count());

        // 3. Incoming Website/Facebook lead automatically dispatches FCM HTTP v1 push via NotificationSent listener
        //    and prunes the UNREGISTERED 404 token!
        $intakeKey = Setting::get('crm_intake_api_key', 'lits_crm_intake_2026');
        $this->postJson('/api/webhooks/lead-intake', [
            'name' => 'Instant FCM Lead',
            'mobile' => '9876501234',
            'source' => 'Facebook Lead Ads',
        ], ['X-CRM-Webhook-Key' => $intakeKey])->assertCreated();

        $this->assertDatabaseHas('device_tokens', [
            'device_token' => 'live_vivo_fcm_token_abcdefghijklmnopqrstuvwxyz',
        ]);
        $this->assertDatabaseMissing('device_tokens', [
            'device_token' => 'stale_uninstalled_fcm_token_1234567890',
        ]);

        // 4. POST /api/notifications/test-push delivers live test push
        $this->postJson('/api/notifications/test-push')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('sent', 1);

        // 5. DELETE /api/device-token unregisters cleanly on logout
        $this->deleteJson('/api/device-token', [
            'device_token' => 'live_vivo_fcm_token_abcdefghijklmnopqrstuvwxyz',
        ])->assertOk();

        $this->assertSame(0, DeviceToken::where('user_id', $admin->id)->count());
        unset($loginRes);
    }
}
