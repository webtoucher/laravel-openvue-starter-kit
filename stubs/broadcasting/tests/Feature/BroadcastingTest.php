<?php

namespace Tests\Feature;

use App\Events\ServerCommand;
use App\Models\User;
use App\Support\BroadcastIdentity;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BroadcastingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config()->set('broadcasting.connections.reverb', [
            'driver' => 'reverb',
            'key' => 'test-key',
            'secret' => 'test-secret',
            'app_id' => '123456',
            'options' => [
                'host' => '127.0.0.1',
                'port' => 8080,
                'scheme' => 'http',
                'useTLS' => false,
            ],
        ]);
    }

    public function test_broadcasting_page_is_available_to_verified_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/broadcasting')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('broadcasting/Index')
                ->where('starterKit.broadcasting', true));
    }

    public function test_broadcasting_page_requires_authentication(): void
    {
        $this->get('/broadcasting')
            ->assertRedirect('/login');
    }

    public function test_identity_returns_signed_browser_and_tab_tokens(): void
    {
        $response = $this->getJson('/broadcasting/identity');

        $response->assertOk()
            ->assertCookie(BroadcastIdentity::BROWSER_COOKIE)
            ->assertJsonStructure([
                'browserId',
                'tabId',
                'browserToken',
                'tabToken',
                'channels' => ['global', 'browser', 'tab'],
            ]);

        $identity = $response->json();

        $this->assertTrue(Str::isUuid($identity['browserId']));
        $this->assertTrue(Str::isUuid($identity['tabId']));
        $this->assertSame(BroadcastIdentity::globalChannel(), $identity['channels']['global']);
        $this->assertSame(BroadcastIdentity::browserChannel($identity['browserId']), $identity['channels']['browser']);
        $this->assertSame(BroadcastIdentity::tabChannel($identity['tabId']), $identity['channels']['tab']);
    }

    public function test_identity_reuses_tab_id_for_the_same_browser_and_tab_token(): void
    {
        $identity = $this->getJson('/broadcasting/identity')->assertOk()->json();

        $second = $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, $identity['browserId'])
            ->withHeader('X-Broadcasting-Tab-Token', $identity['tabToken'])
            ->getJson('/broadcasting/identity')
            ->assertOk()
            ->json();

        $this->assertSame($identity['browserId'], $second['browserId']);
        $this->assertSame($identity['tabId'], $second['tabId']);

        $otherBrowser = $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, (string) Str::uuid())
            ->withHeader('X-Broadcasting-Tab-Token', $identity['tabToken'])
            ->getJson('/broadcasting/identity')
            ->assertOk()
            ->json();

        $this->assertNotSame($identity['browserId'], $otherBrowser['browserId']);
        $this->assertNotSame($identity['tabId'], $otherBrowser['tabId']);
    }

    public function test_browser_channel_authorization_requires_matching_browser_token_and_cookie(): void
    {
        $identity = $this->getJson('/broadcasting/identity')->assertOk()->json();

        $response = $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, $identity['browserId'])
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123456.789012',
                'channel_name' => 'private-' . $identity['channels']['browser'],
                'token' => $identity['browserToken'],
            ]);

        $response->assertOk()->assertJsonStructure(['auth']);
        $this->assertStringStartsWith('test-key:', (string) $response->json('auth'));

        $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, $identity['browserId'])
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123456.789012',
                'channel_name' => 'private-' . $identity['channels']['browser'],
                'token' => $identity['tabToken'],
            ])
            ->assertForbidden();

        $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, (string) Str::uuid())
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123456.789012',
                'channel_name' => 'private-' . $identity['channels']['browser'],
                'token' => $identity['browserToken'],
            ])
            ->assertForbidden();
    }

    public function test_tab_channel_authorization_requires_matching_browser_and_tab_token(): void
    {
        $identity = $this->getJson('/broadcasting/identity')->assertOk()->json();

        $response = $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, $identity['browserId'])
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123456.789012',
                'channel_name' => 'private-' . $identity['channels']['tab'],
                'token' => $identity['tabToken'],
            ]);

        $response->assertOk()->assertJsonStructure(['auth']);
        $this->assertStringStartsWith('test-key:', (string) $response->json('auth'));

        $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, $identity['browserId'])
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123456.789012',
                'channel_name' => 'private-' . $identity['channels']['tab'],
                'token' => $identity['browserToken'],
            ])
            ->assertForbidden();

        $this->withCredentials()
            ->withCookie(BroadcastIdentity::BROWSER_COOKIE, $identity['browserId'])
            ->postJson('/broadcasting/auth', [
                'socket_id' => '123456.789012',
                'channel_name' => 'private-' . BroadcastIdentity::tabChannel((string) Str::uuid()),
                'token' => $identity['tabToken'],
            ])
            ->assertForbidden();
    }

    public function test_broadcast_command_dispatches_to_global_browser_and_tab_channels(): void
    {
        $browserId = (string) Str::uuid();
        $tabId = (string) Str::uuid();
        Event::fake([ServerCommand::class]);

        $this->artisan('app:broadcast', [
            'name' => 'ping',
            '--payload' => '{"force":true}',
        ])->expectsOutputToContain('Broadcast command [ping] to all clients.')->assertExitCode(Command::SUCCESS);

        Event::assertDispatched(ServerCommand::class, function (ServerCommand $event): bool {
            return $event->command === 'ping'
                && $event->payload === ['force' => true]
                && (string) $event->broadcastOn() === BroadcastIdentity::globalChannel();
        });

        $this->artisan('app:broadcast', [
            'name' => 'highlight',
            '--browser' => $browserId,
        ])->assertExitCode(Command::SUCCESS);

        Event::assertDispatched(ServerCommand::class, function (ServerCommand $event) use ($browserId): bool {
            return $event->command === 'highlight'
                && (string) $event->broadcastOn() === 'private-' . BroadcastIdentity::browserChannel($browserId);
        });

        $this->artisan('app:broadcast', [
            'name' => 'focus',
            '--tab' => $tabId,
        ])->assertExitCode(Command::SUCCESS);

        Event::assertDispatched(ServerCommand::class, function (ServerCommand $event) use ($tabId): bool {
            return $event->command === 'focus'
                && (string) $event->broadcastOn() === 'private-' . BroadcastIdentity::tabChannel($tabId);
        });

        $this->artisan('app:broadcast', [
            'name' => 'kick',
            '--tab' => $tabId,
        ])->assertExitCode(Command::SUCCESS);

        Event::assertDispatched(ServerCommand::class, function (ServerCommand $event) use ($tabId): bool {
            return $event->command === 'kick'
                && $event->payload === []
                && (string) $event->broadcastOn() === 'private-' . BroadcastIdentity::tabChannel($tabId);
        });

        $this->artisan('app:broadcast', [
            'name' => 'message',
            '--title' => ' Maintenance ',
            '--text' => ' Restarting soon ',
            '--severity' => 'success',
            '--browser' => $browserId,
        ])->assertExitCode(Command::SUCCESS);

        Event::assertDispatched(ServerCommand::class, function (ServerCommand $event) use ($browserId): bool {
            return $event->command === 'message'
                && $event->payload === ['title' => 'Maintenance', 'text' => 'Restarting soon', 'severity' => 'success']
                && (string) $event->broadcastOn() === 'private-' . BroadcastIdentity::browserChannel($browserId);
        });

        $this->artisan('app:broadcast', [
            'name' => 'message',
            '--payload' => '{"title":"Notice","text":"From payload"}',
        ])->assertExitCode(Command::SUCCESS);

        Event::assertDispatched(ServerCommand::class, function (ServerCommand $event): bool {
            return $event->command === 'message'
                && $event->payload === ['title' => 'Notice', 'text' => 'From payload', 'severity' => 'info']
                && (string) $event->broadcastOn() === BroadcastIdentity::globalChannel();
        });

        $this->artisan('app:broadcast', [
            'name' => 'message',
            '--payload' => '{"title":"Warning","text":"From payload","severity":"WARN"}',
        ])->assertExitCode(Command::SUCCESS);

        Event::assertDispatched(ServerCommand::class, function (ServerCommand $event): bool {
            return $event->command === 'message'
                && $event->payload === ['title' => 'Warning', 'text' => 'From payload', 'severity' => 'warn']
                && (string) $event->broadcastOn() === BroadcastIdentity::globalChannel();
        });
    }

    public function test_broadcast_command_validates_options(): void
    {
        $this->artisan('app:broadcast', [
            'name' => 'ping',
            '--global' => true,
            '--tab' => (string) Str::uuid(),
        ])->expectsOutputToContain('Use only one of --global, --browser, or --tab.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'ping',
            '--browser' => 'invalid',
        ])->expectsOutputToContain('The --browser option must be a valid UUID.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'ping',
            '--payload' => 'invalid',
        ])->expectsOutputToContain('The --payload option must be valid JSON.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'message',
        ])->expectsOutputToContain('The message command requires non-empty title and text.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'message',
            '--title' => 'Title',
        ])->expectsOutputToContain('The --title and --text options must be used together.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'message',
            '--payload' => '{"title":"Title"}',
        ])->expectsOutputToContain('The message command requires non-empty title and text.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'message',
            '--title' => 'Title',
            '--text' => 'Text',
            '--severity' => 'invalid',
        ])->expectsOutputToContain('The --severity option must be one of: success, info, warn, error, secondary, contrast.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'message',
            '--payload' => '{"title":"Title","text":"Text","severity":"invalid"}',
        ])->expectsOutputToContain('The message severity must be one of: success, info, warn, error, secondary, contrast.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'ping',
            '--title' => 'Title',
            '--text' => 'Text',
        ])->expectsOutputToContain('The --title and --text options can only be used with the message command.')->assertExitCode(Command::INVALID);

        $this->artisan('app:broadcast', [
            'name' => 'ping',
            '--severity' => 'success',
        ])->expectsOutputToContain('The --severity option can only be used with the message command.')->assertExitCode(Command::INVALID);
    }
}
