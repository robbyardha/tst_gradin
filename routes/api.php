<?php

use App\Http\Controllers\CourierController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('couriers', CourierController::class);
});
