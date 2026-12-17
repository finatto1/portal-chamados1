<?php

namespace App\Http\Controllers;

use App\Models\Artigo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Cadastro da base de conhecimento (área da TI). */
class ArtigoController extends Controller
{
    public function index(Request $request)
    {
        $consulta = Artigo::query();

        if ($busca = trim((string) $request->query('busca'))) {
            $consulta->where(fn ($q) => $q
                ->where('titulo', 'like', "%{$busca}%")
                ->orWhere('palavras_chave', 'like', "%{$busca}%")
                ->orWhere('conteudo', 'like', "%{$busca}%"));
        }

        $tipo = $request->query('tipo');
        if ($tipo === 'geral') {
            $consulta->whereNull('tipo');
        } elseif (array_key_exists((string) $tipo, RespostaProntaController::TIPOS)) {
            $consulta->where('tipo', $tipo);
        }

        // Padrão: os mais acessados primeiro
        match ($request->query('ordem')) {
            'titulo'      => $consulta->orderBy('titulo'),
            'recentes'    => $consulta->latest('updated_at'),
            'nao_ajudou'  => $consulta->orderByDesc('util_nao')->orderBy('titulo'),
            default       => $consulta->orderByDesc('visualizacoes')->orderBy('titulo'),
        };

        return view('artigos.index', [
            'artigos' => $consulta->paginate(20)->withQueryString(),
            'tipos'   => RespostaProntaController::TIPOS,
        ]);
    }

    public function create()
    {
        return view('artigos.form', ['artigo' => new Artigo(['publicado' => true]), 'tipos' => RespostaProntaController::TIPOS]);
    }

    public function store(Request $request)
    {
        $artigo = Artigo::create($this->validar($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('ajuda.show', $artigo)->with('sucesso', 'Artigo cadastrado.');
    }

    public function edit(Artigo $artigo)
    {
        return view('artigos.form', ['artigo' => $artigo, 'tipos' => RespostaProntaController::TIPOS]);
    }

    public function update(Request $request, Artigo $artigo)
    {
        $artigo->update($this->validar($request));

        return redirect()->route('ajuda.show', $artigo)->with('sucesso', 'Artigo atualizado.');
    }

    public function destroy(Artigo $artigo)
    {
        $artigo->delete();

        return redirect()->route('artigos.index')->with('sucesso', "Artigo \"{$artigo->titulo}\" excluído.");
    }

    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'titulo'         => 'required|string|max:150',
            'tipo'           => ['nullable', Rule::in(array_keys(RespostaProntaController::TIPOS))],
            'palavras_chave' => 'nullable|string|max:255',
            'conteudo'       => 'required|string|min:20|max:10000',
        ], [
            'required' => 'O campo :attribute é obrigatório.',
            'max'      => 'O campo :attribute deve ter no máximo :max caracteres.',
            'min'      => 'O campo :attribute deve ter no mínimo :min caracteres.',
            'in'       => 'Selecione uma opção válida em :attribute.',
        ], [
            'titulo'         => 'título',
            'tipo'           => 'tipo de problema',
            'palavras_chave' => 'palavras-chave',
            'conteudo'       => 'texto do artigo',
        ]);

        // Campos opcionais em branco: tipo vira "Geral" e palavras-chave somem
        $dados['tipo'] = $dados['tipo'] ?? null;
        $dados['palavras_chave'] = $dados['palavras_chave'] ?? null;
        $dados['publicado'] = $request->boolean('publicado');

        return $dados;
    }
}
