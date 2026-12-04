<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Forwards n8n chat widget requests from the browser to the n8n webhook.
 *
 * The browser only talks to this same-origin, authenticated route, so there is
 * no CORS involved and neither the webhook URL nor the API key reach the client.
 * Every reply is normalized to the `{"output": "..."}` shape the widget renders.
 */
class N8nChatProxyController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if (! $request->isJson()) {
            return response()->json(['message' => 'Unsupported media type.'], 415);
        }

        $payload = $request->json()->all();

        if (($payload['action'] ?? null) === 'loadPreviousSession') {
            return response()->json(['data' => []]);
        }

        if (isset($payload['sessionId']) && is_string($payload['sessionId'])) {
            $payload['sessionId'] = $request->user()->getAuthIdentifier().':'.$payload['sessionId'];
        }

        try {
            $upstream = Http::withHeaders([
                'x-api-key' => (string) config('filament-n8n-chat.api_key'),
            ])
                ->acceptJson()
                ->timeout((int) config('filament-n8n-chat.timeout', 120))
                ->post((string) config('filament-n8n-chat.webhook_url'), $payload);
        } catch (ConnectionException $exception) {
            Log::warning('n8n chat webhook is unreachable.', ['error' => $exception->getMessage()]);

            return $this->fallbackReply();
        }

        $output = $upstream->successful() ? $upstream->json('output') : null;

        if (! is_string($output) || trim($output) === '') {
            Log::warning('n8n chat webhook returned an unusable reply.', [
                'status' => $upstream->status(),
                'body' => mb_substr($upstream->body(), 0, 500),
            ]);

            return $this->fallbackReply();
        }

        return response()->json(['output' => $output]);
    }

    private function fallbackReply(): JsonResponse
    {
        return response()->json([
            'output' => __('Sorry, the assistant is unavailable right now. Please try again in a moment.'),
        ]);
    }
}
