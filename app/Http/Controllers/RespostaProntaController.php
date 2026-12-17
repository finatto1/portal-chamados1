<?php

namespace App\Http\Controllers;

use App\Models\RespostaPronta;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Textos padrão que a TI insere na resposta ao servidor. */
class RespostaProntaController extends Controller
{
    /** Mesmos tipos de problema do chamado. */
    public const TIPOS = [
        'computador' => 'Computador',
        'impressora' => 'Impressora',
        'internet'   => 'Internet',
        'sistema'    => 'Sistema',
        'email'      => 'E-mail',
        'outros'     => 'Outros',
    ];

    public function index()
    {
        return view('respostas.index', [
            // Gerais primeiro, depois agrupadas por tipo de problema
            'respostas' => RespostaPronta::with('user')
                ->orderByRaw('tipo IS NOT NULL')
                ->orderBy('tipo')
                ->orderBy('titulo')
                ->get(),
            'tipos'     => self::TIPOS,
        ]);
    }

    public function create()
    {
        return view('respostas.form', [
            'resposta'   => new RespostaPronta(),
            'tipos'      => self::TIPOS,
            'variaveis'  => RespostaPronta::VARIAVEIS,
        ]);
    }

    public function store(Request $request)
    {
        RespostaPronta::create($this->validar($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('respostas.index')->with('sucesso', 'Resposta pronta cadastrada.');
    }

    public function edit(RespostaPronta $resposta)
    {
        return view('respostas.form', [
            'resposta'  => $resposta,
            'tipos'     => self::TIPOS,
            'variaveis' => RespostaPronta::VARIAVEIS,
        ]);
    }

    public function update(Request $request, RespostaPronta $resposta)
    {
        $resposta->update($this->validar($request));

        return redirect()->route('respostas.index')->with('sucesso', 'Resposta pronta atualizada.');
    }

    public function destroy(RespostaPronta $resposta)
    {
        $resposta->delete();

        return redirect()->route('respostas.index')->with('sucesso', "Resposta \"{$resposta->titulo}\" excluída.");
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'titulo' => 'required|string|max:100',
            'texto'  => 'required|string|min:10|max:1000',
            'tipo'   => ['nullable', Rule::in(array_keys(self::TIPOS))],
        ], [
            'required' => 'O campo :attribute é obrigatório.',
            'min'      => 'O campo :attribute deve ter no mínimo :min caracteres.',
            'max'      => 'O campo :attribute deve ter no máximo :max caracteres.',
            'in'       => 'Selecione uma opção válida em :attribute.',
        ], [
            'titulo' => 'título',
            'texto'  => 'texto',
            'tipo'   => 'tipo de problema',
        ]);
    }
}
