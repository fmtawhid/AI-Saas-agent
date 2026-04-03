<?php

// Direct API test
$apiKey = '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';

echo "Testing OpenRouter API...\n";
echo "==============================\n\n";

// Test 1: GET models endpoint
echo "TEST 1: GET /api/v1/models\n";
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => 'https://openrouter.ai/api/v1/models',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'HTTP-Referer: http://AI-Saas-agent.test',
    ],
]);
$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
echo "HTTP Code: " . $httpCode . "\n";
echo "Response snippet: " . substr($response, 0, 300) . "\n\n";
curl_close($curl);

// Test 2: Check if API key is even valid
echo "TEST 2: GET /api/v1/auth/key with details\n";
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => 'https://openrouter.ai/api/v1/auth/key',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
    ],
]);
$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
echo "HTTP Code: " . $httpCode . "\n";
echo "Response: " . $response . "\n\n";
curl_close($curl);

// Test 3: Try POST with different headers
echo "TEST 3: POST /api/v1/chat/completions (with verbose curl info)\n";
$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => 'https://openrouter.ai/api/v1/chat/completions',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_POST => true,
    CURLOPT_VERBOSE => true,
    CURLOPT_STDERR => fopen('php://stdout', 'w'),
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $apiKey,
        'HTTP-Referer: http://AI-Saas-agent.test',
        'Content-Type: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => 'meta-llama/llama-3-8b-instruct:free',
        'messages' => [['role' => 'user', 'content' => 'test']],
    ]),
]);
$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
echo "\n\nHTTP Code: " . $httpCode . "\n";
echo "Response Length: " . strlen($response) . "\n";
echo "Response: " . substr($response, 0, 500) . "\n";
curl_close($curl);

