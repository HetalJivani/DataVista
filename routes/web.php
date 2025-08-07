<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductionRecordController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ProductionPlanningController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Dashboard Routes
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
Route::get('/dashboard/production-chart', [DashboardController::class, 'getProductionChart'])->name('dashboard.production-chart');
Route::get('/dashboard/shift-comparison', [DashboardController::class, 'getShiftComparison'])->name('dashboard.shift-comparison');

// Order Management Routes
Route::resource('orders', OrderController::class);

// Production Records Routes
Route::resource('production-records', ProductionRecordController::class);

// Raw Materials Routes  
Route::resource('raw-materials', RawMaterialController::class);

// Production Planning Routes
Route::get('/production-planning', [ProductionPlanningController::class, 'index'])->name('production-planning.index');
Route::post('/production-planning/schedule', [ProductionPlanningController::class, 'schedule'])->name('production-planning.schedule');
Route::get('/production-planning/capacity', [ProductionPlanningController::class, 'getCapacity'])->name('production-planning.capacity');

// API Routes for AJAX calls
Route::prefix('api')->group(function () {
    Route::get('/production-lines', function() {
        return response()->json(\App\Models\ProductionLine::all());
    });
    Route::get('/shifts', function() {
        return response()->json(\App\Models\Shift::all());
    });
    Route::get('/orders/pending', function() {
        return response()->json(\App\Models\Order::where('status', 'pending')->get());
    });
});
