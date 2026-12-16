<?php

namespace App\Http\Controllers;

use App\Models\Chamado;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PainelController extends Controller
{
    private const STATUS = [
        'aberto'         => 'Aberto',
        'em_atendimento' => 'Em atendimento',
        'resolvido'      => 'Resolvido',
    ];

    private function tecnicos()
    {
        return User::where('perfil', 'ti')->orderBy('name')->get(['id', 'name']);
    }

    public function index(Request $request)
    {
        $query = Chamado::with('tecnico');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('responsavel')) {
            $responsavel = $request->responsavel;

            if ($responsavel === 'meus') {
                $query->where('tecnico_id', $request->user()->id);
            } elseif ($responsavel === 'sem') {
                $query->whereNull('tecnico_id');
            } elseif (ctype_digit($responsavel)) {
                $query->where('tecnico_id', (int) $responsavel);
            }
        }

        if ($request->filled('busca')) {
            $busca = $request->busca;

            $query->where(function ($q) use ($busca) {
                $q->where('protocolo', 'like', "%{$busca}%")
                  ->orWhere('nome', 'like', "%{$busca}%")
                  ->orWhere('setor', 'like', "%{$busca}%");
            });
        }

        // Período de abertura (de / até), no formato do <input type="date">
        foreach (['de' => '>=', 'ate' => '<='] as $campo => $operador) {
            $data = $request->query($campo);

            if (is_string($data)
                && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $p)
                && checkdate((int) $p[2], (int) $p[3], (int) $p[1])) {
                $query->whereDate('created_at', $operador, $data);
            }
        }

        // Padrão: mais recentes primeiro
        match ($request->query('ordem')) {
            'antigos'    => $query->oldest()->orderBy('id'),
            'prioridade' => $query
                ->orderByRaw("status = 'resolvido'")
                ->orderByRaw("FIELD(urgencia, 'alta', 'media', 'baixa')")
                ->latest(),
            default      => $query->latest()->orderByDesc('id'),
        };

        $chamados = $query->get();

        $contagem = Chamado::selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('painel.index', [
            'chamados'      => $chamados,
            'tecnicos'      => $this->tecnicos(),
            'total'         => $contagem->sum(),
            'abertos'       => $contagem['aberto'] ?? 0,
            'emAtendimento' => $contagem['em_atendimento'] ?? 0,
            'resolvidos'    => $contagem['resolvido'] ?? 0,
        ]);
    }

    public function show(Chamado $chamado)
    {
        $chamado->load('historicos.user', 'tecnico');

        return view('painel.show', [
            'chamado'  => $chamado,
            'tecnicos' => $this->tecnicos(),
        ]);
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

    public function atribuir(Request $request, Chamado $chamado)
    {
        $dados = $request->validate([
            'tecnico_id' => ['nullable', Rule::exists('users', 'id')->where('perfil', 'ti')],
        ], [
            'exists' => 'Selecione um técnico válido.',
        ]);

        $tecnicoId = isset($dados['tecnico_id']) ? (int) $dados['tecnico_id'] : null;

        $this->registrarAtribuicao($chamado, $tecnicoId, $request->user()->id);

        return back()->with('sucesso', "Responsável do chamado {$chamado->protocolo} atualizado.");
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

        // Quem coloca o chamado em atendimento assume, se ninguém estiver responsável
        if ($novoStatus === 'em_atendimento' && ! $chamado->tecnico_id) {
            $this->registrarAtribuicao($chamado, $userId, $userId);
        }
    }

    private function registrarAtribuicao(Chamado $chamado, ?int $tecnicoId, int $autorId): void
    {
        if ((int) $chamado->tecnico_id === (int) $tecnicoId) {
            return;
        }

        $chamado->update(['tecnico_id' => $tecnicoId]);

        $mensagem = $tecnicoId
            ? 'Chamado atribuído ao técnico ' . User::find($tecnicoId)->name . '.'
            : 'Responsável removido do chamado.';

        $chamado->historicos()->create([
            'user_id'  => $autorId,
            'tipo'     => 'atribuicao',
            'mensagem' => $mensagem,
        ]);
    }
}