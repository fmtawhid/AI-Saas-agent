<?php

namespace App\Services;

use App\Models\Agent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;

class GeminiService
{
    /**
     * Google Gemini API endpoint
     */
    private const API_ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent';

    /**
     * API key from environment
     */
    private string $apiKey;

    /**
     * Default model
     */
    private string $defaultModel = 'gemini-2.0-flash';

    /**
     * Agent instance for context
     */
    private ?Agent $agent = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->apiKey = config('services.gemini.key');
        if (!$this->apiKey) {
            throw new Exception('Google Gemini API key not configured in services.gemini.key');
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
     * Send a message to Gemini and get response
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

            // Build Gemini format request
            $contents = [];
            
            // Add system instruction as first message
            $contents[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => "You are an AI assistant with the following instructions:\n\n" . $systemPrompt]
                ]
            ];
            $contents[] = [
                'role' => 'model',
                'parts' => [
                    ['text' => 'I understand. I will follow these instructions in all my responses.']
                ]
            ];

            // Add conversation history
            foreach ($messages as $msg) {
                $contents[] = [
                    'role' => $msg['role'] === 'user' ? 'user' : 'model',
                    'parts' => [
                        ['text' => $msg['content']]
                    ]
                ];
            }

            // Add current user message
            $contents[] = [
                'role' => 'user',
                'parts' => [
                    ['text' => $userMessage]
                ]
            ];

            // Prepare request
            $payload = [
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => $this->agent->settings['temperature'] ?? 0.7,
                    'maxOutputTokens' => $this->agent->settings['max_tokens'] ?? 1024,
                ],
            ];

            // Call Gemini API
            $response = Http::timeout(30)->post(self::API_ENDPOINT . '?key=' . $this->apiKey, $payload);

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
                \Log::error('Gemini API Error', [
                    'status' => $response->status(),
                    'error' => $errorMessage,
                    'full_response' => $errorBody,
                    'model' => $this->agent->model_name ?? $this->defaultModel,
                    'api_key_prefix' => substr($this->apiKey, 0, 20),
                ]);
                
                return [
                    'success' => false,
                    'message' => 'Gemini API error: ' . trim((string)$errorMessage),
                ];
            }

            $data = $response->json();

            if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid response format from Gemini',
                ];
            }

            $aiMessage = $data['candidates'][0]['content']['parts'][0]['text'];

            // Log AI response
            $logData = $this->agent->logChat(
                $aiMessage,
                'assistant',
                $sessionId,
                [
                    'model' => $this->agent->model_name,
                    'finish_reason' => $data['candidates'][0]['finishReason'] ?? null,
                    'usage' => $data['usageMetadata'] ?? null,
                ]
            );

            return [
                'success' => true,
                'message' => $aiMessage,
                'session_id' => $sessionId,
                'data' => [
                    'chat_id' => $logData->id,
                    'usage' => $data['usageMetadata'] ?? null,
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
            $payload = [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => 'Say "OK" if you are working.']
                        ]
                    ]
                ],
            ];

            $response = Http::timeout(15)->post(self::API_ENDPOINT . '?key=' . $this->apiKey, $payload);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Google Gemini API key is valid',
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
