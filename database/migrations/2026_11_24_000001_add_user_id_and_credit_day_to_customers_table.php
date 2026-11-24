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
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('customers', 'credit_day')) {
                $table->string('credit_day', 20)->nullable()->after('credit_days');
            }
            if (!Schema::hasColumn('customers', 'is_default_dismissed')) {
                $table->boolean('is_default_dismissed')->default(false)->after('credit_day');
            }
            if (!Schema::hasColumn('customers', 'default_dismissed_at')) {
                $table->timestamp('default_dismissed_at')->nullable()->after('is_default_dismissed');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
            if (Schema::hasColumn('customers', 'credit_day')) {
                $table->dropColumn('credit_day');
            }
            if (Schema::hasColumn('customers', 'is_default_dismissed')) {
                $table->dropColumn('is_default_dismissed');
            }
            if (Schema::hasColumn('customers', 'default_dismissed_at')) {
                $table->dropColumn('default_dismissed_at');
            }
        });
    }
};
