<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CuacaController;

Route::get('/', [CuacaController::class, 'index']);
Route::post('/cek-cuaca', [CuacaController::class, 'cek']);
