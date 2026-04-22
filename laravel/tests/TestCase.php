<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * 覆寫 createApplication，確保在 RefreshDatabase 運行前
     * 將 pgsql 連線指向獨立的 travel_test 資料庫。
     */
    public function createApplication(): \Illuminate\Foundation\Application
    {
        $app = parent::createApplication();

        // Docker OS env var 無法被 phpunit.xml 覆寫，故在此強制設定
        $app['config']->set('database.connections.pgsql.database', 'travel_test');
        DB::purge('pgsql');

        return $app;
    }
}
