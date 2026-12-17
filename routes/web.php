<?php

use App\Http\Controllers\AjudaController;
use App\Http\Controllers\ArtigoController;
use App\Http\Controllers\ChamadoController;
use App\Http\Controllers\EquipamentoController;
use App\Http\Controllers\RespostaProntaController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\PerfilMiddleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

Route::get('/', fn () => Auth::check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('auth')->group(function () {

    // Depois do login, cada perfil vai para a sua área
    Route::get('/dashboard', fn () => Auth::user()->perfil === 'ti'
    ? redirect()->route('painel.index')
    : redirect()->route('chamados.meus'))->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Base de conhecimento (consulta): servidor e TI
    Route::get('/ajuda', [AjudaController::class, 'index'])->name('ajuda.index');
    Route::get('/ajuda/sugestoes', [AjudaController::class, 'sugestoes'])->name('ajuda.sugestoes');
    Route::get('/ajuda/{artigo}', [AjudaController::class, 'show'])->whereNumber('artigo')->name('ajuda.show');
    Route::post('/ajuda/{artigo}/avaliar', [AjudaController::class, 'avaliar'])->whereNumber('artigo')->name('ajuda.avaliar');

    // Fotos anexadas (o controller confere se é o dono do chamado ou a TI)
    Route::get('/anexos/{anexo}', [ChamadoController::class, 'anexo'])->name('anexos.show');

    // Área do servidor
    Route::middleware(PerfilMiddleware::class . ':servidor')->group(function () {
        Route::get('/meus-chamados', [ChamadoController::class, 'meus'])->name('chamados.meus');
        Route::get('/chamados/novo', [ChamadoController::class, 'create'])->name('chamados.create');
        Route::post('/chamados', [ChamadoController::class, 'store'])->name('chamados.store');
        Route::get('/chamados/{protocolo}', [ChamadoController::class, 'show'])->name('chamados.show');
        Route::get('/consultar', [ChamadoController::class, 'consultar'])->name('chamados.consultar');
    });

    // Área da TI
    Route::middleware(PerfilMiddleware::class . ':ti')->group(function () {
        Route::get('/ti', [PainelController::class, 'index'])->name('painel.index');
        Route::get('/ti/relatorio', [PainelController::class, 'relatorio'])->name('painel.relatorio');
        Route::get('/ti/relatorio.csv', [PainelController::class, 'exportarCsv'])->name('painel.csv');
        // Antes de /ti/chamados/{chamado}, para "novo" não ser lido como id
        Route::get('/ti/chamados/novo', [ChamadoController::class, 'createTi'])->name('painel.create');
        Route::post('/ti/chamados', [ChamadoController::class, 'storeTi'])->name('painel.store');
        Route::get('/ti/chamados/{chamado}', [PainelController::class, 'show'])->name('painel.show');
        Route::post('/ti/chamados/{chamado}/respostas', [PainelController::class, 'responder'])->name('painel.responder');
        Route::patch('/ti/chamados/{chamado}/status', [PainelController::class, 'atualizarStatus'])->name('painel.status');
        Route::patch('/ti/chamados/{chamado}/responsavel', [PainelController::class, 'atribuir'])->name('painel.responsavel');
        Route::patch('/ti/chamados/{chamado}/equipamento', [PainelController::class, 'vincularEquipamento'])->name('painel.equipamento');

        // Inventário (sem excluir: equipamento fora de uso é desativado, para manter o histórico)
        Route::resource('ti/equipamentos', EquipamentoController::class)
            ->except('destroy')
            ->names('equipamentos')
            ->parameters(['equipamentos' => 'equipamento']);

        Route::resource('ti/artigos', ArtigoController::class)
            ->except('show')
            ->names('artigos');

        Route::resource('ti/respostas-prontas', RespostaProntaController::class)
            ->except('show')
            ->names('respostas')
            ->parameters(['respostas-prontas' => 'resposta']);
    });
});

require __DIR__ . '/auth.php';