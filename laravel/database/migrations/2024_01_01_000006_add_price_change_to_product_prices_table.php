<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_prices', function (Blueprint $table) {
            $table->string('price_change', 16)->nullable()->after('source_table');
            $table->integer('previous_price')->nullable()->after('price_change');
            $table->index('price_change');
        });
    }

    public function down(): void
    {
        Schema::table('product_prices', function (Blueprint $table) {
            $table->dropIndex(['price_change']);
            $table->dropColumn(['price_change', 'previous_price']);
        });
    }
};
