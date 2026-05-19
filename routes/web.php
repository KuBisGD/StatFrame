<?php

use App\Http\Controllers\DropApi;
use App\Http\Controllers\DropApiController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::redirect('/', '/api');

// Route::get('/drops', [DropApi::class, 'index']);
// Route::get('/', [DropApiController::class, 'temp']);
