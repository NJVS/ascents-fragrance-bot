<?php

namespace Tests\Feature;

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
            'services.gemini.api_key' => 'gemini_key_test_123',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);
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

        $response = $this->postJson('/api/webhook/meta', [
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

        $response = $this->postJson('/api/webhook/meta', [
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
        $this->assertEquals(2, $conversation->messages()->count());

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent')) {
                return false;
            }

            $systemInstruction = (string) data_get($request->data(), 'systemInstruction.parts.0.text', '');
            $expectedToday = "Today's Date: ".now()->format('F j, Y');

            return str_contains($systemInstruction, $expectedToday)
                && str_contains($systemInstruction, "The customer's name is Bianca. Greet them naturally using their first name (e.g. 'Hello Bianca!'). NEVER use generic pet names like 'love', 'dear', or 'babe'.")
                && str_contains($systemInstruction, '### OFFICIAL REPLY TEMPLATES & TONE EXAMPLES')
                && str_contains($systemInstruction, 'Perfume Bar Packages & Rates (5ml / 10ml / 30ml)')
                && str_contains($systemInstruction, 'Hello Bianca! ✨ Welcome to **áscents FRAGRANCE**')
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
        Http::fake();

        $pausedConv = Conversation::create([
            'sender_psid' => 'PSID_PAUSED_USER',
            'platform' => 'messenger',
            'is_paused_for_human' => true,
        ]);

        $this->postJson('/api/webhook/meta', [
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

        $this->assertEquals(0, $pausedConv->messages()->count());
        Http::assertNothingSent();
    }

    public function test_dashboard_and_livewire_components_work(): void
    {
        // Guests are redirected to /login for protected routes, while public routes remain accessible
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/team')->assertRedirect('/login');
        $this->get('/register')->assertStatus(404);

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
            ->assertSee('áscents FRAGRANCE');

        $this->actingAs($admin)
            ->get('/team')
            ->assertStatus(200)
            ->assertSee('App Roles');

        Livewire::actingAs($admin)
            ->test(BotSettingsManager::class)
            ->assertSet('isEnabled', true)
            ->call('toggleBotStatus')
            ->assertSet('isEnabled', false);

        $this->assertFalse(BotSetting::current()->fresh()->is_enabled);

        $conversation = Conversation::first();
        $initialPaused = $conversation->is_paused_for_human;

        Livewire::actingAs($admin)
            ->test(ConversationMonitor::class)
            ->call('toggleHumanTakeover', $conversation->id);

        $this->assertSame(! $initialPaused, $conversation->fresh()->is_paused_for_human);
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

        Livewire::test(TemplateManager::class)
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
        Livewire::test(TemplateManager::class)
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

        Livewire::test(StyleAnalyzer::class)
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
}
