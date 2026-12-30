<?php

use App\Modules\SalesLimit\Http\Controllers\Admin\LimitController;
use App\Modules\SalesLimit\Http\Controllers\Admin\OutsideSaleController;
use App\Modules\SalesLimit\Http\Controllers\Admin\SalesLimitController;
use Illuminate\Support\Facades\Route;

// The owner's alone: a new screen is closed to helpers until PanelAccess lists it.
Route::get('/limit-sprzedazy', SalesLimitController::class)->name('sales-limit.index');
Route::post('/limit-sprzedazy/sprzedaz', [OutsideSaleController::class, 'store'])->name('sales-limit.sales.store');
Route::put('/limit-sprzedazy/sprzedaz/{sale}', [OutsideSaleController::class, 'update'])->whereNumber('sale')->name('sales-limit.sales.update');
Route::delete('/limit-sprzedazy/sprzedaz/{sale}', [OutsideSaleController::class, 'destroy'])->whereNumber('sale')->name('sales-limit.sales.destroy');
Route::post('/limit-sprzedazy/limity', [LimitController::class, 'store'])->name('sales-limit.limits.store');
Route::put('/limit-sprzedazy/limity/{limit}', [LimitController::class, 'update'])->whereNumber('limit')->name('sales-limit.limits.update');
Route::delete('/limit-sprzedazy/limity/{limit}', [LimitController::class, 'destroy'])->whereNumber('limit')->name('sales-limit.limits.destroy');
