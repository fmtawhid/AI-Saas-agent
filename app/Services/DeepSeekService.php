<?php

namespace App\Services;

use App\Models\Agent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;

class DeepSeekService
{
    /**
     * DeepSeek API endpoint
     */
    private const API_ENDPOINT = 'https://api.deepseek.com/chat/completions';

    /**
     * API key from environment
     */
    private string $apiKey;

    /**
     * Default model
     */
    private string $defaultModel = 'deepseek-chat';

    /**
     * Agent instance for context
     */
    private ?Agent $agent = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->apiKey = config('services.deepseek.key');
        if (!$this->apiKey) {
            throw new Exception('DeepSeek API key not configured in services.deepseek.key');
        }
    }

    /**
     * Set the agent for this service instance
     */
    public function setAgent(Agent $agent): self
    {
        $this->agent = $agent;
        return $this;
    }

    /**
     * Send a message to DeepSeek and get response
     */
    public function chat(
        string $userMessage,
        ?string $sessionId = null,
        ?array $metadata = null
    ): array {
        if (!$this->agent) {
            return [
                'success' => false,
                'message' => 'Agent not set. Call setAgent() first.',
            ];
        }

        try {
            // Generate session ID if not provided
            $sessionId = $sessionId ?? Str::uuid()->toString();

            // Log user message
            $this->agent->logChat($userMessage, 'user', $sessionId, $metadata);

            // Get conversation history
            $messages = $this->buildConversationContext($sessionId);

            // Get enriched system prompt
            $systemPrompt = $this->agent->getEnrichedSystemPrompt();

            // Prepare request
            $payload = [
                'model' => $this->agent->model_name ?? $this->defaultModel,
                'messages' => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $messages,
                    [['role' => 'user', 'content' => $userMessage]]
                ),
                'temperature' => $this->agent->settings['temperature'] ?? 0.7,
                'max_tokens' => $this->agent->settings['max_tokens'] ?? 1024,
            ];

            // Call DeepSeek API
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(30)->post(self::API_ENDPOINT, $payload);

            if (!$response->successful()) {
                // Parse error response
                $errorBody = $response->body();
                $errorData = @json_decode($errorBody, true) ?: [];
                
                $errorMessage = null;
                if (!empty($errorData['error'])) {
                    if (is_array($errorData['error'])) {
                        $errorMessage = $errorData['error']['message'] ?? json_encode($errorData['error']);
                    } else {
                        $errorMessage = $errorData['error'];
                    }
                } elseif (!empty($errorData['message'])) {
                    $errorMessage = $errorData['message'];
                } else {
                    $errorMessage = "HTTP {$response->status()}: " . substr($errorBody, 0, 200);
                }
                
                // Log the error
                \Log::error('DeepSeek API Error', [
                    'status' => $response->status(),
                    'error' => $errorMessage,
                    'full_response' => $errorBody,
                    'model' => $this->agent->model_name ?? $this->defaultModel,
                    'api_key_prefix' => substr($this->apiKey, 0, 20),
                ]);
                
                return [
                    'success' => false,
                    'message' => 'DeepSeek API error: ' . trim((string)$errorMessage),
                ];
            }

            $data = $response->json();

            if (!isset($data['choices'][0]['message']['content'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid response format from DeepSeek',
                ];
            }

            $aiMessage = $data['choices'][0]['message']['content'];

            // Log AI response
            $logData = $this->agent->logChat(
                $aiMessage,
                'assistant',
                $sessionId,
                [
                    'model' => $this->agent->model_name,
                    'finish_reason' => $data['choices'][0]['finish_reason'] ?? null,
                    'usage' => $data['usage'] ?? null,
                ]
            );

            return [
                'success' => true,
                'message' => $aiMessage,
                'session_id' => $sessionId,
                'data' => [
                    'chat_id' => $logData->id,
                    'usage' => $data['usage'] ?? null,
                ],
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Build conversation context from chat history
     */
    private function buildConversationContext(string $sessionId): array
    {
        return $this->agent->getFormattedConversationHistory($sessionId, 10);
    }

    /**
     * Test the API key connectivity
     */
    public function testConnection(): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
            ])->timeout(15)->post(self::API_ENDPOINT, [
                'model' => 'deepseek-chat',
                'messages' => [
                    ['role' => 'user', 'content' => 'Say "OK" if you are working.'],
                ],
                'max_tokens' => 50,
            ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'DeepSeek API key is valid',
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'API returned status ' . $response->status(),
                    'status' => $response->status(),
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }
}
