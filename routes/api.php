<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DropApiController;

Route::prefix('v1')->group(function () {
    Route::get('/warframe/drops', [DropApiController::class, 'getDataWithBody']);
    Route::get('/warframe/drops/{itemName}', [DropApiController::class, 'getDataUrl']);
});

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');