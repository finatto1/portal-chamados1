<?php

namespace App\Http\Controllers;

use App\Models\Chamado;
use Illuminate\Http\Request;

class PainelController extends Controller
{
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
            'chamados'       => $chamados,
            'total'          => $contagem->sum(),
            'abertos'        => $contagem['aberto'] ?? 0,
            'emAtendimento'  => $contagem['em_atendimento'] ?? 0,
            'resolvidos'     => $contagem['resolvido'] ?? 0,
        ]);
    }

    public function atualizarStatus(Request $request, Chamado $chamado)
    {
        $dados = $request->validate([
            'status' => 'required|in:aberto,em_atendimento,resolvido',
        ]);

        $chamado->update($dados);

        return back()->with('sucesso', "Chamado {$chamado->protocolo} atualizado.");
    }
}