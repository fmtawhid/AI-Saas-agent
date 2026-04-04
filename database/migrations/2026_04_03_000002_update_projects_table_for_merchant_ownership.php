<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            // Add merchant_id and created_by if they don't exist
            if (!Schema::hasColumn('projects', 'merchant_id')) {
                $table->foreignId('merchant_id')->nullable()->after('id')->constrained('merchants')->onDelete('cascade');
            }
            if (!Schema::hasColumn('projects', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('merchant_id')->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('projects', 'status')) {
                $table->string('status')->default('active')->after('investor');
            }
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'merchant_id')) {
                $table->dropForeign(['merchant_id']);
                $table->dropColumn('merchant_id');
            }
            if (Schema::hasColumn('projects', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('projects', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
