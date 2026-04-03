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
        Schema::create('agent_knowledge', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->onDelete('cascade');
            
            $table->enum('data_type', ['text', 'file', 'url', 'context'])->default('text');
            $table->string('title')->nullable(); // Friendly name for the knowledge
            $table->longText('content'); // The actual training data
            
            $table->string('source_url')->nullable(); // If imported from URL
            $table->string('file_path')->nullable(); // If from file upload
            
            $table->integer('usage_count')->default(0); // Track usage for analytics
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_knowledge');
    }
};
