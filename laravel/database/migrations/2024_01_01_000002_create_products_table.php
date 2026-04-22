<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 旅遊商品主表。
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_code', 50)->unique()->comment('商品代碼，爬蟲來源唯一識別');
            $table->string('product_name')->comment('商品名稱');
            $table->string('keyword')->comment('爬蟲搜尋關鍵字');
            $table->string('destination', 100)->nullable()->comment('目的地');
            $table->unsignedSmallInteger('duration_days')->nullable()->comment('行程天數');
            $table->string('airline', 100)->nullable()->comment('航空公司');
            $table->boolean('is_active')->default(true)->comment('是否上架');
            $table->boolean('admin_override')->default(false)->comment('是否有管理者手動覆蓋');
            $table->string('override_note', 500)->nullable()->comment('覆蓋說明');
            $table->timestamps();
            $table->softDeletes();

            $table->index('destination');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
