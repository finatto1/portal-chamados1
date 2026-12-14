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

    public function meus(Request $request)
    {
        $chamados = Chamado::where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('chamados.meus', compact('chamados'));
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
        $dados['user_id'] = $request->user()->id;

        $chamado = Chamado::create($dados);

        return redirect()->route('chamados.show', $chamado->protocolo);
    }

    public function show(Request $request, string $protocolo)
    {
        $chamado = Chamado::where('protocolo', $protocolo)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return view('chamados.show', compact('chamado'));
    }

    public function consultar(Request $request)
    {
        $protocolo = strtoupper(trim($request->query('protocolo', '')));
        $chamado = null;
        $naoEncontrado = false;

        if ($protocolo !== '') {
            $chamado = Chamado::with(['historicos', 'tecnico'])
                ->where('protocolo', $protocolo)
                ->where('user_id', $request->user()->id)
                ->first();

            $naoEncontrado = $chamado === null;
        }

        return view('chamados.consultar', compact('chamado', 'protocolo', 'naoEncontrado'));
    }
}