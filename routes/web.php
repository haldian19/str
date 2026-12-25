<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BootstrapController;
use App\Http\Controllers\CashEntryController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/visitor', [PageController::class, 'visitor'])->name('visitor');
Route::get('/login', [PageController::class, 'login'])->middleware('guest')->name('login');

/*
|--------------------------------------------------------------------------
| Autentikasi (AJAX)
|--------------------------------------------------------------------------
*/
Route::post('/ajax/login', [AuthController::class, 'login'])
    ->middleware(['guest', 'throttle:20,1'])
    ->name('login.attempt');

/*
|--------------------------------------------------------------------------
| Pengunjung (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/ajax/visitor/bootstrap', [BootstrapController::class, 'visitor'])->name('visitor.bootstrap');
Route::post('/ajax/visitor/orders', [OrderController::class, 'visitorStore'])
    ->middleware('throttle:20,1')
    ->name('visitor.orders');
Route::get('/ajax/visitor/orders/status', [OrderController::class, 'visitorStatus'])
    ->middleware('throttle:30,1')
    ->name('visitor.orders.status');

/*
|--------------------------------------------------------------------------
| Staf (Owner & Kasir)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'throttle:120,1'])->group(function () {
    Route::get('/app', [PageController::class, 'staff'])->name('staff');
    Route::post('/ajax/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/ajax/bootstrap', [BootstrapController::class, 'staff'])->name('bootstrap');

    // Pesanan operasional
    Route::get('/ajax/orders', [OrderController::class, 'incoming'])->name('orders.incoming');
    Route::post('/ajax/orders', [OrderController::class, 'staffStore'])->name('orders.store');
    Route::get('/ajax/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/ajax/orders/{order}/verify', [OrderController::class, 'verify'])->name('orders.verify');
    Route::post('/ajax/orders/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
    Route::post('/ajax/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/orders/{order}/proof', [OrderController::class, 'proof'])->name('orders.proof');

    // Shift karyawan
    Route::get('/ajax/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/ajax/shifts/clock-in', [ShiftController::class, 'clockIn'])->name('shifts.clock-in');
    Route::post('/ajax/shifts/clock-out', [ShiftController::class, 'clockOut'])->name('shifts.clock-out');

    /*
    |----------------------------------------------------------------------
    | Khusus Owner (laporan, stok, resep, menu, keuangan, pengaturan)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:owner')->group(function () {
        Route::get('/ajax/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('/ajax/ingredients', [InventoryController::class, 'storeIngredient'])->name('ingredients.store');
        Route::put('/ajax/ingredients/{ingredient}', [InventoryController::class, 'updateIngredient'])->name('ingredients.update');
        Route::post('/ajax/ingredients/{ingredient}/adjust', [InventoryController::class, 'adjustStock'])->name('ingredients.adjust');
        Route::post('/ajax/recipes', [InventoryController::class, 'storeRecipe'])->name('recipes.store');
        Route::delete('/ajax/recipes/{recipe}', [InventoryController::class, 'destroyRecipe'])->name('recipes.destroy');

        Route::post('/ajax/menus', [MenuController::class, 'store'])->name('menus.store');
        Route::put('/ajax/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('/ajax/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
        Route::put('/ajax/menus-stock', [MenuController::class, 'updateStocks'])->name('menus.stock');

        Route::get('/ajax/reports/summary', [ReportController::class, 'summary'])->name('reports.summary');
        Route::get('/ajax/reports/finance', [ReportController::class, 'finance'])->name('reports.finance');
        Route::get('/ajax/reports/lookup', [ReportController::class, 'lookup'])->name('reports.lookup');
        Route::get('/ajax/reports/history', [ReportController::class, 'history'])->name('reports.history');

        Route::get('/ajax/cash-entries', [CashEntryController::class, 'index'])->name('cash.index');
        Route::post('/ajax/cash-entries', [CashEntryController::class, 'store'])->name('cash.store');

        Route::get('/ajax/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/ajax/settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('/ajax/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('throttle:30,1')
            ->name('audit.index');
        Route::post('/ajax/privacy/purge', [AuditLogController::class, 'purge'])
            ->middleware('throttle:5,1')
            ->name('privacy.purge');
    });
});
