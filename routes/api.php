<?php

use App\Http\Controllers\DefaultApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DropApiController;
use App\Http\Middleware\NormalizeRequest;
use App\Http\Middleware\ValidateBody;
use App\Http\Middleware\ValidateRouteString;

Route::redirect('/', '/api/docs');

Route::get('/docs', [DefaultApiController::class, 'apiDocumentation']);

Route::prefix('v1')->group(function () {
    Route::get('/warframe/drops', [DropApiController::class, 'serveData'])
        ->middleware([ValidateBody::class, NormalizeRequest::class]);

    Route::get('/warframe/drops/{itemName}', [DropApiController::class, 'serveData'])
        ->middleware([ValidateRouteString::class, NormalizeRequest::class]);

    Route::get('/warframe/temp', [DropApiController::class, 'temp']);
});

Route::fallback(fn () => response()->json([
    'message' => 'Route not found, valid endpoints can be found under /api/docs'
], status: 404));
