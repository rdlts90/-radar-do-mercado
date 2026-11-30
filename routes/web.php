<?php

use App\Http\Controllers\PainelController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PainelController::class, 'resumo'])->name('resumo');
Route::get('/alertas/{tipo}', [PainelController::class, 'alertas'])->name('alertas');
Route::get('/resultados', [PainelController::class, 'resultados'])->name('resultados');
