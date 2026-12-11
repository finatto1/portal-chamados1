<?php

use App\Http\Controllers\ChamadoController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Área pública (servidores)
Route::get('/', [ChamadoController::class, 'create'])->name('chamados.create');
Route::post('/chamados', [ChamadoController::class, 'store'])->name('chamados.store');
Route::get('/chamados/{protocolo}', [ChamadoController::class, 'show'])->name('chamados.show');
Route::get('/consultar', [ChamadoController::class, 'consultar'])->name('chamados.consultar');

// Área da TI (exige login)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('painel.index'))->name('dashboard');

    Route::get('/ti', [PainelController::class, 'index'])->name('painel.index');
    Route::patch('/ti/chamados/{chamado}/status', [PainelController::class, 'atualizarStatus'])->name('painel.status');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/ti/chamados/{chamado}', [PainelController::class, 'show'])->name('painel.show');
    Route::post('/ti/chamados/{chamado}/respostas', [PainelController::class, 'responder'])->name('painel.responder');
});

require __DIR__.'/auth.php';