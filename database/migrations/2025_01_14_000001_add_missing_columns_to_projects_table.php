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
        // Add missing columns to projects table
        Schema::table('projects', function (Blueprint $table) {
            // Add merchant_id if it doesn't exist
            if (!Schema::hasColumn('projects', 'merchant_id')) {
                $table->foreignId('merchant_id')->after('id')->constrained('merchants')->onDelete('cascade');
            }

            // Add status if it doesn't exist
            if (!Schema::hasColumn('projects', 'status')) {
                $table->enum('status', ['active', 'paused', 'completed', 'archived'])->default('active')->after('title');
            }

            // Add created_by if it doesn't exist
            if (!Schema::hasColumn('projects', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('investor')->constrained('users')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropForeignKeyIfExists(['merchant_id']);
            $table->dropColumnIfExists('merchant_id');

            $table->dropColumnIfExists('status');

            $table->dropForeignKeyIfExists(['created_by']);
            $table->dropColumnIfExists('created_by');
        });
    }
};
