<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DebugController extends Controller
{
    /**
     * Debug API configuration and connectivity
     */
    public function checkApiConfig()
    {
        $apiKey = config('services.openrouter.key');
        $envKey = env('OPENROUTER_API_KEY');
        
        return response()->json([
            'api_key_from_config' => $apiKey ? 'Set (' . substr($apiKey, 0, 20) . '...)' : 'NOT SET',
            'api_key_from_env' => $envKey ? 'Set (' . substr($envKey, 0, 20) . '...)' : 'NOT SET',
            'app_url' => config('app.url'),
            'keys_match' => $apiKey === $envKey ? 'Yes' : 'No (keys do not match)',
        ]);
    }

    /**
     * Test OpenRouter API endpoint directly
     */
    public function testOpenRouterEndpoint()
    {
        $apiKey = config('services.openrouter.key');
        
        if (!$apiKey) {
            return response()->json([
                'error' => 'API key not configured',
            ], 400);
        }

        try {
            // Test 1: Simple GET to models endpoint
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'HTTP-Referer' => config('app.url'),
                'X-Title' => 'Test',
            ])->timeout(15)->get('https://openrouter.ai/api/v1/models');

            return response()->json([
                'test' => 'GET /api/v1/models',
                'status' => $response->status(),
                'headers' => [
                    'Content-Type' => $response->header('Content-Type'),
                    'Content-Length' => $response->header('Content-Length'),
                ],
                'body_snippet' => substr($response->body(), 0, 200),
                'is_json' => json_decode($response->body()) !== null ? 'Yes' : 'No',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        }
    }

    /**
     * Test chat endpoint with detailed debugging
     */
    public function testChatEndpoint()
    {
        $apiKey = config('services.openrouter.key');
        
        if (!$apiKey) {
            return response()->json(['error' => 'API key not configured'], 400);
        }

        try {
            $payload = [
                'model' => 'meta-llama/llama-3-8b-instruct:free',
                'messages' => [
                    ['role' => 'user', 'content' => 'Hello, can you respond?'],
                ],
                'max_tokens' => 100,
            ];

            // Make the request exactly as we do in the service
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'HTTP-Referer' => config('app.url'),
                'X-Title' => 'Test-Chat',
                'Content-Type' => 'application/json',
            ])->timeout(30)->post('https://openrouter.ai/api/v1/chat/completions', $payload);

            return response()->json([
                'test' => 'POST /api/v1/chat/completions',
                'status' => $response->status(),
                'successful' => $response->successful(),
                'headers' => [
                    'Content-Type' => $response->header('Content-Type'),
                    'x-total-cost' => $response->header('x-total-cost'),
                ],
                'payload' => $payload,
                'response_body' => json_decode($response->body(), true) ?: substr($response->body(), 0, 500),
                'raw_body' => substr($response->body(), 0, 1000),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], 500);
        }
    }
}
