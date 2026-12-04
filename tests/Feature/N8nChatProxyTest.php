<?php

namespace Tests\Feature;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Feature tests for the authenticated n8n chat proxy route.
 *
 * Coverage: x-api-key forwarding, per-user session scoping,
 * guest rejection, non-JSON rejection, fallback replies, widget visibility.
 */
class N8nChatProxyTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_URL = 'http://n8n.test/webhook/chat';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'local',
            'filament-n8n-chat.webhook_url' => self::WEBHOOK_URL,
            'filament-n8n-chat.api_key' => 'secret-key',
        ]);
    }

    /**
     * An authenticated request is forwarded to n8n with the x-api-key header,
     * a user-scoped session id, and n8n's response is returned as-is.
     */
    public function test_it_forwards_the_request_with_the_api_key(): void
    {
        Http::fake([self::WEBHOOK_URL => Http::response(['output' => 'Hi!'], 200)]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('filament.dashboard.n8n-chat'), [
                'action' => 'sendMessage',
                'sessionId' => 'abc',
                'chatInput' => 'Hello',
            ])
            ->assertOk()
            ->assertExactJson(['output' => 'Hi!']);

        Http::assertSent(fn (Request $request): bool => $request->url() === self::WEBHOOK_URL
            && $request->header('x-api-key') === ['secret-key']
            && $request['sessionId'] === $user->id.':abc'
            && $request['chatInput'] === 'Hello');
    }

    /**
     * The widget's page-load history request is answered locally with an
     * empty history, so it never triggers the AI workflow.
     */
    public function test_load_previous_session_is_answered_without_calling_n8n(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->postJson(route('filament.dashboard.n8n-chat'), [
                'action' => 'loadPreviousSession',
                'sessionId' => 'abc',
            ])
            ->assertOk()
            ->assertExactJson(['data' => []]);

        Http::assertNothingSent();
    }

    /**
     * Guests cannot reach the proxy, and nothing is sent to n8n.
     */
    public function test_guests_are_rejected(): void
    {
        Http::fake();

        $this->postJson(route('filament.dashboard.n8n-chat'), ['action' => 'sendMessage'])
            ->assertUnauthorized();

        Http::assertNothingSent();
    }

    /**
     * Non-JSON bodies (e.g. cross-site form posts) are rejected.
     */
    public function test_non_json_requests_are_rejected(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('filament.dashboard.n8n-chat'), ['action' => 'sendMessage'])
            ->assertStatus(415);

        Http::assertNothingSent();
    }

    /**
     * When n8n is unreachable, errors, or returns no usable "output",
     * the widget still receives a readable fallback reply.
     */
    #[DataProvider('unusableUpstreamResponses')]
    public function test_it_returns_a_fallback_reply_when_n8n_fails(Closure $fake): void
    {
        Http::fake($fake);

        $this->actingAs(User::factory()->create())
            ->postJson(route('filament.dashboard.n8n-chat'), ['action' => 'sendMessage', 'chatInput' => 'Hi'])
            ->assertOk()
            ->assertExactJson(['output' => 'Sorry, the assistant is unavailable right now. Please try again in a moment.']);
    }

    /**
     * @return array<string, array{0: Closure}>
     */
    public static function unusableUpstreamResponses(): array
    {
        return [
            'connection error' => [fn () => throw new ConnectionException('down')],
            'server error' => [fn () => Http::response(['message' => 'Workflow failed'], 500)],
            'empty body' => [fn () => Http::response('', 200)],
            'missing output' => [fn () => Http::response(['foo' => 'bar'], 200)],
        ];
    }

    /**
     * The widget is rendered for logged-in users, points at the proxy route,
     * and never leaks the real webhook URL or the API key.
     */
    public function test_widget_is_shown_after_login_without_leaking_secrets(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('createChat', false)
            ->assertSee(route('filament.dashboard.n8n-chat'), false)
            ->assertDontSee(self::WEBHOOK_URL, false)
            ->assertDontSee('secret-key', false);
    }

    /**
     * The widget is not rendered for guests (login page / after logout).
     */
    public function test_widget_is_hidden_for_guests(): void
    {
        $this->get('/dashboard/login')
            ->assertOk()
            ->assertDontSee('createChat', false);
    }
}
