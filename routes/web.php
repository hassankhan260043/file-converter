<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileConverterController;

// 🏠 Default route → directly open converter page
Route::get('/', [FileConverterController::class, 'index'])->name('home');

Route::get('/converter', [FileConverterController::class, 'index'])->name('converter.index');
Route::post('/converter/convert', [FileConverterController::class, 'convert'])->name('converter.convert');
