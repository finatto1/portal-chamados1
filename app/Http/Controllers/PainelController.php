<?php

namespace App\Http\Controllers;

use App\Models\Chamado;
use Illuminate\Http\Request;

class PainelController extends Controller
{
    private const STATUS = [
        'aberto'         => 'Aberto',
        'em_atendimento' => 'Em atendimento',
        'resolvido'      => 'Resolvido',
    ];

    public function index(Request $request)
    {
        $query = Chamado::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('busca')) {
            $busca = $request->busca;

            $query->where(function ($q) use ($busca) {
                $q->where('protocolo', 'like', "%{$busca}%")
                  ->orWhere('nome', 'like', "%{$busca}%")
                  ->orWhere('setor', 'like', "%{$busca}%");
            });
        }

        $chamados = $query
            ->orderByRaw("status = 'resolvido'")
            ->orderByRaw("FIELD(urgencia, 'alta', 'media', 'baixa')")
            ->latest()
            ->get();

        $contagem = Chamado::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('painel.index', [
            'chamados'      => $chamados,
            'total'         => $contagem->sum(),
            'abertos'       => $contagem['aberto'] ?? 0,
            'emAtendimento' => $contagem['em_atendimento'] ?? 0,
            'resolvidos'    => $contagem['resolvido'] ?? 0,
        ]);
    }

    public function show(Chamado $chamado)
    {
        $chamado->load('historicos.user');

        return view('painel.show', compact('chamado'));
    }

    public function responder(Request $request, Chamado $chamado)
    {
        $dados = $request->validate([
            'mensagem' => 'required|string|min:3|max:1000',
            'status'   => 'required|in:aberto,em_atendimento,resolvido',
        ], [
            'required' => 'O campo :attribute é obrigatório.',
            'min'      => 'O campo :attribute deve ter no mínimo :min caracteres.',
            'max'      => 'O campo :attribute deve ter no máximo :max caracteres.',
            'in'       => 'Selecione uma opção válida em :attribute.',
        ], [
            'mensagem' => 'resposta',
            'status'   => 'status',
        ]);

        $chamado->historicos()->create([
            'user_id'  => $request->user()->id,
            'tipo'     => 'resposta',
            'mensagem' => $dados['mensagem'],
        ]);

        $this->registrarStatus($chamado, $dados['status'], $request->user()->id);

        $chamado->touch();

        return redirect()->route('painel.show', $chamado)->with('sucesso', 'Resposta registrada.');
    }

    public function atualizarStatus(Request $request, Chamado $chamado)
    {
        $dados = $request->validate([
            'status' => 'required|in:aberto,em_atendimento,resolvido',
        ]);

        $this->registrarStatus($chamado, $dados['status'], $request->user()->id);

        return back()->with('sucesso', "Chamado {$chamado->protocolo} atualizado.");
    }

    private function registrarStatus(Chamado $chamado, string $novoStatus, int $userId): void
    {
        if ($chamado->status === $novoStatus) {
            return;
        }

        $chamado->update(['status' => $novoStatus]);

        $chamado->historicos()->create([
            'user_id'  => $userId,
            'tipo'     => 'status',
            'mensagem' => 'Status alterado para ' . self::STATUS[$novoStatus] . '.',
        ]);
    }
}