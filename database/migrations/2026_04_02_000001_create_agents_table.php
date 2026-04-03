<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('merchants')->onDelete('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('agents')->onDelete('cascade');
            
            $table->string('name');
            $table->enum('role', ['CEO', 'CMO', 'CFO', 'CTO', 'HR', 'CUSTOM'])->default('CUSTOM');
            $table->longText('system_prompt'); // The agent's personality/instructions
            
            $table->string('model_name')->default('meta-llama/llama-3-8b-instruct:free');
            $table->json('enabled_tools')->nullable(); // e.g., ["facebook", "whatsapp", "google_calendar", "email"]
            $table->json('settings')->nullable(); // Additional config (temperature, max_tokens, etc.)
            
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0); // For ordering sub-agents
            
            $table->string('avatar_url')->nullable();
            $table->text('description')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
