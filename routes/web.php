<?php

use App\Http\Controllers\ColaboradorController;
use App\Http\Controllers\GerenteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesempenhoController;
use App\Http\Controllers\InjetoraController;
use App\Http\Controllers\PainelPerdasController;
use App\Http\Controllers\PerdaController;
use App\Http\Controllers\PremiacaoController;
use App\Http\Controllers\ProducaoController;
use App\Http\Controllers\ProdutoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RelatorioController;
use App\Http\Controllers\ResumoPremiacaoController;
use App\Http\Controllers\SetorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth'])->group(function () {

    Route::get('relatorios', RelatorioController::class)->middleware('can:consultar-relatorios')->name('relatorios.index');
    Route::resource('gerentes', GerenteController::class)->only(['index', 'create', 'store'])->middleware('can:gerenciar-gerentes');

    Route::resource('producoes', ProducaoController::class)
        ->parameters(['producoes' => 'producao'])
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    Route::get('perdas/painel', PainelPerdasController::class)->name('perdas.painel');
    Route::get('perdas/{perda}/foto', [PerdaController::class, 'foto'])->name('perdas.foto');
    Route::resource('perdas', PerdaController::class)->except(['destroy']);

    Route::middleware('can:gerenciar-desempenho')->group(function () {
        Route::get('metas', [DesempenhoController::class, 'metas'])->name('metas.index');
        Route::post('metas/setor', [\App\Http\Controllers\MetaSetorController::class, 'store'])->name('metas.setor.store');
        Route::get('avaliacoes', [DesempenhoController::class, 'avaliacoes'])->name('avaliacoes.index');
        Route::get('avaliacoes/{avaliacao}', [DesempenhoController::class, 'avaliacaoShow'])->name('avaliacoes.show');
        Route::get('ranking', [DesempenhoController::class, 'ranking'])->name('ranking.index');

        Route::get('premiacao', [PremiacaoController::class, 'index'])->name('premiacao.index');
        Route::get('premiacao/resumo', [ResumoPremiacaoController::class, 'index'])->name('premiacao.resumo');
        Route::post('premiacao/fechar', [ResumoPremiacaoController::class, 'fechar'])->name('premiacao.fechar');
        Route::get('premiacao/ficha/{avaliacao}', [ResumoPremiacaoController::class, 'ficha'])->name('premiacao.ficha');
        Route::post('premiacao', [PremiacaoController::class, 'salvar'])->name('premiacao.store');
    });

    Route::get('injetora', [InjetoraController::class, 'index'])->name('injetora.index');
    Route::get('injetora/create', [InjetoraController::class, 'form'])->name('injetora.create');
    Route::post('injetora', [InjetoraController::class, 'salvar'])->name('injetora.store');
    Route::post('injetora/autorizacoes', [InjetoraController::class, 'autorizar'])->name('injetora.autorizacoes');
    Route::get('injetora/{registro}', [InjetoraController::class, 'show'])->name('injetora.show');
    Route::get('injetora/{registro}/edit', [InjetoraController::class, 'form'])->name('injetora.edit');
    Route::put('injetora/{registro}', [InjetoraController::class, 'salvar'])->name('injetora.update');
    Route::delete('injetora/{registro}', [InjetoraController::class, 'destroy'])->name('injetora.destroy');


    Route::resource('setores', SetorController::class)
        ->parameters(['setores' => 'setor']);


    Route::post('colaboradores/{id}/restaurar', [ColaboradorController::class, 'restaurar'])->whereNumber('id')->name('colaboradores.restaurar');
    Route::post('produtos/{id}/restaurar', [ProdutoController::class, 'restaurar'])->whereNumber('id')->name('produtos.restaurar');
    Route::delete('produtos/{produto}/excluir', [ProdutoController::class, 'excluir'])->name('produtos.excluir');
    Route::delete('colaboradores/{colaborador}/excluir', [ColaboradorController::class, 'excluir'])->name('colaboradores.excluir');
    Route::resource('colaboradores', ColaboradorController::class)
        ->parameters(['colaboradores' => 'colaborador']);


    Route::resource('produtos', ProdutoController::class)
        ->parameters(['produtos' => 'produto']);

});

require __DIR__.'/auth.php';
