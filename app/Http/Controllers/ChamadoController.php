<?php

namespace App\Http\Controllers;

use App\Models\Chamado;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChamadoController extends Controller
{
    public function create()
    {
        return view('chamados.create');
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome'      => 'required|string|max:100',
            'setor'     => 'required|string|max:100',
            'telefone'  => 'required|string|max:20',
            'local'     => 'required|string|max:100',
            'tipo'      => 'required|in:computador,impressora,internet,sistema,email,outros',
            'descricao' => 'required|string|min:10|max:2000',
            'urgencia'  => 'required|in:baixa,media,alta',
        ], [
            'required' => 'O campo :attribute é obrigatório.',
            'max'      => 'O campo :attribute deve ter no máximo :max caracteres.',
            'min'      => 'O campo :attribute deve ter no mínimo :min caracteres.',
            'in'       => 'Selecione uma opção válida em :attribute.',
        ], [
            'nome'      => 'nome',
            'setor'     => 'secretaria/setor',
            'telefone'  => 'telefone/ramal',
            'local'     => 'local/sala',
            'tipo'      => 'tipo do problema',
            'descricao' => 'descrição',
            'urgencia'  => 'urgência',
        ]);

        $dados['protocolo'] = 'CH-' . now()->format('Y') . '-' . strtoupper(Str::random(6));

        $chamado = Chamado::create($dados);

        return redirect()->route('chamados.show', $chamado->protocolo);
    }

    public function show(string $protocolo)
    {
        $chamado = Chamado::where('protocolo', $protocolo)->firstOrFail();

        return view('chamados.show', compact('chamado'));
    }

    public function consultar(Request $request)
    {   
        $protocolo = strtoupper(trim($request->query('protocolo', '')));
        $chamado = Chamado::with('historicos')->where('protocolo', $protocolo)->first();
        $chamado = null;
        $naoEncontrado = false;

        if ($protocolo !== '') {
            $chamado = Chamado::where('protocolo', $protocolo)->first();
            $naoEncontrado = $chamado === null;
        }

        return view('chamados.consultar', compact('chamado', 'protocolo', 'naoEncontrado'));
    }
}

