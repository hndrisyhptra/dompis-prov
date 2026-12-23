<?php

use App\Jobs\SyncIndihomeOrders;
use App\Services\Sheets\IndihomeSheetSource;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('olo:refresh-order-aging')->dailyAt('00:05')->timezone('Asia/Jakarta')->withoutOverlapping();
Schedule::command('olo:telegram-retry')->everyMinute()->withoutOverlapping();
Schedule::call(fn () => SyncIndihomeOrders::enqueue())->name('indihome-orders-sync')->hourly()->timezone('Asia/Jakarta')
    ->when(fn () => config('olo.indihome.auto_sync') && IndihomeSheetSource::configurationError() === null
        && Schema::hasTable('indihome_sync_runs') && Schema::hasTable('indihome_work_orders'));
