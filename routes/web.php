<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ChooseCompanyController;
use App\Http\Controllers\Web\Companies\v1\ReportController;
use App\Http\Controllers\Web\StartupController;
use App\Http\Controllers\Web\SubscriptionController;
use App\Http\Controllers\Web\TransactionController;
use App\Http\Controllers\Web\ConfigController;
use App\Http\Controllers\Web\Companies\v1\PointOfSalesController;
use Illuminate\Support\Facades\Route;

Route::prefix('config')->group(function () {
    Route::get('/', [ConfigController::class, 'index']);
    Route::get('/database', [ConfigController::class, 'database']);
    Route::get('/activity-log', [ConfigController::class, 'activityLog']);
});

Route::group(['middleware' => ['auth.guest']], function () {
    Route::get('/login', [AuthController::class, 'login'])->name('web.login');
    Route::get('/startup', [StartupController::class, 'index'])->name('startup');
});

Route::get('/logout', [AuthController::class, 'logout']);
Route::get('/delete-request', [AuthController::class, 'deleteRequest']);
Route::post('/sessions', [AuthController::class, 'session']);

Route::group(['middleware' => ['auth.primary']], function () {
    Route::get('/', [ChooseCompanyController::class, 'index']);
    Route::get('/choose-company', [ChooseCompanyController::class, 'index'])->name('web.choose_company');
    Route::get('/transaction/{id}', [TransactionController::class, 'detail']);
    Route::get('/subscription/{company_id}/edition', [SubscriptionController::class, 'edition']);
    Route::get('/subscription/{company_id}/edition/{edition_id}/period', [SubscriptionController::class, 'period']);
    Route::get('/subscription/{company_id}/edition/{edition_id}/period/{period_id}/payment', [SubscriptionController::class, 'paymentMethod']);
    Route::middleware(['setup.config'])->group(function () {
        Route::post('/open-database', [ChooseCompanyController::class, 'openDatabase']);
    });
    
    Route::group([
        'middleware' => ['companies']
        ], function () {
        Route::get('/choose-branch', [ChooseCompanyController::class, 'chooseBranch'])->name('web.choose_branch');
        Route::group([
            'middleware' => ['companies.selected_branch']
        ], function () {
            Route::post('/database_export', [PointOfSalesController::class, 'exportDatabase'])->name('database.export');
            Route::prefix('admin')->group(function () {
                Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
                Route::get('/database', [AdminController::class, 'database'])->name('admin.database');
                Route::get('/products', [AdminController::class, 'product'])->name('admin.product');
                Route::get('/transactions', [AdminController::class, 'transaction'])->name('admin.transaction');
                Route::get('/settings/{slug}', [AdminController::class, 'settings'])->name('admin.settings');
                Route::prefix('reports')->group(function () {
                    Route::get('/', [ReportController::class, 'index'])->name('admin.reports');
                    Route::get('/product-sales', [ReportController::class, 'productSales'])->name('admin.reports.product-sales');
                });
            });
    
            Route::prefix('pos')->group(function () {
                Route::get('/cashier', [PointOfSalesController::class, 'cashier'])->name('pos');
                Route::get('/print-receipts/{number}', [PointOfSalesController::class, 'printReceipt'])->name('pos.print-receipts');
                Route::get('/settings', [PointOfSalesController::class, 'settings'])->name('pos.settings');
    
                Route::post('/authorize', [PointOfSalesController::class, 'authorize'])->name('pos.authorize');
                Route::post('/logout', [PointOfSalesController::class, 'logout'])->name('pos.logout');
            });
        });
    });
});
