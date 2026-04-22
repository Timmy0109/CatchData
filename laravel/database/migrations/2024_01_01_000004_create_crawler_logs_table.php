<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 爬蟲執行紀錄表。
     * status: 0 = 執行中, 1 = 成功, 2 = 失敗
     */
    public function up(): void
    {
        Schema::create('crawler_logs', function (Blueprint $table) {
            $table->id();
            $table->date('run_date')->comment('爬蟲執行日期');
            $table->string('raw_table', 100)->comment('寫入的暫存表名稱');
            $table->string('keyword')->comment('本次爬蟲使用的搜尋關鍵字');
            $table->unsignedTinyInteger('status')->default(0)->comment('0=執行中, 1=成功, 2=失敗');
            $table->string('error_code', 50)->nullable()->comment('錯誤代碼');
            $table->text('error_message')->nullable()->comment('錯誤訊息');
            $table->unsignedInteger('total_rows')->default(0)->comment('本次爬取筆數');
            $table->unsignedInteger('token_used')->default(0)->comment('Gemini Token 消耗量');
            $table->timestamps();

            $table->index('run_date');
            $table->index(['run_date', 'raw_table']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crawler_logs');
    }
};
