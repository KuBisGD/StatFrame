<?php

use App\Http\Controllers\DropApi;
use App\Http\Controllers\DropApiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Route::get('/drops', [DropApi::class, 'index']);
// Route::get('/drops/{name}', [DropApiController::class, 'getData']);
