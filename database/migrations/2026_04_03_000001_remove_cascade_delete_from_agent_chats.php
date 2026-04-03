<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('agent_chats', function (Blueprint $table) {
            // Drop the old cascading foreign key
            $table->dropForeign(['agent_id']);
            
            // Add new foreign key without cascade - preserves chat history
            $table->foreign('agent_id')
                ->references('id')
                ->on('agents');
        });
    }

    public function down(): void
    {
        Schema::table('agent_chats', function (Blueprint $table) {
            $table->dropForeign(['agent_id']);
            
            // Restore old cascading constraint
            $table->foreign('agent_id')
                ->references('id')
                ->on('agents')
                ->onDelete('cascade');
        });
    }
};
