<?php

use App\Http\Controllers\AreaDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoqController;
use App\Http\Controllers\BranchDashboardController;
use App\Http\Controllers\BranchMappingController;
use App\Http\Controllers\BranchProgressController;
use App\Http\Controllers\BulkProgressController;
use App\Http\Controllers\IndihomeOrderController;
use App\Http\Controllers\IndihomeDashboardOrdersController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MaterialReportController;
use App\Http\Controllers\OrderExportController;
use App\Http\Controllers\PriorityBulkController;
use App\Http\Controllers\PriorityOrderController;
use App\Http\Controllers\PublicMonitoringController;
use App\Http\Controllers\RevenueOverviewController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TelegramMaterialWebhookController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Controllers\WorkOrderDeviceController;
use App\Http\Controllers\WorkOrderImportController;
use App\Http\Controllers\WorkOrderKmlController;
use App\Http\Middleware\ActiveUser;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:60,1', 'cache.headers:private;no_store'])->name('public.')->group(function () {
    Route::get('/', [PublicMonitoringController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/indihome/orders', IndihomeDashboardOrdersController::class)->name('indihome-orders');
    Route::get('/monitoring-prioritas', [PublicMonitoringController::class, 'priorities'])->name('priorities');
    Route::get('/work-orders/ringkasan', [PublicMonitoringController::class, 'orders'])->name('orders');
});
Route::post('/api/telegram/material/webhook', TelegramMaterialWebhookController::class)->middleware('throttle:120,1')->name('telegram.material.webhook');
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::middleware(['auth', ActiveUser::class])->group(function () {
    Route::prefix('master-data')->name('master-data.')->middleware('can:manage-master-data')->group(function () {
        Route::get('/', fn () => redirect()->route('master-data.index', 'regions'));
        Route::get('/{masterType}', [MasterDataController::class, 'index'])->name('index');
        Route::get('/{masterType}/create', [MasterDataController::class, 'create'])->name('create');
        Route::post('/{masterType}', [MasterDataController::class, 'store'])->name('store');
        Route::get('/{masterType}/{record}/edit', [MasterDataController::class, 'edit'])->whereNumber('record')->name('edit');
        Route::put('/{masterType}/{record}', [MasterDataController::class, 'update'])->whereNumber('record')->name('update');
        Route::get('/{masterType}/{record}/delete', [MasterDataController::class, 'confirmDelete'])->whereNumber('record')->name('confirm-delete');
        Route::delete('/{masterType}/{record}', [MasterDataController::class, 'destroy'])->whereNumber('record')->name('destroy');
    });
    Route::get('/dashboard', [AreaDashboardController::class, 'index'])->middleware('can:area-dashboard')->name('area.dashboard');
    Route::get('/area/dashboard/indihome/orders', IndihomeDashboardOrdersController::class)
        ->middleware(['can:area-dashboard', 'throttle:60,1'])->name('area.indihome-orders');
    Route::get('/work-orders/export', [OrderExportController::class, 'orders'])->middleware('throttle:20,1')->name('work-orders.export');
    Route::get('/priority-orders/export', [OrderExportController::class, 'priorities'])->middleware(['can:priority-orders', 'throttle:20,1'])->name('priorities.export');
    Route::get('/revenue', [RevenueOverviewController::class, 'index'])->middleware('can:revenue-overview')->name('revenue.index');
    Route::get('/branch/dashboard', [BranchDashboardController::class, 'index'])->name('branch.dashboard');
    Route::get('/branch/material', fn () => redirect()->route('materials.index'))->name('branch.material');
    Route::get('/materials', [MaterialReportController::class, 'index'])->name('materials.index');
    Route::get('/materials/template', [MaterialReportController::class, 'template'])->name('materials.template');
    Route::get('/materials/template/download', [MaterialReportController::class, 'downloadTemplate'])->name('materials.template.download');
    Route::get('/materials/{materialReport}', [MaterialReportController::class, 'show'])->name('materials.show');
    Route::post('/issues/{issue}/notes', [BranchProgressController::class, 'addIssueNote'])->name('issues.notes');
    Route::resource('users', UserManagementController::class)->only(['index', 'create', 'store', 'edit', 'update'])->middleware('can:administer');
    Route::view('/logout/confirm', 'auth.logout-confirm')->name('logout.confirm');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::patch('/work-orders/bulk-progress', BulkProgressController::class)->middleware('throttle:20,1')->name('work-orders.bulk-progress');
    Route::get('/work-orders/bulk-progress/by-number', [BulkProgressController::class, 'create'])->name('work-orders.bulk-progress.numbers');
    Route::post('/work-orders/bulk-progress/by-number', [BulkProgressController::class, 'preview'])->middleware('throttle:20,1')->name('work-orders.bulk-progress.preview');
    Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::get('/indihome/work-orders', [IndihomeOrderController::class, 'index'])
        ->middleware('cache.headers:private;no_store')->name('indihome.orders.index');
    Route::post('/indihome/work-orders/sync', [IndihomeOrderController::class, 'sync'])
        ->middleware(['can:sync', 'throttle:4,1'])->name('indihome.orders.sync');
    Route::get('/indihome/work-orders/sync/{run}', [IndihomeOrderController::class, 'syncStatus'])
        ->middleware(['can:sync', 'throttle:30,1'])->whereNumber('run')->name('indihome.orders.sync-status');
    Route::get('/priority-orders', [PriorityOrderController::class, 'index'])->middleware('can:priority-orders')->name('priorities.index');
    Route::delete('/priority-orders/reset', [PriorityOrderController::class, 'reset'])->middleware(['can:priority-orders', 'throttle:30,1'])->name('priorities.reset');
    Route::get('/priority-orders/monitoring', [PriorityOrderController::class, 'monitoring'])->middleware('can:priority-orders')->name('priorities.monitoring');
    Route::patch('/priority-orders/monitoring/progress', BulkProgressController::class)->middleware(['can:priority-orders', 'throttle:20,1'])->name('priorities.monitoring.progress');
    Route::get('/priority-orders/monitoring/progress/by-number', [BulkProgressController::class, 'create'])->middleware('can:priority-orders')->name('priorities.monitoring.progress.numbers');
    Route::post('/priority-orders/monitoring/progress/by-number', [BulkProgressController::class, 'preview'])->middleware(['can:priority-orders', 'throttle:20,1'])->name('priorities.monitoring.progress.preview');
    Route::get('/priority-orders/bulk', [PriorityBulkController::class, 'create'])->middleware('can:priority-orders')->name('priorities.bulk.create');
    Route::post('/priority-orders/bulk/preview', [PriorityBulkController::class, 'preview'])->middleware(['can:priority-orders', 'throttle:30,1'])->name('priorities.bulk.preview');
    Route::post('/priority-orders/bulk', [PriorityBulkController::class, 'store'])->middleware(['can:priority-orders', 'throttle:30,1'])->name('priorities.bulk.store');
    Route::post('/work-orders/{workOrder}/priority', [PriorityOrderController::class, 'store'])->name('priorities.store');
    Route::delete('/work-orders/{workOrder}/priority', [PriorityOrderController::class, 'destroy'])->name('priorities.destroy');
    Route::get('/work-orders/{workOrder}/boq/upload', [BoqController::class, 'create'])->name('boqs.create');
    Route::post('/work-orders/{workOrder}/boq', [BoqController::class, 'store'])->middleware('throttle:6,1')->name('boqs.store');
    Route::get('/work-orders/{workOrder}/boq', [BoqController::class, 'show'])->name('boqs.show');
    Route::get('/work-orders/{workOrder}/boq/template', [BoqController::class, 'template'])->name('boqs.template');
    Route::get('/work-orders/{workOrder}/boq/download', [BoqController::class, 'download'])->name('boqs.download');
    Route::get('/work-orders/{workOrder}/kml', [WorkOrderKmlController::class, 'show'])->name('work-orders.kml.show');
    Route::post('/work-orders/{workOrder}/kml', [WorkOrderKmlController::class, 'store'])->middleware('throttle:6,1')->name('work-orders.kml.store');
    Route::get('/work-orders/{workOrder}/kml/data', [WorkOrderKmlController::class, 'data'])->name('work-orders.kml.data');
    Route::get('/work-orders/{workOrder}/kml/download', [WorkOrderKmlController::class, 'download'])->name('work-orders.kml.download');
    Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show'])->name('work-orders.show');
    Route::get('/work-orders/{workOrder}/actions/{mode}', [WorkOrderController::class, 'editAction'])->whereIn('mode', ['progress', 'issue', 'close'])->name('work-orders.action.edit');
    Route::patch('/work-orders/{workOrder}/actions/{mode}', [BranchProgressController::class, 'updateAction'])->whereIn('mode', ['progress', 'issue', 'close'])->name('work-orders.action.update');
    Route::patch('/work-orders/{workOrder}/devices', [WorkOrderDeviceController::class, 'update'])->name('work-orders.devices');
    Route::patch('/work-orders/{workOrder}/progress', [BranchProgressController::class, 'update'])->name('work-orders.progress');
    Route::post('/work-orders/{workOrder}/issues', [BranchProgressController::class, 'storeIssue'])->name('work-orders.issues');
    Route::patch('/issues/{issue}/resolve', [BranchProgressController::class, 'resolveIssue'])->name('issues.resolve');
    Route::get('/sync', [SyncController::class, 'index'])->name('sync.index');
    Route::get('/sync/history', [SyncController::class, 'history'])->name('sync.history');
    Route::post('/imports/excel', [WorkOrderImportController::class, 'upload'])->middleware('throttle:6,1')->name('imports.upload');
    Route::get('/imports/{syncJob}/mapping', [WorkOrderImportController::class, 'mapping'])->name('imports.mapping');
    Route::post('/imports/{syncJob}/preview', [WorkOrderImportController::class, 'preview'])->middleware('throttle:6,1')->name('imports.preview');
    Route::post('/sync/bima/preview', [SyncController::class, 'preview'])->middleware('throttle:6,1')->name('sync.preview');
    Route::get('/sync/jobs/{syncJob}', [SyncController::class, 'show'])->name('sync.show');
    Route::post('/sync/jobs/{syncJob}/commit', [SyncController::class, 'commit'])->name('sync.commit');
    Route::post('/sync/jobs/{syncJob}/retry', [SyncController::class, 'retry'])->middleware('throttle:6,1')->name('sync.retry');
    Route::get('/sync/jobs/{syncJob}/exceptions', [SyncController::class, 'errors'])->name('sync.errors');
    Route::get('/branch-mappings', [BranchMappingController::class, 'index'])->name('mappings.index');
    Route::post('/branches', [BranchMappingController::class, 'storeBranch'])->name('branches.store');
    Route::post('/branch-mappings', [BranchMappingController::class, 'store'])->name('mappings.store');
});
