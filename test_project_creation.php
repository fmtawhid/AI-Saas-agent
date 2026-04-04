<?php

// Test script to verify agent can create projects

$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Agent;
use App\Models\Merchant;

// Get the first agent with a merchant
$agent = Agent::whereNotNull('merchant_id')->first();

if (!$agent) {
    echo "❌ No agent found with merchant_id\n";
    exit(1);
}

echo "✅ Using Agent: " . $agent->name . " (ID: " . $agent->id . ")\n";
echo "✅ Merchant ID: " . $agent->merchant_id . "\n";

// Count projects before
$projectsBefore = $agent->merchant->projects()->count();
echo "✅ Projects before: " . $projectsBefore . "\n";

// Create a test project using the exact logic from the controller
try {
    $project = $agent->merchant->projects()->create([
        'title' => 'Test Project - ' . date('Y-m-d H:i:s'),
        'description' => 'This is a test project created via agent API',
        'status' => 'active',
        'created_by' => null, // No user authenticated
    ]);

    $projectsAfter = $agent->merchant->projects()->count();
    
    echo "✅ Project created successfully!\n";
    echo "   - ID: " . $project->id . "\n";
    echo "   - Title: " . $project->title . "\n";
    echo "   - Status: " . $project->status . "\n";
    echo "   - Merchant ID: " . $project->merchant_id . "\n";
    echo "✅ Projects after: " . $projectsAfter . "\n";
    
    if ($projectsAfter > $projectsBefore) {
        echo "\n✅ SUCCESS: Project was created and saved to database!\n";
    } else {
        echo "\n❌ FAILED: Project count didn't increase\n";
    }
    
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
