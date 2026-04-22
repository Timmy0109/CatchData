<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 旅遊商品報價表，每筆對應一個出發日期的價格快照。
     */
    public function up(): void
    {
        Schema::create('product_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->onDelete('cascade')
                ->comment('關聯商品');
            $table->string('product_code', 50)->comment('商品代碼（冗餘，查詢加速）');
            $table->date('go_date')->comment('出發日期');
            $table->unsignedInteger('price')->comment('票價（TWD，無小數）');
            $table->unsignedSmallInteger('seats_available')->default(0)->comment('剩餘座位數');
            $table->string('source_table', 100)->nullable()->comment('資料來源暫存表名');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['product_code', 'go_date']);
            $table->index('go_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_prices');
    }
};
