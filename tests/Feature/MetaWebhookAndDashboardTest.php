<?php

namespace Tests\Feature;

use App\Jobs\ProcessMetaWebhookMessage;
use App\Livewire\AdminManagement;
use App\Livewire\BotSettingsManager;
use App\Livewire\ConversationMonitor;
use App\Livewire\StyleAnalyzer;
use App\Livewire\TemplateManager;
use App\Models\BotSetting;
use App\Models\Conversation;
use App\Models\ReplyTemplate;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class MetaWebhookAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        config([
            'services.meta.verify_token' => 'ascents_secret_verify_token',
            'services.meta.page_access_token' => 'meta_page_token_test_123',
            'services.meta.graph_version' => 'v21.0',
            'services.meta.app_secret' => 'meta_app_secret_test_123',
            'services.gemini.api_key' => 'gemini_key_test_123',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);
    }

    /**
     * Post a webhook payload signed with a valid X-Hub-Signature-256 HMAC header.
     */
    protected function postSignedMetaWebhook(array $payload)
    {
        $rawBody = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = 'sha256='.hash_hmac('sha256', $rawBody, (string) config('services.meta.app_secret'));

        return $this->call(
            'POST',
            '/api/webhook/meta',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $signature,
            ],
            $rawBody
        );
    }

    public function test_meta_webhook_verification_succeeds_with_valid_token(): void
    {
        $response = $this->get('/api/webhook/meta?hub.mode=subscribe&hub.verify_token=ascents_secret_verify_token&hub.challenge=987654321');

        $response->assertStatus(200);
        $this->assertSame('987654321', $response->getContent());
    }

    public function test_meta_webhook_verification_rejects_invalid_token(): void
    {
        $response = $this->get('/api/webhook/meta?hub.mode=subscribe&hub.verify_token=wrong_token&hub.challenge=987654321');

        $response->assertStatus(403);
    }

    public function test_meta_webhook_ignores_echo_and_delivery_events(): void
    {
        Http::fake();

        $response = $this->postSignedMetaWebhook([
            'object' => 'page',
            'entry' => [
                [
                    'messaging' => [
                        [
                            'sender' => ['id' => 'PSID_ECHO_1'],
                            'message' => [
                                'is_echo' => true,
                                'text' => 'Echo message from page',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertSame('EVENT_RECEIVED', $response->getContent());
        $this->assertDatabaseMissing('conversations', ['sender_psid' => 'PSID_ECHO_1']);
        Http::assertNothingSent();
    }

    public function test_meta_webhook_fetches_and_caches_customer_first_name_and_personalizes_prompt_and_templates(): void
    {
        Cache::forget('meta_psid_first_name:PSID_CLIENT_100');

        Http::fake([
            'graph.facebook.com/v21.0/PSID_CLIENT_100*' => Http::response([
                'first_name' => 'Bianca',
                'last_name' => 'Santos',
                'id' => 'PSID_CLIENT_100',
            ], 200),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Hello {name}! Our Tier 2 (100 Pax) Custom Perfume Bar starts at ₱13,500 for 10ml bottles. ✨'],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/messages*' => Http::response([
                'recipient_id' => 'PSID_CLIENT_100',
                'message_id' => 'm_123',
            ], 200),
        ]);

        $response = $this->postSignedMetaWebhook([
            'object' => 'page',
            'entry' => [
                [
                    'messaging' => [
                        [
                            'sender' => ['id' => 'PSID_CLIENT_100'],
                            'recipient' => ['id' => 'PAGE_1'],
                            'timestamp' => 1730000000,
                            'message' => [
                                'mid' => 'm_incoming_1',
                                'text' => 'Hi! How much is your 100 pax perfume booth?',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(200);
        $this->assertSame('EVENT_RECEIVED', $response->getContent());

        // Verify PSID -> first_name lookup was cached for 24h
        $this->assertSame('Bianca', Cache::get('meta_psid_first_name:PSID_CLIENT_100'));

        $conversation = Conversation::where('sender_psid', 'PSID_CLIENT_100')->first();
        $this->assertNotNull($conversation);
        $this->assertSame('Bianca Santos', $conversation->client_name);
        $this->assertEquals(2, $conversation->messages()->count());

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent')) {
                return false;
            }

            $systemInstruction = (string) data_get($request->data(), 'systemInstruction.parts.0.text', '');
            $expectedToday = "Today's Date: ".now('Asia/Manila')->format('F j, Y');

            return str_contains($systemInstruction, $expectedToday)
                && str_contains($systemInstruction, "The customer's name is Bianca. Greet them naturally using their first name (e.g. 'Hello Bianca!'). NEVER use generic pet names like 'love', 'dear', or 'babe'.")
                && str_contains($systemInstruction, 'NEVER USE ASTERISKS (*)')
                && str_contains($systemInstruction, '### 1B. INITIAL CLIENT MESSAGE RULE')
                && str_contains($systemInstruction, '### 1C. PRICE VISIBILITY & PACKAGE DETAILS RULE')
                && str_contains($systemInstruction, 'MIXED / COMBINED PACKAGE QUOTATION RULE')
                && str_contains($systemInstruction, 'MULTIPLE SEPARATE QUOTATIONS TO COMPARE OPTIONS')
                && str_contains($systemInstruction, 'ALWAYS SEND INCLUSIONS & BOTTLE SAMPLE PHOTO ON THE NEXT CHAT BOX AFTER QUOTATION')
                && str_contains($systemInstruction, '200+ pax (including 300, 500, 700 pax)')
                && str_contains($systemInstruction, 'Client Asks for Our Address / Pick-Up or Company Details')
                && str_contains($systemInstruction, 'Client Asks Us to Join a Group Chat')
                && str_contains($systemInstruction, 'Client Asks for Email / Formal Copy of Quotation or Sample Contract')
                && str_contains($systemInstruction, '### 5C. RETAIL / SINGLE PERFUME PURCHASE RULE')
                && str_contains($systemInstruction, 'based in Cavite and catering to Metro Manila and South areas around Cavite')
                && str_contains($systemInstruction, '### 5D. BOOTH SIZE / DIMENSIONS RULE')
                && str_contains($systemInstruction, 'DO NOT RESEND QUOTATION ON NON-PRICING DETAIL UPDATES')
                && str_contains($systemInstruction, 'NEVER trigger handover on "how to book?" or general booking questions if NO quotation has been sent yet!')
                && str_contains($systemInstruction, 'IF THE DATE DOES NOT QUALIFY (less than 3 months away) OR NO EVENT DATE IS GIVEN YET: DO NOT MENTION THE EARLY BIRD DISCOUNT AT ALL.')
                && str_contains($systemInstruction, '### OFFICIAL REPLY TEMPLATES & TONE EXAMPLES')
                && str_contains($systemInstruction, 'Perfume Bar Packages & Rates (5ml / 10ml / 30ml)')
                && str_contains($systemInstruction, 'Hello Bianca! ✨ Welcome to áscents FRAGRANCE')
                && ! str_contains($systemInstruction, '{name}')
                && data_get($request->data(), 'contents.0.role') === 'user'
                && data_get($request->data(), 'contents.0.parts.0.text') === 'Hi! How much is your 100 pax perfume booth?';
        });

        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v21.0/me/messages'
                && $request->hasHeader('Authorization', 'Bearer meta_page_token_test_123')
                && data_get($request->data(), 'recipient.id') === 'PSID_CLIENT_100'
                && data_get($request->data(), 'messaging_type') === 'RESPONSE'
                && str_contains((string) data_get($request->data(), 'message.text'), 'Hello Bianca!');
        });
    }

    public function test_meta_webhook_respects_paused_for_human_and_global_kill_switch(): void
    {
        Http::fake([
            'graph.facebook.com/v21.0/PSID_PAUSED_USER*' => Http::response([
                'first_name' => 'Paused',
                'last_name' => 'Client',
            ], 200),
        ]);

        $pausedConv = Conversation::create([
            'sender_psid' => 'PSID_PAUSED_USER',
            'platform' => 'messenger',
            'is_paused_for_human' => true,
        ]);

        $this->postSignedMetaWebhook([
            'object' => 'page',
            'entry' => [
                [
                    'messaging' => [
                        [
                            'sender' => ['id' => 'PSID_PAUSED_USER'],
                            'message' => ['text' => 'Are you there?'],
                        ],
                    ],
                ],
            ],
        ])->assertStatus(200);

        $this->assertEquals(1, $pausedConv->messages()->count());
        $this->assertSame('user', $pausedConv->messages()->first()->role);
        $this->assertSame('Are you there?', $pausedConv->messages()->first()->content);
        $this->assertSame('Paused Client', $pausedConv->fresh()->client_name);

        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'generativelanguage.googleapis.com'));
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/me/messages'));
    }

        public function test_dashboard_and_livewire_components_work(): void
        {
            // Guests are redirected to /login for protected routes, while public routes remain accessible
            $this->get('/dashboard')->assertRedirect('/login');
            $this->get('/team')->assertRedirect('/login');
            $this->get('/register')->assertStatus(404);
            $this->get('/login')
                ->assertStatus(200)
                ->assertDontSee('Continue with Facebook');

            $this->get('/privacy-policy')
                ->assertStatus(200)
                ->assertSee('Privacy Policy')
                ->assertSee('solely for responding to your event inquiries');

            $this->getJson('/health')
                ->assertStatus(200)
                ->assertJson([
                    'status' => 'ok',
                    'service' => 'ascents-fragrance-bot',
                ]);

            $admin = User::first();
            $this->assertNotNull($admin);

            $this->actingAs($admin)
                ->get('/dashboard')
                ->assertStatus(200)
                ->assertSee('ascents-logo.png')
                ->assertSee('áscents FRAGRANCE');

            $this->actingAs($admin)
                ->get('/team')
                ->assertStatus(200)
                ->assertSee('ascents-logo.png')
                ->assertSee('App Roles');

            Livewire::actingAs($admin)
                ->test(BotSettingsManager::class)
                ->assertSet('isEnabled', true)
                ->call('requestToggleConfirmation')
                ->assertSet('showToggleConfirmModal', true)
                ->call('cancelToggleConfirmation')
                ->assertSet('showToggleConfirmModal', false)
                ->assertSet('isEnabled', true)
                ->call('requestToggleConfirmation')
                ->call('confirmToggleBotStatus')
                ->assertSet('showToggleConfirmModal', false)
                ->assertSet('isEnabled', false);

            $this->assertFalse(BotSetting::current()->fresh()->is_enabled);

            $conversation = Conversation::create([
                'sender_psid' => 'PSID_TEST_MARIA',
                'client_name' => 'Maria Santos',
                'client_username' => 'maria.santos',
                'platform' => 'messenger',
                'is_paused_for_human' => false,
            ]);
            Conversation::create([
                'sender_psid' => 'IG_TEST_CAMILLE',
                'client_name' => 'Camille Reyes',
                'client_username' => 'camille.reyes',
                'platform' => 'instagram',
                'is_paused_for_human' => true,
            ]);
            $initialPaused = $conversation->is_paused_for_human;

            Http::fake([
                'graph.facebook.com/v21.0/me/custom_labels*' => Http::response([
                    'data' => [
                        ['id' => 'LBL_HUMAN_TAKEOVER_1', 'page_label_name' => 'Human Takeover'],
                    ],
                ], 200),
                'graph.facebook.com/v21.0/*' => Http::response(['success' => true], 200),
            ]);

            Livewire::actingAs($admin)
                ->test(ConversationMonitor::class)
                ->assertSee('Maria Santos')
                ->assertSee('Camille Reyes')
                ->assertDontSee('Pause AI')
                ->set('search', '@camille.reyes')
                ->assertSee('Camille Reyes')
                ->assertDontSee('Maria Santos')
                ->set('search', '')
                ->call('requestTakeoverConfirmation', $conversation->id)
                ->assertSet('showTakeoverConfirmModal', true)
                ->call('cancelTakeoverConfirmation')
                ->assertSet('showTakeoverConfirmModal', false)
                ->assertSet('pendingTakeoverConversationId', null)
                ->call('requestTakeoverConfirmation', $conversation->id)
                ->call('confirmTakeoverToggle')
                ->assertSet('showTakeoverConfirmModal', false)
                ->assertDispatched('conversation-takeover-updated', id: $conversation->id, isPaused: ! $initialPaused);

            $this->assertSame(! $initialPaused, $conversation->fresh()->is_paused_for_human);

            // Thread JSON endpoint requires authentication and returns latest messages cleanly
            auth()->logout();
            $this->get(route('conversations.messages', $conversation))
                ->assertRedirect('/login');

            $this->actingAs($admin)
                ->getJson(route('conversations.messages', ['conversation' => $conversation, 'limit' => 10]))
                ->assertOk()
                ->assertJsonPath('conversation.id', $conversation->id)
                ->assertJsonPath('conversation.is_paused_for_human', ! $initialPaused)
                ->assertJsonStructure([
                    'conversation' => ['id', 'display_name', 'initials', 'platform', 'sender_psid', 'is_paused_for_human', 'messages_count', 'last_activity'],
                    'messages',
                    'has_more',
                    'older_url',
                ]);
        }

        public function test_admin_management_adds_person_and_prevents_self_deletion(): void
        {
            $owner = User::firstOrFail();

            // Add an invited developer via AdminManagement modal
        Livewire::actingAs($owner)
            ->test(AdminManagement::class)
            ->call('openAddModal')
            ->set('name', 'Camille Dev')
            ->set('email', 'camille@ascentsfragrance.com')
            ->set('role', 'developer')
            ->call('addPerson')
            ->assertSet('showAddModal', false);

        $invited = User::where('email', 'camille@ascentsfragrance.com')->first();
        $this->assertNotNull($invited);
        $this->assertSame('developer', $invited->role);

        // Owner cannot delete themselves
        Livewire::actingAs($owner)
            ->test(AdminManagement::class)
            ->call('removePerson', $owner->id)
            ->assertSee('You cannot remove your own currently signed-in administrator account.');

        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_facebook_oauth_callback_verifies_invited_email(): void
    {
        // When FACEBOOK_LOGIN_ENABLED=false, direct OAuth routes must return 404
        $this->get('/auth/facebook')->assertStatus(404);
        $this->get('/auth/facebook/callback')->assertStatus(404);

        config(['services.facebook.login_enabled' => true]);

        $invited = User::create([
            'name' => 'Camille Dev',
            'email' => 'camille@ascentsfragrance.com',
            'role' => 'developer',
            'status' => 'active',
            'password' => null,
        ]);

        // Test Facebook OAuth rejection for uninvited email
        $uninvitedFbUser = Mockery::mock(SocialiteUser::class);
        $uninvitedFbUser->shouldReceive('getEmail')->andReturn('stranger@example.com');
        $uninvitedFbUser->shouldReceive('getId')->andReturn('FB_STRANGER_999');
        $uninvitedFbUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.jpg');

        Socialite::shouldReceive('driver->user')->once()->andReturn($uninvitedFbUser);

        $this->get('/auth/facebook/callback')
            ->assertRedirect('/login')
            ->assertSessionHas('oauth_error', 'Access denied. Your email has not been invited by an administrator.');

        // Test Facebook OAuth success for invited email
        $invitedFbUser = Mockery::mock(SocialiteUser::class);
        $invitedFbUser->shouldReceive('getEmail')->andReturn('camille@ascentsfragrance.com');
        $invitedFbUser->shouldReceive('getId')->andReturn('FB_CAMILLE_123');
        $invitedFbUser->shouldReceive('getAvatar')->andReturn('https://example.com/camille.jpg');

        Socialite::shouldReceive('driver->user')->once()->andReturn($invitedFbUser);

        $this->get('/auth/facebook/callback')
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($invited);
        $this->assertSame('FB_CAMILLE_123', $invited->fresh()->facebook_id);
    }

    public function test_template_manager_crud_bulk_import_and_artisan_seeder_command(): void
    {
        $this->artisan('bot:seed-templates --fresh')
            ->assertExitCode(0);

        $this->assertGreaterThanOrEqual(4, ReplyTemplate::count());

        // Test Bulk Import / Paste modal with `title | trigger_keyword | content`
        $bulkPayload = <<<'TEXT'
Tagaytay OOTF FAQ | When client asks for Tagaytay out-of-town fee | Hello {name}! ✨ Tagaytay OOTF is ₱1,500.
Rush Booking Policy | When client asks about rush bookings | Hello {name}! ✨ We accept rush bookings up to 5 days prior.
TEXT;

        $admin = User::where('role', 'admin')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(TemplateManager::class)
            ->call('openBulkImportModal')
            ->set('bulkImportText', $bulkPayload)
            ->call('processBulkImport')
            ->assertSet('showBulkImportModal', false);

        $template = ReplyTemplate::where('title', 'Tagaytay OOTF FAQ')->first();
        $this->assertNotNull($template);
        $this->assertTrue($template->is_active);

        $compiled = ReplyTemplate::appendActiveTemplatesToPrompt('Base Prompt', 'Camille');
        $this->assertStringContainsString('### OFFICIAL REPLY TEMPLATES & TONE EXAMPLES', $compiled);
        $this->assertStringContainsString('Hello Camille! ✨ Tagaytay OOTF is ₱1,500.', $compiled);

        // Mute the template and ensure it is no longer injected
        Livewire::actingAs($admin)
            ->test(TemplateManager::class)
            ->call('toggleActive', $template->id);

        $this->assertFalse($template->fresh()->is_active);
        $this->assertStringNotContainsString('Tagaytay OOTF is ₱1,500.', ReplyTemplate::appendActiveTemplatesToPrompt('Base Prompt', 'Camille'));
    }

    public function test_style_analyzer_fetches_meta_threads_extracts_ruleset_and_saves_to_system_prompt(): void
    {
        Http::fake([
            'graph.facebook.com/v21.0/me/conversations*' => Http::response([
                'data' => [
                    [
                        'id' => 't_101',
                        'messages' => [
                            'data' => [
                                [
                                    'message' => 'Hello Maria! ✨ Tier 2 (100 Pax) is ₱13,500 po 🤍',
                                    'from' => ['name' => 'áscents FRAGRANCE', 'id' => 'PAGE_1'],
                                    'created_time' => '2026-11-03T10:01:00+0000',
                                ],
                                [
                                    'message' => 'Hm po for 100 pax wedding?',
                                    'from' => ['name' => 'Maria Clara', 'id' => 'USER_1'],
                                    'created_time' => '2026-11-03T10:00:00+0000',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => "### EXTRACTED TONE & FAQ RULESET (FROM PAST CHATS)\n- Greet clients by first name (e.g. 'Hello Maria! ✨')\n- Use warm Taglish with 'po' and '🤍'.",
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $admin = User::where('role', 'admin')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(StyleAnalyzer::class)
            ->call('fetchFromMetaGraphApi')
            ->assertSee('Successfully fetched recent conversation threads')
            ->call('analyzeStyle')
            ->assertSet('extractedRuleset', "### EXTRACTED TONE & FAQ RULESET (FROM PAST CHATS)\n- Greet clients by first name (e.g. 'Hello Maria! ✨')\n- Use warm Taglish with 'po' and '🤍'.")
            ->call('saveRulesetToSystemPrompt', 'append')
            ->assertDispatched('system-prompt-updated');

        $updatedPrompt = BotSetting::current()->fresh()->system_prompt;
        $this->assertStringContainsString('### EXTRACTED TONE & FAQ RULESET (FROM PAST CHATS)', $updatedPrompt);
        $this->assertStringContainsString("Greet clients by first name (e.g. 'Hello Maria! ✨')", $updatedPrompt);
    }

    public function test_prompt_sandbox_supports_multi_turn_thread_handover_and_reset(): void
    {
        $admin = User::firstOrFail();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => 'Hi Maria! Our Premium 10ml for 100 pax is ₱11,000.']]],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => "Hello Maria! I've flagged your conversation for our Booking Coordinator. [HUMAN_HANDOVER_REQUIRED]"]]],
                    ]],
                ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(BotSettingsManager::class, ['mode' => 'sandbox'])
            ->set('sandboxCustomerName', 'Maria')
            ->set('sandboxPrompt', 'How much is 100 pax Premium?')
            ->call('testPrompt')
            ->assertSet('sandboxPrompt', '')
            ->assertSet('sandboxHumanTakeover', false)
            ->assertCount('sandboxMessages', 2)
            ->set('sandboxPrompt', 'Great, I want to pay the 50% downpayment now!')
            ->call('testPrompt')
            ->assertSet('sandboxHumanTakeover', true)
            ->assertCount('sandboxMessages', 4)
            // Sending another message while Human Takeover is active should NOT call Gemini again
            ->set('sandboxPrompt', 'Hello, anyone there?')
            ->call('testPrompt')
            ->assertCount('sandboxMessages', 5)
            ->assertSee('Human Takeover is active on this test thread')
            ->call('resetSandbox')
            ->assertCount('sandboxMessages', 0)
            ->assertSet('sandboxHumanTakeover', false);

        Http::assertSentCount(2);
    }

    public function test_initial_inquiry_splits_into_separate_chat_boxes_and_sequenced_images(): void
    {
        $multiBubbleReply = <<<'REPLY'
Hi! ✨ thank you for your message! Can we please ask for the following details so we can assist you better:

Type of event:
Date & Time:
Location/ Venue:
No. of pax:
Package:

[NEXT_CHAT]

Hi {name}! Packages start at 3,900php! Would you like a detailed price list? Kindly click the link here for more details.

Rates and Packages:
https://tinyurl.com/mv92jn8f

✨ Please note that our rates are subject to change. Booking early allows you to lock in our lowest rates before prices increase.✨

[SEND_CATALOG_COVER]

[NEXT_CHAT]

Hi {name} 👋 I'm Neil, here's the package for your review, just let me know po which package you prefer and we can make a quotation po for you 😊 Thank you!

[SEND_PACKAGE_IMAGES]
REPLY;

        $segments = ReplyTemplate::parseReplySegments(
            ReplyTemplate::replaceNamePlaceholders($multiBubbleReply, 'Maria')
        );

        $this->assertCount(5, $segments);
        $this->assertSame('text', $segments[0]['type']);
        $this->assertStringContainsString('Type of event:', $segments[0]['content']);
        $this->assertSame('text', $segments[1]['type']);
        $this->assertStringContainsString('Hi Maria! Packages start at 3,900php!', $segments[1]['content']);
        $this->assertSame('catalog_cover', $segments[2]['type']);
        $this->assertSame('text', $segments[3]['type']);
        $this->assertStringContainsString("Hi Maria 👋 I'm Neil", $segments[3]['content']);
        $this->assertSame('package_images', $segments[4]['type']);

        // Verify [SEND_SCENTS_IMAGE] splits into text + scents_image segment and renders best-seller-scents.jpg
        $testerReply = "Hello {name}! ✨ Yes, we can give a 10 pcs 5ml tester kit! Kindly share your Lalamove details (delivery shouldered by client). [SEND_SCENTS_IMAGE]";
        $testerSegments = ReplyTemplate::parseReplySegments(
            ReplyTemplate::replaceNamePlaceholders($testerReply, 'Maria')
        );

        $this->assertCount(2, $testerSegments);
        $this->assertSame('text', $testerSegments[0]['type']);
        $this->assertSame('scents_image', $testerSegments[1]['type']);

        // Verify sandbox splits the single Gemini reply into distinct chatbox items & single scents image
        $admin = User::firstOrFail();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => $multiBubbleReply]]],
                    ]],
                ], 200)
                ->push([
                    'candidates' => [[
                        'content' => ['parts' => [['text' => $testerReply]]],
                    ]],
                ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(BotSettingsManager::class, ['mode' => 'sandbox'])
            ->set('sandboxCustomerName', 'Maria')
            ->set('sandboxPrompt', 'Hi! How much po?')
            ->call('testPrompt')
            ->assertCount('sandboxMessages', 6) // 1 user message + 5 model chat boxes
            ->assertSee('Type of event:')
            ->assertSee('Hi Maria! Packages start at 3,900php!')
            ->assertSee("Hi Maria 👋 I'm Neil");

        Livewire::actingAs($admin)
            ->test(BotSettingsManager::class, ['mode' => 'sandbox'])
            ->set('sandboxCustomerName', 'Maria')
            ->set('sandboxPrompt', 'Could I request sample scents for our clients?')
            ->call('testPrompt')
            ->assertCount('sandboxMessages', 3) // 1 user + 1 text + 1 best-seller-scents.jpg card
            ->assertSee('10 pcs 5ml tester kit')
            ->assertSee('best-seller-scents.jpg');
    }

    public function test_human_handover_passes_thread_control_and_assigns_human_takeover_label(): void
    {
        Cache::forget('meta_custom_label_id:'.md5('human takeover'));
        Cache::forget('meta_psid_profile:IG_CLIENT_999');
        Cache::forget('meta_psid_first_name:IG_CLIENT_999');

        Http::fake([
            'graph.facebook.com/v21.0/IG_CLIENT_999*' => Http::response([
                'name' => 'Blossom de Lima',
                'username' => 'blossom.delima',
            ], 200),
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => 'Hello Blossom! ✨ Someone from our team will reply shortly! 🤍 [HUMAN_HANDOVER_REQUIRED]',
                    ]]],
                ]],
            ], 200),
            'graph.facebook.com/v21.0/me/messages*' => Http::response([
                'recipient_id' => 'IG_CLIENT_999',
                'message_id' => 'm_handover_1',
            ], 200),
            'graph.facebook.com/v21.0/me/pass_thread_control*' => Http::response([
                'success' => true,
            ], 200),
            'graph.facebook.com/v21.0/me/take_thread_control*' => Http::response([
                'success' => true,
            ], 200),
            'graph.facebook.com/v21.0/me/custom_labels*' => Http::response([
                'data' => [
                    ['id' => 'LBL_HUMAN_TAKEOVER_99', 'page_label_name' => 'Human Takeover'],
                ],
            ], 200),
            'graph.facebook.com/v21.0/LBL_HUMAN_TAKEOVER_99/label*' => Http::response([
                'success' => true,
            ], 200),
        ]);

        $this->postSignedMetaWebhook([
            'object' => 'instagram',
            'entry' => [[
                'messaging' => [[
                    'sender' => ['id' => 'IG_CLIENT_999'],
                    'message' => ['text' => 'Please join our Viber group chat for this event!'],
                ]],
            ]],
        ])->assertStatus(200);

        $conversation = Conversation::where('sender_psid', 'IG_CLIENT_999')->firstOrFail();
        $this->assertTrue($conversation->is_paused_for_human);

        // Label-only handover: must NOT call pass_thread_control (avoids locking thread behind Meta "Done")
        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), 'pass_thread_control');
        });

        // Custom Label: Assigns the "Human Takeover" custom label to the user
        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v21.0/LBL_HUMAN_TAKEOVER_99/label'
                && $request->method() === 'POST'
                && data_get($request->data(), 'user') === 'IG_CLIENT_999';
        });

        // Verify resuming AI from ConversationMonitor removes the label without calling take_thread_control
        $admin = User::firstOrFail();
        Livewire::actingAs($admin)
            ->test(ConversationMonitor::class)
            ->call('requestTakeoverConfirmation', $conversation->id)
            ->call('confirmTakeoverToggle');

        $this->assertFalse($conversation->fresh()->is_paused_for_human);

        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), 'take_thread_control');
        });

        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v21.0/LBL_HUMAN_TAKEOVER_99/label'
                && $request->method() === 'DELETE'
                && data_get($request->data(), 'user') === 'IG_CLIENT_999';
        });
    }

    public function test_bottle_image_tags_parse_to_distinct_files_and_render_in_sandbox(): void
    {
        foreach (ReplyTemplate::singleImageAssetMap() as $asset) {
            $this->assertFileExists(public_path('images/packages/'.$asset['file']));
        }

        $singleSegments = ReplyTemplate::parseReplySegments("GRAND PACKAGE\n[SEND_BOTTLE_30ML]");
        $this->assertCount(2, $singleSegments);
        $this->assertSame('bottle_30ml', $singleSegments[1]['type']);

        $multiSegments = ReplyTemplate::parseReplySegments("Multiple Quotes\n[NEXT_CHAT]\nInclusions\n[SEND_BOTTLE_SHOWCASE]");
        $this->assertCount(3, $multiSegments);
        $this->assertSame('bottle_showcase', $multiSegments[2]['type']);

        $boothSegments = ReplyTemplate::parseReplySegments("Length: 4 ft, Width: 2 ft, Height: 3 ft\n[SEND_BOOTH_DIMENSIONS]");
        $this->assertCount(2, $boothSegments);
        $this->assertSame('booth_dimensions', $boothSegments[1]['type']);

        $admin = User::firstOrFail();
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => "QUOTATION\n\n[NEXT_CHAT]\n\nInclusions\n[SEND_BOTTLE_SHOWCASE]",
                    ]]],
                ]],
            ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(BotSettingsManager::class, ['mode' => 'sandbox'])
            ->set('sandboxCustomerName', 'Maria')
            ->set('sandboxPrompt', 'Pasend po ng 5ml, 10ml, and 30ml for 200 pax')
            ->call('testPrompt')
            ->assertSet('sandboxImagesTriggered', true)
            ->assertCount('sandboxMessages', 4) // 1 user + quotation + inclusions + bottle-showcase.jpg
            ->assertSee('bottle-showcase.jpg');
    }

    public function test_gemini_parser_handles_thought_parts_and_safety_block_fallback(): void
    {
        $admin = User::firstOrFail();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                // Turn 1: thought part in parts[0], actual reply in parts[1]
                ->push([
                    'candidates' => [[
                        'finishReason' => 'STOP',
                        'content' => [
                            'parts' => [
                                ['thought' => true, 'text' => 'Internal reasoning that must not be shown'],
                                ['text' => 'Hello Maria! ✨ Here is your clean reply.'],
                            ],
                        ],
                    ]],
                ], 200)
                // Turn 2: safety block with empty content (e.g., "send the DP")
                ->push([
                    'candidates' => [[
                        'finishReason' => 'SAFETY',
                    ]],
                ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(BotSettingsManager::class, ['mode' => 'sandbox'])
            ->set('sandboxCustomerName', 'Maria')
            ->set('sandboxPrompt', 'Hi!')
            ->call('testPrompt')
            ->assertSet('sandboxError', null)
            ->assertSee('Hello Maria! ✨ Here is your clean reply.')
            ->assertDontSee('Internal reasoning that must not be shown')
            ->set('sandboxPrompt', 'where i can send the DP po?')
            ->call('testPrompt')
            ->assertSet('sandboxHumanTakeover', true)
            ->assertSee('Booking Coordinator')
            ->assertSee('finishReason: SAFETY');
    }

    public function test_meta_webhook_rejects_invalid_signature_queues_jobs_deduplicates_mid_and_honors_delete_my_data(): void
    {
        // 1. Missing or invalid X-Hub-Signature-256 must be rejected with 403
        $this->postJson('/api/webhook/meta', [
            'object' => 'page',
            'entry' => [[
                'messaging' => [[
                    'sender' => ['id' => 'PSID_UNSIGNED'],
                    'message' => ['mid' => 'm_unsigned_1', 'text' => 'Hello'],
                ]],
            ]],
        ])->assertStatus(403);

        // 2. Queued dispatch + message.mid deduplication
        Queue::fake();

        $duplicatePayload = [
            'object' => 'page',
            'entry' => [[
                'messaging' => [[
                    'sender' => ['id' => 'PSID_DEDUPE_1'],
                    'message' => ['mid' => 'm_dedupe_abc123', 'text' => 'Hi! Rates po?'],
                ]],
            ]],
        ];

        $this->postSignedMetaWebhook($duplicatePayload)->assertStatus(200);
        $this->postSignedMetaWebhook($duplicatePayload)->assertStatus(200);

        Queue::assertPushed(ProcessMetaWebhookMessage::class, 1);

        // 3. "DELETE MY DATA" deletes conversation, messages, and cached profile even when paused for human
        $conv = Conversation::create([
            'sender_psid' => 'PSID_DELETE_ME',
            'client_name' => 'Delete Test User',
            'platform' => 'messenger',
            'is_paused_for_human' => true,
        ]);
        $conv->messages()->create(['role' => 'user', 'content' => 'My old inquiry']);
        Cache::put('meta_psid_first_name:PSID_DELETE_ME', 'Delete', now()->addHour());

        Http::fake([
            'graph.facebook.com/v21.0/me/messages*' => Http::response(['message_id' => 'm_del_confirm'], 200),
        ]);

        (new ProcessMetaWebhookMessage('PSID_DELETE_ME', 'DELETE MY DATA', 'messenger'))
            ->handle(app(\App\Services\MetaHandoverService::class));

        $this->assertDatabaseMissing('conversations', ['sender_psid' => 'PSID_DELETE_ME']);
        $this->assertDatabaseMissing('messages', ['conversation_id' => $conv->id]);
        $this->assertNull(Cache::get('meta_psid_first_name:PSID_DELETE_ME'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v21.0/me/messages'
                && data_get($request->data(), 'recipient.id') === 'PSID_DELETE_ME'
                && str_contains((string) data_get($request->data(), 'message.text'), 'permanently deleted');
        });
    }

    public function test_conversation_monitor_syncs_existing_threads_from_meta_inbox(): void
    {
        Cache::forget('meta_connected_page_id');
        $admin = User::firstOrFail();

        $page1Threads = [];
        for ($i = 1; $i <= 10; $i++) {
            $page1Threads[] = [
                'id' => "t_page1_{$i}",
                'updated_time' => sprintf('2026-11-28T08:%02d:00+0000', 50 - $i),
                'participants' => [
                    'data' => [
                        ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                        ['id' => "PSID_CLIENT_{$i}", 'name' => "Client {$i}"],
                    ],
                ],
                'messages' => [
                    'data' => [
                        [
                            'message' => "Inquiry {$i}",
                            'from' => ['id' => "PSID_CLIENT_{$i}", 'name' => "Client {$i}"],
                            'created_time' => sprintf('2026-11-28T08:%02d:00+0000', 50 - $i),
                        ],
                    ],
                ],
            ];
        }

        Http::fake([
            'graph.facebook.com/v21.0/me?fields=id*' => Http::response([
                'id' => 'PAGE_ASCENTS_1',
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*after=CURSOR_PAGE_2*' => Http::response([
                'data' => [
                    [
                        'id' => 't_page2_neil',
                        'updated_time' => '2026-11-28T07:00:00+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                                ['id' => 'PSID_EXISTING_CLIENT', 'name' => 'Neil Tester'],
                            ],
                        ],
                        'messages' => [
                            'data' => [
                                [
                                    'message' => '',
                                    'from' => ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                                    'attachments' => [
                                        'data' => [
                                            ['name' => 'perfume-bar.jpg', 'mime_type' => 'image/jpeg', 'image_data' => ['url' => 'https://cdn.example.test/perfume-bar.jpg']],
                                            ['name' => 'home-spray.jpg', 'mime_type' => 'image/jpeg', 'image_data' => ['url' => 'https://cdn.example.test/home-spray.jpg']],
                                        ],
                                    ],
                                    'created_time' => '2026-11-28T07:03:00+0000',
                                ],
                                [
                                    'message' => "Hi! ✨ thank you for your message! Can we please ask for the following details so we can assist you better:\nType of event: Debut\nNo. of pax: 150",
                                    'from' => ['id' => 'PSID_EXISTING_CLIENT', 'name' => 'Neil Tester'],
                                    'created_time' => '2026-11-28T07:02:00+0000',
                                ],
                                [
                                    'message' => 'Hi! ✨ thank you for your message! Can we please ask for the following details so we can assist you better:',
                                    'to' => ['data' => [['id' => 'PSID_EXISTING_CLIENT', 'name' => 'Neil Tester']]],
                                    'created_time' => '2026-11-28T07:01:00+0000',
                                ],
                                [
                                    'message' => 'Hello Neil! How can we help?',
                                    'from' => ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                                    'created_time' => '2026-11-28T07:00:00+0000',
                                ],
                                [
                                    'message' => 'Hi! Rates po?',
                                    'from' => ['id' => 'PSID_EXISTING_CLIENT', 'name' => 'Neil Tester'],
                                    'created_time' => '2026-11-28T06:59:00+0000',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*limit=25*platform=instagram*' => Http::response([
                'data' => [
                    [
                        'id' => 't_ig_blossom',
                        'updated_time' => '2026-11-29T07:00:00+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'IG_ASCENTS_1', 'username' => 'ascentsfragrance'],
                                ['id' => 'IGSID_BLOSSOM', 'name' => 'Blossom de Lima', 'username' => 'blossomdelima'],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*platform=instagram*' => Http::response([
                'data' => [],
            ], 200),
            'graph.facebook.com/v21.0/t_ig_blossom*' => Http::response([
                'messages' => [
                    'data' => [
                        [
                            'message' => 'Okay po Miss Blossom, noted.',
                            'from' => ['id' => 'IG_ASCENTS_1', 'username' => 'ascentsfragrance'],
                            'created_time' => '2026-11-29T07:00:00+0000',
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*after=SEARCH_PAGE_3*' => Http::response([
                'data' => [
                    [
                        'id' => 't_older_batch2',
                        'updated_time' => '2026-11-10T07:00:00+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                                ['id' => 'PSID_OLDER_BATCH2', 'name' => 'Blossom Older'],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*after=SEARCH_PAGE_2*' => Http::response([
                'data' => [
                    [
                        'id' => 't_unrelated_page2',
                        'updated_time' => '2026-11-15T07:00:00+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                                ['id' => 'PSID_OTHER_2', 'name' => 'Random Client'],
                            ],
                        ],
                    ],
                ],
                'paging' => [
                    'next' => 'https://graph.facebook.com/v21.0/me/conversations?after=SEARCH_PAGE_3',
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*limit=100*' => Http::response([
                'data' => [
                    [
                        'id' => 't_older_target',
                        'updated_time' => '2026-11-20T07:00:00+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                                ['id' => 'PSID_OLDER_VIP', 'name' => 'Blossom VIP'],
                            ],
                        ],
                    ],
                ],
                'paging' => [
                    'next' => 'https://graph.facebook.com/v21.0/me/conversations?after=SEARCH_PAGE_2',
                ],
            ], 200),
            'graph.facebook.com/v21.0/t_older_target*' => Http::response([
                'messages' => [
                    'data' => [
                        [
                            'message' => 'Following up on our 200 pax package!',
                            'from' => ['id' => 'PSID_OLDER_VIP', 'name' => 'Blossom VIP'],
                            'created_time' => '2026-11-20T07:00:00+0000',
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/t_older_batch2*' => Http::response([
                'messages' => [
                    'data' => [
                        [
                            'message' => 'Older inquiry from November!',
                            'from' => ['id' => 'PSID_OLDER_BATCH2', 'name' => 'Blossom Older'],
                            'created_time' => '2026-11-10T07:00:00+0000',
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*' => Http::response([
                'data' => $page1Threads,
                'paging' => [
                    'next' => 'https://graph.facebook.com/v21.0/me/conversations?after=CURSOR_PAGE_2',
                ],
            ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(ConversationMonitor::class)
            // Initial Sync loads latest 10 chats
            ->call('syncFromMetaInbox')
            ->assertSee('Loaded latest 10 conversation(s). Click Next to load 10 more.')
            ->assertViewHas('conversations', fn ($paginator) => $paginator->count() === 10 && $paginator->total() === 10)
            ->assertDontSee('Neil Tester')
            // Clicking Next lazily loads the next batch from Meta
            ->call('goToNextPage')
            ->assertSee('Neil Tester')
            ->assertViewHas('conversations', fn ($paginator) => $paginator->total() === 11)
            // Unified Search scans both Messenger + Instagram together and saves cursor for older batches
            ->set('search', 'blossom')
            ->call('searchMetaInbox')
            ->assertSee('Blossom VIP')
            ->assertSee('Blossom de Lima')
            ->assertDontSee('Blossom Older')
            ->assertSet('metaSearchNextUrl', 'https://graph.facebook.com/v21.0/me/conversations?after=SEARCH_PAGE_3')
            // Auto-filtering by Instagram shows only Instagram results without re-searching
            ->set('filterPlatform', 'instagram')
            ->assertSee('Blossom de Lima')
            ->assertDontSee('Blossom VIP')
            // Switching back to All and clicking Next/searchNextMetaBatch loads older matches
            ->set('filterPlatform', 'all')
            ->call('searchNextMetaBatch')
            ->assertSee('Blossom Older')
            ->assertSet('metaSearchNextUrl', null);

        $synced = Conversation::where('sender_psid', 'PSID_EXISTING_CLIENT')->first();
        $this->assertNotNull($synced);
        $this->assertSame('Neil Tester', $synced->client_name);
        $this->assertEquals(5, $synced->messages()->count());
        $ordered = $synced->messages()->oldest('id')->get();
        $this->assertSame('user', $ordered[0]->role);
        $this->assertSame('model', $ordered[1]->role);
        $this->assertSame('model', $ordered[2]->role);
        $this->assertSame('user', $ordered[3]->role);
        $this->assertSame('model', $ordered[4]->role);
        $this->assertCount(2, $ordered[4]->attachments);
        $this->assertSame('https://cdn.example.test/perfume-bar.jpg', $ordered[4]->attachments[0]['url']);

        $olderVip = Conversation::where('sender_psid', 'PSID_OLDER_VIP')->first();
        $this->assertNotNull($olderVip);
        $this->assertEquals(1, $olderVip->messages()->count());

        $igBlossom = Conversation::where('sender_psid', 'IGSID_BLOSSOM')->first();
        $this->assertNotNull($igBlossom);
        $this->assertSame('instagram', $igBlossom->platform);
        $this->assertSame('Blossom de Lima', $igBlossom->client_name);
        $this->assertSame('blossomdelima', $igBlossom->client_username);
        $this->assertEquals(1, $igBlossom->messages()->count());
    }

    public function test_meta_webhook_records_live_business_suite_echoes_and_customer_images_without_duplicating_bot_replies(): void
    {
        Http::fake();
        Cache::put('meta_bot_sent_mid:m_bot_already_saved', true, now()->addMinutes(10));

        $this->postSignedMetaWebhook([
            'object' => 'page',
            'entry' => [
                [
                    'messaging' => [
                        // 1. Human reply + package photo sent from Meta Business Suite (echo)
                        [
                            'sender' => ['id' => 'PAGE_ASCENTS_1'],
                            'recipient' => ['id' => 'PSID_LIVE_1'],
                            'message' => [
                                'is_echo' => true,
                                'mid' => 'm_human_echo_1',
                                'text' => 'Hi! Here are our package posters.',
                                'attachments' => [
                                    [
                                        'type' => 'image',
                                        'payload' => ['url' => 'https://cdn.example.test/live-poster.jpg'],
                                    ],
                                ],
                            ],
                        ],
                        // 2. Bot-sent echo that should be ignored because mid is cached
                        [
                            'sender' => ['id' => 'PAGE_ASCENTS_1'],
                            'recipient' => ['id' => 'PSID_LIVE_1'],
                            'message' => [
                                'is_echo' => true,
                                'mid' => 'm_bot_already_saved',
                                'text' => 'Duplicate bot reply should be ignored',
                            ],
                        ],
                        // 3. Customer image-only reply (no text) -> saved in realtime, no Gemini call
                        [
                            'sender' => ['id' => 'PSID_LIVE_1'],
                            'recipient' => ['id' => 'PAGE_ASCENTS_1'],
                            'message' => [
                                'mid' => 'm_client_photo_1',
                                'attachments' => [
                                    [
                                        'type' => 'image',
                                        'payload' => ['url' => 'https://cdn.example.test/client-peg.jpg'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ])->assertStatus(200);

        $conversation = Conversation::where('sender_psid', 'PSID_LIVE_1')->first();
        $this->assertNotNull($conversation);

        $messages = $conversation->messages()->oldest('id')->get();
        $this->assertCount(2, $messages);

        $this->assertSame('model', $messages[0]->role);
        $this->assertSame('Hi! Here are our package posters.', $messages[0]->content);
        $this->assertSame('https://cdn.example.test/live-poster.jpg', $messages[0]->attachments[0]['url']);

        $this->assertSame('user', $messages[1]->role);
        $this->assertSame('', $messages[1]->content);
        $this->assertSame('https://cdn.example.test/client-peg.jpg', $messages[1]->attachments[0]['url']);

        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'generativelanguage.googleapis.com'));
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/me/messages'));
    }

    public function test_lazy_load_selected_thread_fixes_stale_roles_and_imports_images_on_open(): void
    {
        $user = User::factory()->create();

        $conversation = Conversation::create([
            'sender_psid' => 'PSID_OLDER_THREAD',
            'client_name' => 'Gelyn Tejeresas',
            'platform' => 'messenger',
            'is_paused_for_human' => false,
        ]);

        // Stale messages previously stored with wrong role ('user' for a Page reply)
        $staleUserMsg = $conversation->messages()->create([
            'role' => 'user',
            'content' => 'Location and Setup?',
        ]);
        $staleUserMsg->timestamps = false;
        $staleUserMsg->forceFill(['created_at' => '2026-11-30 13:11:00', 'updated_at' => '2026-11-30 13:11:00'])->saveQuietly();

        $stalePageMsg = $conversation->messages()->create([
            'role' => 'user',
            'content' => "Hi Miss Gelyn, here's the package for your review!",
        ]);
        $stalePageMsg->timestamps = false;
        $stalePageMsg->forceFill(['created_at' => '2026-11-30 13:33:00', 'updated_at' => '2026-11-30 13:33:00'])->saveQuietly();

        Http::fake([
            'graph.facebook.com/v21.0/me?fields=id*' => Http::response(['id' => 'PAGE_ASCENTS_1'], 200),
            'graph.facebook.com/v21.0/me/conversations*' => Http::response([
                'data' => [
                    [
                        'id' => 't_older_1',
                        'updated_time' => '2026-11-30T13:33:05+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'PAGE_ASCENTS_1', 'name' => 'áscents FRAGRANCE'],
                                ['id' => 'PSID_OLDER_THREAD', 'name' => 'Gelyn Tejeresas'],
                            ],
                        ],
                        'messages' => [
                            'data' => [
                                [
                                    'id' => 'm_img_1',
                                    'message' => '',
                                    'from' => ['id' => 'PAGE_ASCENTS_1', 'name' => 'áscents FRAGRANCE'],
                                    'created_time' => '2026-11-30T13:33:05+0000',
                                    'attachments' => [
                                        'data' => [
                                            [
                                                'mime_type' => 'image/jpeg',
                                                'name' => 'package.jpg',
                                                'image_data' => ['url' => 'https://cdn.example.test/package.jpg'],
                                            ],
                                        ],
                                    ],
                                ],
                                [
                                    'id' => 'm_page_1',
                                    'message' => "Hi Miss Gelyn, here's the package for your review!",
                                    'from' => ['id' => 'PAGE_ASCENTS_1', 'name' => 'áscents FRAGRANCE'],
                                    'created_time' => '2026-11-30T13:33:00+0000',
                                ],
                                [
                                    'id' => 'm_user_1',
                                    'message' => 'Location and Setup?',
                                    'from' => ['id' => 'PSID_OLDER_THREAD', 'name' => 'Gelyn Tejeresas'],
                                    'created_time' => '2026-11-30T13:11:00+0000',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->postJson(route('conversations.sync-meta', $conversation))
            ->assertOk()
            ->assertJsonPath('synced', true)
            ->assertJsonPath('error', null)
            ->assertJsonCount(3, 'messages')
            ->assertJsonPath('messages.2.attachments.0.url', 'https://cdn.example.test/package.jpg');

        $ordered = $conversation->messages()->oldest('id')->get();
        $this->assertCount(3, $ordered);
        $this->assertSame('user', $ordered[0]->role);
        $this->assertSame('model', $ordered[1]->role);
        $this->assertSame('model', $ordered[2]->role);
        $this->assertSame('https://cdn.example.test/package.jpg', $ordered[2]->attachments[0]['url']);
    }

    public function test_security_and_ai_hardening_from_ponytail_audit(): void
    {
        // 1. Developers cannot add or remove team members in AdminManagement
        $owner = User::where('role', 'admin')->firstOrFail();
        $developer = User::create([
            'name' => 'Dev Collaborator',
            'email' => 'dev.collab@ascentsfragrance.com',
            'role' => 'developer',
            'status' => 'active',
            'password' => 'secret123',
        ]);

        Livewire::actingAs($developer)
            ->test(AdminManagement::class)
            ->call('removePerson', $owner->id)
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $owner->id]);

        // 2. Consecutive same-role messages merge cleanly for Gemini
        $merged = \App\Services\GeminiResponseParser::mergeConsecutiveTurns([
            ['role' => 'user', 'content' => 'Hi!'],
            ['role' => 'user', 'content' => '100 pax debut po'],
            ['role' => 'model', 'content' => 'Hello!'],
            ['role' => 'model', 'content' => 'Which mL package?'],
        ]);

        $this->assertCount(2, $merged);
        $this->assertSame('user', $merged[0]['role']);
        $this->assertSame("Hi!\n\n100 pax debut po", $merged[0]['parts'][0]['text']);
        $this->assertSame('model', $merged[1]['role']);
        $this->assertSame("Hello!\n\nWhich mL package?", $merged[1]['parts'][0]['text']);

        // 3. Unsigned webhooks are rejected in production when META_APP_SECRET is empty
        config(['services.meta.app_secret' => '']);
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';
        try {
            $this->postJson('/api/webhook/meta', ['object' => 'page', 'entry' => []])
                ->assertStatus(403);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_thread_modal_paginates_latest_10_messages_caches_meta_sync_and_caps_combined_sync_at_10(): void
    {
        Cache::forget('meta_connected_page_id');
        Cache::forget('meta_ig_dev_limit_1');
        $admin = User::firstOrFail();

        // 1. Combined Messenger (10) + Instagram (1 newest) sync must strictly cap at 10 total
        $messengerThreads = [];
        for ($i = 1; $i <= 10; $i++) {
            $messengerThreads[] = [
                'id' => "t_msg_{$i}",
                'updated_time' => sprintf('2026-12-01T08:%02d:00+0000', 50 - $i),
                'participants' => [
                    'data' => [
                        ['id' => 'PAGE_ASCENTS_1', 'name' => 'Ascents Fragrance Bar'],
                        ['id' => "PSID_CAP_{$i}", 'name' => "Messenger {$i}"],
                    ],
                ],
                'messages' => ['data' => []],
            ];
        }

        Http::fake([
            'graph.facebook.com/v21.0/me?fields=id*' => Http::response(['id' => 'PAGE_ASCENTS_1'], 200),
            'graph.facebook.com/v21.0/me/conversations*user_id=IGSID_NEIL*platform=instagram*' => Http::response([
                'data' => [
                    [
                        'id' => 't_ig_neil',
                        'updated_time' => '2026-12-01T09:00:00+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'IG_ASCENTS_1', 'username' => 'ascents.fragrance'],
                                ['id' => 'IGSID_NEIL', 'username' => 'neil.sagisi'],
                            ],
                        ],
                        'messages' => [
                            'data' => [
                                ['message' => 'Latest IG message 12', 'from' => ['id' => 'IGSID_NEIL'], 'created_time' => '2026-12-01T09:00:00+0000'],
                            ],
                            'paging' => [
                                'next' => 'https://graph.facebook.com/v21.0/t_ig_neil/messages?after=OLDER_CURSOR_1',
                            ],
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/t_ig_neil/messages*after=OLDER_CURSOR_1*' => Http::response([
                'data' => [
                    ['message' => 'Older Meta message 0', 'from' => ['id' => 'IGSID_NEIL'], 'created_time' => '2026-11-29T08:00:00+0000'],
                ],
            ], 200),
            'graph.facebook.com/v21.0/IGSID_NEIL*' => Http::response([
                'name' => 'lieneil',
                'username' => 'neil.sagisi',
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*platform=instagram*' => Http::response([
                'data' => [
                    [
                        'id' => 't_ig_neil',
                        'updated_time' => '2026-12-01T09:00:00+0000',
                        'participants' => [
                            'data' => [
                                ['id' => 'IG_ASCENTS_1', 'username' => 'ascents.fragrance'],
                                ['id' => 'IGSID_NEIL', 'username' => 'neil.sagisi'],
                            ],
                        ],
                    ],
                ],
            ], 200),
            'graph.facebook.com/v21.0/me/conversations*' => Http::response([
                'data' => $messengerThreads,
                'paging' => ['next' => 'https://graph.facebook.com/v21.0/me/conversations?after=NEXT_10'],
            ], 200),
        ]);

        Livewire::actingAs($admin)
            ->test(ConversationMonitor::class)
            ->call('syncFromMetaInbox')
            ->assertSee('Loaded latest 10 conversation(s). Click Next to load 10 more.');

        $this->assertSame(10, Conversation::count());

        // Instagram thread was newest so it is included in the top 10 (initially client_name is null)
        $igConv = Conversation::where('sender_psid', 'IGSID_NEIL')->firstOrFail();
        $this->assertNull($igConv->client_name);
        $this->assertSame('neil.sagisi', $igConv->client_username);

        // Seed 11 local messages so opening initially shows ONLY latest 10
        for ($m = 1; $m <= 11; $m++) {
            $msg = $igConv->messages()->create([
                'role' => $m % 2 === 0 ? 'model' : 'user',
                'content' => "IG message {$m}",
            ]);
            $ts = sprintf('2026-12-01 08:%02d:00', $m);
            $msg->timestamps = false;
            $msg->forceFill(['created_at' => $ts, 'updated_at' => $ts])->saveQuietly();
        }

        // 2. Fetching thread JSON returns latest 10 messages immediately from DB
        $this->actingAs($admin)
            ->getJson(route('conversations.messages', ['conversation' => $igConv, 'limit' => 10]))
            ->assertOk()
            ->assertJsonCount(10, 'messages')
            ->assertJsonPath('messages.9.content', 'IG message 11')
            ->assertJsonPath('has_more', true);

        // Silent background Meta sync pulls newer message, backfills Instagram client_name, and returns older cursor
        $syncResponse = $this->actingAs($admin)
            ->postJson(route('conversations.sync-meta', $igConv))
            ->assertOk()
            ->assertJsonPath('synced', true)
            ->assertJsonPath('error', null)
            ->assertJsonCount(10, 'messages')
            ->assertJsonPath('messages.9.content', 'Latest IG message 12')
            ->assertJsonPath('conversation.client_name', 'lieneil')
            ->assertJsonPath('has_more', true);

        $oldestLoadedId = $syncResponse->json('messages.0.id');
        $olderUrl = $syncResponse->json('older_url');
        $this->assertNotNull($oldestLoadedId);
        $this->assertNotNull($olderUrl);

        // Scroll-to-top loads remaining DB + Meta cursor older messages strictly before oldestLoadedId
        $this->actingAs($admin)
            ->postJson(route('conversations.older-messages', $igConv), [
                'before_id' => $oldestLoadedId,
                'older_url' => $olderUrl,
            ])
            ->assertOk()
            ->assertJsonCount(3, 'messages')
            ->assertJsonPath('messages.0.content', 'Older Meta message 0')
            ->assertJsonPath('messages.2.content', 'IG message 2')
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('older_url', null)
            ->assertJsonPath('total_count', 13)
            ->assertJsonPath('error', null);

        // Instagram display name was backfilled while retaining client_name column
        $this->assertSame('lieneil', $igConv->fresh()->client_name);

        // 3. Reopening immediately uses the 3-minute cooldown and skips redundant Meta API calls
        $this->actingAs($admin)
            ->postJson(route('conversations.sync-meta', $igConv))
            ->assertOk()
            ->assertJsonPath('synced', false)
            ->assertJsonPath('error', null);

        // Exact 6 HTTP calls total (me?fields=id, sync msg, sync ig, thread load, ig profile backfill, older cursor) — 0 extra on reopen!
        Http::assertSentCount(6);

        // 4. Manual profile sync endpoint updates client details cleanly
        $this->actingAs($admin)
            ->postJson(route('conversations.sync-profile', $igConv))
            ->assertOk()
            ->assertJsonPath('conversation.client_name', 'lieneil')
            ->assertJsonPath('conversation.client_username', '@neil.sagisi');
    }

    public function test_thread_endpoint_classifies_system_events_orders_by_timestamp_and_excludes_them_from_gemini(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $conversation = Conversation::create([
            'sender_psid' => 'PSID_BELLA_SYS',
            'client_name' => 'Bella Goms',
            'platform' => 'messenger',
            'is_paused_for_human' => false,
        ]);

        // Insert newest message FIRST (lower DB id) to replicate Meta inbox sync order
        $newest = $conversation->messages()->create([
            'role' => 'model',
            'content' => "Hi Miss Bella! Unfortunately we can't cater your event's venue.",
        ]);
        $newest->timestamps = false;
        $newest->forceFill(['created_at' => '2026-12-01 09:44:04', 'updated_at' => '2026-12-01 09:44:04'])->saveQuietly();

        // Insert older system notices + regular chat with higher DB ids
        $rows = [
            ['role' => 'model', 'content' => 'Bella Goms replied to your automated welcome message. To change or remove this greeting, visit Messaging settings.', 'ts' => '2026-11-30 02:08:32'],
            ['role' => 'user', 'content' => 'Call me in Messenger', 'ts' => '2026-12-01 04:30:30'],
            ['role' => 'user', 'content' => 'Bella Goms has requested a call in Messenger', 'ts' => '2026-12-01 04:30:33'],
            ['role' => 'model', 'content' => 'Lead stage set to Qualified', 'ts' => '2026-12-01 04:30:34'],
        ];

        foreach ($rows as $row) {
            $msg = $conversation->messages()->create([
                'role' => $row['role'],
                'content' => $row['content'],
            ]);
            $msg->timestamps = false;
            $msg->forceFill(['created_at' => $row['ts'], 'updated_at' => $row['ts']])->saveQuietly();
        }

        $response = $this->actingAs($admin)
            ->getJson(route('conversations.messages', ['conversation' => $conversation, 'limit' => 10]))
            ->assertOk()
            ->assertJsonCount(5, 'messages')
            ->assertJsonPath('messages.0.system_event.kind', 'activity')
            ->assertJsonPath('messages.0.system_event.label', 'Bella Goms replied to your automated welcome message')
            ->assertJsonPath('messages.1.content', 'Call me in Messenger')
            ->assertJsonPath('messages.1.system_event', null)
            ->assertJsonPath('messages.2.system_event.kind', 'call')
            ->assertJsonPath('messages.2.system_event.label', 'Bella Goms has requested a call in Messenger')
            ->assertJsonPath('messages.3.system_event.kind', 'lead_stage')
            ->assertJsonPath('messages.3.system_event.label', 'Lead stage set to Qualified')
            ->assertJsonPath('messages.3.segments', [])
            ->assertJsonPath('messages.4.id', $newest->id)
            ->assertJsonPath('messages.4.system_event', null);

        $timestamps = array_column($response->json('messages'), 'created_at_ts');
        $sorted = $timestamps;
        sort($sorted);
        $this->assertSame($sorted, $timestamps);

        // Verify Gemini prompt history skips system events (Lead stage / call / automated welcome notices)
        config()->set('services.gemini.api_key', 'test-gemini-key');
        config()->set('services.meta.page_access_token', 'test-page-token');

        $capturedGeminiBody = null;
        Http::fake([
            'graph.facebook.com/v21.0/PSID_BELLA_SYS*' => Http::response(['first_name' => 'Bella', 'last_name' => 'Goms'], 200),
            'generativelanguage.googleapis.com/*' => function ($request) use (&$capturedGeminiBody) {
                $capturedGeminiBody = $request->data();

                return Http::response([
                    'candidates' => [
                        ['content' => ['parts' => [['text' => 'Hi Bella! Happy to help.']]]],
                    ],
                ], 200);
            },
            'graph.facebook.com/v21.0/me/messages*' => Http::response(['message_id' => 'm_bot_reply_sys'], 200),
        ]);

        ProcessMetaWebhookMessage::dispatchSync('PSID_BELLA_SYS', 'Thank you!', 'messenger');

        $serializedHistory = json_encode($capturedGeminiBody['contents'] ?? []);
        $this->assertStringNotContainsString('Lead stage set to Qualified', (string) $serializedHistory);
        $this->assertStringNotContainsString('has requested a call', (string) $serializedHistory);
        $this->assertStringNotContainsString('automated welcome message', (string) $serializedHistory);
        $this->assertStringContainsString('Thank you!', (string) $serializedHistory);
    }

    public function test_non_admin_cannot_edit_prompt_model_or_templates_and_admin_can_select_available_gemini_models(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $reviewer = User::create([
            'name' => 'Meta App Reviewer',
            'email' => 'reviewer@ascentsfragrance.com',
            'role' => 'developer',
            'status' => 'active',
            'password' => 'secret123',
        ]);

        config()->set('services.gemini.api_key', 'test-gemini-key');
        Cache::forget('gemini_available_chat_models');

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models*' => Http::response([
                'models' => [
                    [
                        'name' => 'models/gemini-3.5-flash-lite',
                        'displayName' => 'Gemini 3.5 Flash Lite',
                        'supportedGenerationMethods' => ['generateContent'],
                    ],
                    [
                        'name' => 'models/gemini-3.5-flash',
                        'displayName' => 'Gemini 3.5 Flash',
                        'supportedGenerationMethods' => ['generateContent'],
                    ],
                    [
                        'name' => 'models/gemini-2.5-flash-preview-tts',
                        'displayName' => 'Gemini 2.5 Flash Preview TTS',
                        'supportedGenerationMethods' => ['generateContent'],
                    ],
                    [
                        'name' => 'models/gemini-2.5-flash-image',
                        'displayName' => 'Nano Banana',
                        'supportedGenerationMethods' => ['generateContent'],
                    ],
                ],
            ], 200),
        ]);

        $originalPrompt = BotSetting::current()->system_prompt;
        $originalModel = BotSetting::current()->model_name;

        // 1. Developer/Reviewer sees read-only view, cannot save prompt or model, but CAN toggle Kill-Switch
        Livewire::actingAs($reviewer)
            ->test(BotSettingsManager::class, ['mode' => 'prompt'])
            ->assertSee('View only')
            ->assertDontSee('Save Configuration')
            ->assertSee('Gemini 3.5 Flash (gemini-3.5-flash)')
            ->assertDontSee('gemini-2.5-flash-preview-tts')
            ->assertDontSee('gemini-2.5-flash-image')
            ->set('systemPrompt', 'Unauthorized prompt edit attempt by developer')
            ->set('modelName', 'gemini-3.5-flash')
            ->call('saveSettings')
            ->assertHasErrors(['systemPrompt']);

        $this->assertSame($originalPrompt, BotSetting::current()->fresh()->system_prompt);
        $this->assertSame($originalModel, BotSetting::current()->fresh()->model_name);

        Livewire::actingAs($reviewer)
            ->test(BotSettingsManager::class, ['mode' => 'kill-switch'])
            ->call('requestToggleConfirmation')
            ->call('confirmToggleBotStatus')
            ->assertSet('isEnabled', false);
        $this->assertFalse(BotSetting::current()->fresh()->is_enabled);

        // 2. Developer/Reviewer cannot overwrite System Prompt via Style Extractor
        Livewire::actingAs($reviewer)
            ->test(StyleAnalyzer::class)
            ->set('extractedRuleset', 'Unauthorized extracted ruleset')
            ->call('saveRulesetToSystemPrompt', 'replace')
            ->assertSee('Only administrators can update the System Prompt.');
        $this->assertSame($originalPrompt, BotSetting::current()->fresh()->system_prompt);

        // 3. Developer/Reviewer cannot mutate Saved Reply Templates (view/copy only)
        $existingTemplate = ReplyTemplate::firstOrFail();
        $initialActive = (bool) $existingTemplate->is_active;
        $initialCount = ReplyTemplate::count();

        Livewire::actingAs($reviewer)
            ->test(TemplateManager::class)
            ->assertSee('View only')
            ->assertDontSee('New Template')
            ->call('openCreateForm')
            ->assertSet('showForm', false)
            ->call('toggleActive', $existingTemplate->id)
            ->call('deleteTemplate', $existingTemplate->id);

        $this->assertSame($initialActive, (bool) $existingTemplate->fresh()->is_active);
        $this->assertSame($initialCount, ReplyTemplate::count());

        // 4. Admin can pick an available Gemini model from the dropdown and save both prompt & model
        Livewire::actingAs($admin)
            ->test(BotSettingsManager::class, ['mode' => 'prompt'])
            ->assertSee('Save Configuration')
            ->assertSee('Refresh list')
            ->set('modelName', 'gemini-3.5-flash')
            ->set('systemPrompt', $originalPrompt."\n\nAdmin verified update.")
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame('gemini-3.5-flash', BotSetting::current()->fresh()->model_name);
        $this->assertStringContainsString('Admin verified update.', BotSetting::current()->fresh()->system_prompt);
    }
}
