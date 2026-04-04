<?php

namespace App\Services;

use App\Models\Agent;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;

class OpenRouterService
{
    /**
     * OpenRouter API endpoint
     */
    private const API_ENDPOINT = 'https://openrouter.ai/api/v1/chat/completions';

    /**
     * API key from environment
     */
    private string $apiKey;

    /**
     * Default model from environment or fallback
     */
    private string $defaultModel = 'google/gemma-3-12b-it:free';

    /**
     * Agent instance for context
     */
    private ?Agent $agent = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->apiKey = config('services.openrouter.key');
        if (!$this->apiKey) {
            throw new Exception('OpenRouter API key not configured in services.openrouter.key');
        }
    }

    /**
     * Set the agent for this service instance
     * 
     * @param Agent $agent
     * @return self
     */
    public function setAgent(Agent $agent): self
    {
        $this->agent = $agent;
        return $this;
    }

    /**
     * Send a message to OpenRouter and get response
     * This is the main method for agent communication
     * 
     * @param string $userMessage The user's input
     * @param string|null $sessionId For conversation continuity
     * @param array|null $metadata Additional metadata to store
     * @return array ['success' => bool, 'message' => string, 'data' => array]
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

            // Call OpenRouter with increased timeout
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'HTTP-Referer' => config('app.url'),
                'X-Title' => 'AI-SaaS-Agent',
                'Content-Type' => 'application/json',
            ])->timeout(120)->connectTimeout(30)->post(self::API_ENDPOINT, $payload);

            if (!$response->successful()) {
                // Parse error response - try to get meaningful message
                $errorBody = $response->body();
                $errorData = @json_decode($errorBody, true) ?: [];
                
                $errorMessage = null;
                if (!empty($errorData['error'])) {
                    if (is_array($errorData['error'])) {
                        $errorMessage = $errorData['error']['message'] ?? json_encode($errorData['error']);
                        
                        // Check for rate limiting and extract detailed info
                        if (!empty($errorData['error']['metadata']['raw'])) {
                            $rawError = $errorData['error']['metadata']['raw'];
                            $errorMessage = $rawError;
                        }
                    } else {
                        $errorMessage = $errorData['error'];
                    }
                } elseif (!empty($errorData['message'])) {
                    $errorMessage = $errorData['message'];
                } else {
                    $errorMessage = "HTTP {$response->status()}: " . substr($errorBody, 0, 200);
                }
                
                // Log the full error for debugging
                \Log::error('OpenRouter API Error', [
                    'status' => $response->status(),
                    'error' => $errorMessage,
                    'full_response' => $errorBody,
                    'model' => $this->agent->model_name ?? $this->defaultModel,
                    'payload' => json_encode($payload),
                    'api_key_prefix' => substr($this->apiKey, 0, 20),
                ]);
                
                return [
                    'success' => false,
                    'message' => 'OpenRouter API error: ' . trim((string)$errorMessage),
                ];
            }

            $data = $response->json();

            if (!isset($data['choices'][0]['message']['content'])) {
                return [
                    'success' => false,
                    'message' => 'Invalid response format from OpenRouter',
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

            // Check for agent delegation patterns
            $delegationResult = $this->checkForDelegation($aiMessage, $userMessage, $sessionId);

            return [
                'success' => true,
                'message' => $aiMessage,
                'session_id' => $sessionId,
                'data' => [
                    'chat_id' => $logData->id,
                    'usage' => $data['usage'] ?? null,
                    'delegated_to' => $delegationResult,
                ],
            ];
        } catch (Exception $e) {
            $errorMsg = $e->getMessage();
            
            // Handle timeout errors specifically
            if (strpos($errorMsg, 'timed out') !== false || strpos($errorMsg, 'timeout') !== false) {
                return [
                    'success' => false,
                    'message' => 'API request timed out. The service may be slow. Please try again.',
                ];
            }
            
            // Log error for debugging
            \Log::error('OpenRouter Service Error', [
                'error' => $errorMsg,
                'agent_id' => $this->agent?->id,
                'model' => $this->agent?->model_name,
            ]);
            
            return [
                'success' => false,
                'message' => 'Service error: ' . $errorMsg,
            ];
        }
    }

    /**
     * Build conversation context from chat history
     * Includes previous messages from this session
     * 
     * @param string $sessionId
     * @return array
     */
    private function buildConversationContext(string $sessionId): array
    {
        // Limit to 5 recent messages to reduce payload size and avoid 400 errors
        return $this->agent->getFormattedConversationHistory($sessionId, 5);
    }

    /**
     * Check if the AI agent is delegating to a sub-agent
     * 
     * Patterns:
     * - "I'll ask the CMO about this"
     * - "Let me delegate this to the CMO"
     * - "@CMO please handle this"
     * 
     * @param string $aiMessage
     * @param string $userMessage
     * @param string $sessionId
     * @return array|null
     */
    private function checkForDelegation(string $aiMessage, string $userMessage, string $sessionId): ?array
    {
        // Skip if not a boss agent
        if (!$this->agent->isBossAgent()) {
            return null;
        }

        // Check for delegation patterns
        $delegationKeywords = ['delegate', 'ask the', '@', 'let me get', 'ill get', 'ill ask'];
        $lowerMessage = strtolower($aiMessage);

        // Quick check
        $shouldDelegate = false;
        foreach ($delegationKeywords as $keyword) {
            if (strpos($lowerMessage, $keyword) !== false) {
                $shouldDelegate = true;
                break;
            }
        }

        if (!$shouldDelegate) {
            return null;
        }

        // Try to extract the role/agent name
        $roles = ['CMO', 'CFO', 'CTO', 'HR'];
        $targetRole = null;

        foreach ($roles as $role) {
            if (stripos($aiMessage, $role) !== false) {
                $targetRole = $role;
                break;
            }
        }

        if (!$targetRole) {
            return null;
        }

        // Find the sub-agent
        $subAgent = $this->agent->delegateTo($targetRole);

        if (!$subAgent) {
            return null; // No matching sub-agent found
        }

        // Delegate to the sub-agent
        try {
            $delegateService = new self();
            $delegateService->setAgent($subAgent);

            // Send the combined context to the sub-agent
            $combinedMessage = "Boss Agent ({$this->agent->name}) delegated this: {$userMessage}";
            $result = $delegateService->chat($combinedMessage, $sessionId);

            return [
                'delegated_to' => $subAgent->name,
                'role' => $subAgent->role,
                'result' => $result['message'] ?? 'Delegation processed',
            ];
        } catch (Exception $e) {
            return [
                'delegated_to' => $subAgent->name,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Simulate streaming response (for real-time UI updates)
     * Note: OpenRouter may or may not support streaming - adjust based on your needs
     * 
     * @param string $userMessage
     * @param callable $callback Called with each chunk
     * @param string|null $sessionId
     * @return void
     */
    public function chatStream(
        string $userMessage,
        callable $callback,
        ?string $sessionId = null
    ): void {
        if (!$this->agent) {
            return;
        }

        try {
            $sessionId = $sessionId ?? Str::uuid()->toString();
            $this->agent->logChat($userMessage, 'user', $sessionId);

            $messages = $this->buildConversationContext($sessionId);
            $systemPrompt = $this->agent->getEnrichedSystemPrompt();

            $payload = [
                'model' => $this->agent->model_name ?? $this->defaultModel,
                'messages' => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $messages,
                    [['role' => 'user', 'content' => $userMessage]]
                ),
                'stream' => true,
                'temperature' => $this->agent->settings['temperature'] ?? 0.7,
            ];

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'HTTP-Referer' => config('app.url'),
            ])->post(self::API_ENDPOINT, $payload);

            // Handle streaming response
            foreach (explode("\n", $response->body()) as $line) {
                if (strpos($line, 'data: ') === 0) {
                    $json = json_decode(substr($line, 6), true);
                    if (isset($json['choices'][0]['delta']['content'])) {
                        $callback($json['choices'][0]['delta']['content']);
                    }
                }
            }
        } catch (Exception $e) {
            $callback("Error: " . $e->getMessage());
        }
    }

    /**
     * Get available models from OpenRouter
     * Cache this for 24 hours
     * 
     * @return array
     */
    public static function getAvailableModels(): array
    {
        try {
            $cached = cache()->remember('openrouter_models', 86400, function () {
                $response = Http::withHeaders([
                    'HTTP-Referer' => config('app.url'),
                ])->get('https://openrouter.ai/api/v1/models');

                if ($response->successful()) {
                    return $response->json('data', []);
                }

                return [];
            });

            return $cached;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Test the API key connectivity with detailed response
     * 
     * @return array
     */
    public function testConnection(): array
    {
        try {
            // First, check basic connectivity
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'HTTP-Referer' => config('app.url'),
                'X-Title' => 'AI-SaaS-Agent-Test',
            ])->timeout(30)->get('https://openrouter.ai/api/v1/models');

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'message' => "API returned status {$response->status()}",
                    'status' => $response->status(),
                ];
            }

            // Check if response is JSON or HTML
            $contentType = $response->header('Content-Type');
            if (strpos($contentType, 'application/json') === false) {
                return [
                    'success' => false,
                    'message' => 'Invalid response format. API key may be invalid or expired.',
                    'content_type' => $contentType,
                ];
            }

            $data = $response->json();
            return [
                'success' => true,
                'message' => 'API key is valid',
                'models_count' => count($data['data'] ?? []),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ];
        }
    }
}
