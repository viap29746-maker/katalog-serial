<?php

use App\Http\Controllers\SerialController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SerialController::class, 'index'])->name('serial.index');

Route::get('/serial/{id}', [SerialController::class, 'show'])
    ->whereNumber('id')
    ->name('serial.show');
