<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'is_default_sale_order')) {
                $table->boolean('is_default_sale_order')
                    ->default(false)
                    ->after('zero_stock_date')
                    ->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'is_default_sale_order')) {
                $table->dropColumn('is_default_sale_order');
            }
        });
    }
};
