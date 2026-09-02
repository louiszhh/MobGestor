<?php

use App\Http\Controllers\MaterialController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    // Materiais (RF01 a RF10) - tabela unica, filtrada por categoria.
    Route::resource('materiais', MaterialController::class)
        ->parameters(['materiais' => 'material'])
        ->except('show');
});
