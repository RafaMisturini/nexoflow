<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return redirect()->route('setores.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('setores', \App\Http\Controllers\SetorController::class)
        ->parameters(['setores' => 'setor']);

    Route::resource('colaboradores', \App\Http\Controllers\ColaboradorController::class)
        ->parameters(['colaboradores' => 'colaborador']);

    Route::resource('produtos', \App\Http\Controllers\ProdutoController::class)
        ->parameters(['produtos' => 'produto']);
});

require __DIR__.'/auth.php';
