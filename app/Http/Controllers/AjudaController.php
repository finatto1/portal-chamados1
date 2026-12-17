<?php

namespace App\Http\Controllers;

use App\Models\Artigo;
use Illuminate\Http\Request;

/** Base de conhecimento para consulta (servidor e TI). */
class AjudaController extends Controller
{
    public function index(Request $request)
    {
        $busca = trim((string) $request->query('busca'));
        $tipo = $request->query('tipo');
        $tipo = array_key_exists((string) $tipo, RespostaProntaController::TIPOS) ? $tipo : null;

        if ($busca !== '') {
            // Busca por relevância (título e palavras-chave pesam mais)
            $artigos = Artigo::buscar($busca, $tipo);
        } else {
            $artigos = Artigo::where('publicado', true)
                ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
                ->orderByDesc('visualizacoes')
                ->orderBy('titulo')
                ->get();
        }

        return view('ajuda.index', [
            'artigos' => $artigos,
            'busca'   => $busca,
            'tipo'    => $tipo,
            'tipos'   => RespostaProntaController::TIPOS,
        ]);
    }

    /** Sugestões enquanto o servidor descreve o problema no formulário de chamado (JSON). */
    public function sugestoes(Request $request)
    {
        $texto = mb_substr((string) $request->query('texto'), 0, 500);

        return response()->json(
            Artigo::buscar($texto, $request->query('tipo'), 3)->map(fn (Artigo $a) => [
                'titulo' => $a->titulo,
                'resumo' => $a->resumo(110),
                'url'    => route('ajuda.show', $a),
            ])
        );
    }

    public function show(Request $request, Artigo $artigo)
    {
        // Rascunho: só a TI vê
        abort_unless($artigo->publicado || $request->user()->perfil === 'ti', 404);

        // Conta uma visualização por sessão
        $vistos = $request->session()->get('artigos_vistos', []);
        if ($artigo->publicado && ! in_array($artigo->id, $vistos, true)) {
            $artigo->increment('visualizacoes');
            $request->session()->push('artigos_vistos', $artigo->id);
        }

        return view('ajuda.show', [
            'artigo'      => $artigo,
            'tipos'       => RespostaProntaController::TIPOS,
            'avaliado'    => $request->session()->get("artigos_avaliados.{$artigo->id}"),
            'relacionados' => Artigo::where('publicado', true)
                ->whereKeyNot($artigo->id)
                ->where('tipo', $artigo->tipo)
                ->orderByDesc('visualizacoes')
                ->limit(3)
                ->get(),
        ]);
    }

    /** "Isso resolveu seu problema?" — uma resposta por sessão. */
    public function avaliar(Request $request, Artigo $artigo)
    {
        abort_unless($artigo->publicado, 404);
        $request->validate(['util' => 'required|in:sim,nao']);

        if (! $request->session()->has("artigos_avaliados.{$artigo->id}")) {
            $artigo->increment($request->input('util') === 'sim' ? 'util_sim' : 'util_nao');
            $request->session()->put("artigos_avaliados.{$artigo->id}", $request->input('util'));
        }

        return redirect()->route('ajuda.show', $artigo);
    }
}
