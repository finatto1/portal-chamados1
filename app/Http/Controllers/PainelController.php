<?php

namespace App\Http\Controllers;

use App\Models\Chamado;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class PainelController extends Controller
{
    private const STATUS = [
        'aberto'         => 'Aberto',
        'em_atendimento' => 'Em atendimento',
        'resolvido'      => 'Resolvido',
    ];

    private const TIPOS = [
        'computador' => 'Computador',
        'impressora' => 'Impressora',
        'internet'   => 'Internet',
        'sistema'    => 'Sistema',
        'email'      => 'E-mail',
        'outros'     => 'Outros',
    ];

    private const URGENCIAS = [
        'alta'  => 'Alta',
        'media' => 'Média',
        'baixa' => 'Baixa',
    ];

    private function tecnicos()
    {
        return User::where('perfil', 'ti')->orderBy('name')->get(['id', 'name']);
    }

    public function index(Request $request)
    {
        $chamados = $this->consultaFiltrada($request)->get();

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
            'indicadores'   => $this->indicadores($chamados),
            'graficos'      => $this->graficos(
                $chamados,
                $this->dataDoFiltro($request, 'de'),
                $this->dataDoFiltro($request, 'ate'),
            ),
        ]);
    }

    /** Planilha CSV dos chamados filtrados (abre no Excel). */
    public function exportarCsv(Request $request)
    {
        $chamados = $this->consultaFiltrada($request)->get();
        $arquivo = 'chamados-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($chamados) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF"); // BOM: acentos certos no Excel

            fputcsv($saida, [
                'Protocolo', 'Aberto em', 'Servidor', 'Secretaria/setor', 'Local', 'Telefone',
                'Tipo', 'Urgência', 'Status', 'Responsável', 'Prazo', 'Resolvido em',
                'Tempo de resolução', 'Situação do prazo', 'Descrição',
            ], ';');

            foreach ($chamados as $c) {
                fputcsv($saida, [
                    $c->protocolo,
                    $c->created_at->format('d/m/Y H:i'),
                    $c->nome,
                    $c->setor,
                    $c->local,
                    $c->telefone,
                    self::TIPOS[$c->tipo] ?? $c->tipo,
                    self::URGENCIAS[$c->urgencia] ?? $c->urgencia,
                    self::STATUS[$c->status] ?? $c->status,
                    $c->tecnico->name ?? 'Sem responsável',
                    $c->prazo()->format('d/m/Y H:i'),
                    $c->resolvido_em?->format('d/m/Y H:i') ?? '',
                    $c->resolvido_em ? Chamado::duracao($c->minutosAteResolver()) : '',
                    $c->situacaoPrazo()['texto'],
                    $c->descricao,
                ], ';');
            }

            fclose($saida);
        }, $arquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Relatório para imprimir ou salvar como PDF pelo navegador. */
    public function relatorio(Request $request)
    {
        $chamados = $this->consultaFiltrada($request)->get();

        return view('painel.relatorio', [
            'chamados'    => $chamados,
            'indicadores' => $this->indicadores($chamados),
            'filtros'     => $this->descreverFiltros($request),
            'status'      => self::STATUS,
            'tipos'       => self::TIPOS,
            'urgencias'   => self::URGENCIAS,
        ]);
    }

    /** Chamados com os filtros e a ordem escolhidos na tela (usado no painel e nas exportações). */
    private function consultaFiltrada(Request $request): Builder
    {
        $query = Chamado::with('tecnico');

        $status = $request->query('status');

        if ($status === 'atrasados') {
            $query->atrasados();
        } elseif (is_string($status) && isset(self::STATUS[$status])) {
            $query->where('status', $status);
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
        if ($de = $this->dataDoFiltro($request, 'de')) {
            $query->whereDate('created_at', '>=', $de);
        }

        if ($ate = $this->dataDoFiltro($request, 'ate')) {
            $query->whereDate('created_at', '<=', $ate);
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

        return $query;
    }

    /** Prazo e tempo de atendimento dos chamados filtrados. */
    private function indicadores(Collection $chamados): array
    {
        $resolvidos = $chamados->filter(fn ($c) => $c->resolvido_em !== null);
        $noPrazo = $resolvidos->filter(fn ($c) => $c->resolvidoNoPrazo())->count();

        $porUrgencia = collect(self::URGENCIAS)->map(function ($rotulo, $urgencia) use ($resolvidos) {
            $grupo = $resolvidos->where('urgencia', $urgencia);
            $media = $grupo->isEmpty() ? null : $grupo->avg(fn ($c) => $c->minutosAteResolver());

            return [
                'rotulo'  => $rotulo,
                'media'   => $media,
                'texto'   => Chamado::duracao($media),
                'prazo'   => Chamado::PRAZO_HORAS[$urgencia] * 60,
                'qtd'     => $grupo->count(),
            ];
        })->values()->all();

        $mediaGeral = $resolvidos->isEmpty() ? null : $resolvidos->avg(fn ($c) => $c->minutosAteResolver());

        return [
            'atrasados'       => $chamados->filter(fn ($c) => $c->atrasado())->count(),
            'tempoMedio'      => Chamado::duracao($mediaGeral),
            'qtdResolvidos'   => $resolvidos->count(),
            'percentualPrazo' => $resolvidos->isEmpty() ? null : (int) round($noPrazo / $resolvidos->count() * 100),
            'porUrgencia'     => $porUrgencia,
        ];
    }

    /** Texto dos filtros aplicados, para o cabeçalho do relatório. */
    private function descreverFiltros(Request $request): array
    {
        $filtros = [];
        $de = $this->dataDoFiltro($request, 'de');
        $ate = $this->dataDoFiltro($request, 'ate');

        if ($de || $ate) {
            $filtros[] = 'Período: '
                . ($de ? Carbon::parse($de)->format('d/m/Y') : 'início')
                . ' a '
                . ($ate ? Carbon::parse($ate)->format('d/m/Y') : 'hoje');
        }

        $status = $request->query('status');
        if ($status === 'atrasados') {
            $filtros[] = 'Somente atrasados';
        } elseif (is_string($status) && isset(self::STATUS[$status])) {
            $filtros[] = 'Status: ' . self::STATUS[$status];
        }

        $responsavel = $request->query('responsavel');
        if ($responsavel === 'meus') {
            $filtros[] = 'Responsável: ' . $request->user()->name;
        } elseif ($responsavel === 'sem') {
            $filtros[] = 'Sem responsável';
        } elseif (is_string($responsavel) && ctype_digit($responsavel)) {
            $filtros[] = 'Responsável: ' . (User::find((int) $responsavel)->name ?? '—');
        }

        if ($request->filled('busca')) {
            $filtros[] = 'Busca: "' . $request->busca . '"';
        }

        return $filtros;
    }

    /** Aceita só datas reais no formato AAAA-MM-DD (ex.: recusa 2026-13-99). */
    private function dataDoFiltro(Request $request, string $campo): ?string
    {
        $data = $request->query($campo);

        return is_string($data)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $p)
            && checkdate((int) $p[2], (int) $p[3], (int) $p[1])
            ? $data
            : null;
    }

    /**
     * Dados dos gráficos, calculados sobre os chamados já filtrados.
     *
     * @return array{porDia: array, porDiaPeriodo: string, porDiaCortado: bool, porTipo: array, porResponsavel: array}
     */
    private function graficos(Collection $chamados, ?string $de, ?string $ate): array
    {
        // Chamados abertos por dia: o período do filtro, ou os últimos 30 dias.
        // Limitado a 60 dias para as colunas não ficarem finas demais.
        $fim = $ate ? Carbon::parse($ate) : today();
        $inicio = $de ? Carbon::parse($de) : $fim->copy()->subDays(29);
        $cortado = $inicio->diffInDays($fim) > 59;

        if ($cortado) {
            $inicio = $fim->copy()->subDays(59);
        }

        $contagemDia = $chamados->countBy(fn ($c) => $c->created_at->toDateString());
        $porDia = [];

        foreach (CarbonPeriod::create($inicio, $fim) as $dia) {
            $porDia[] = [
                'data'  => $dia->toDateString(),
                'curta' => $dia->format('d/m'),
                'total' => $contagemDia[$dia->toDateString()] ?? 0,
            ];
        }

        $porTipo = collect(self::TIPOS)
            ->map(fn ($rotulo, $tipo) => ['rotulo' => $rotulo, 'total' => $chamados->where('tipo', $tipo)->count()])
            ->sortByDesc('total')
            ->values()
            ->all();

        $porResponsavel = $chamados
            ->groupBy(fn ($c) => $c->tecnico->name ?? 'Sem responsável')
            ->map(fn ($grupo, $nome) => ['rotulo' => $nome, 'total' => $grupo->count()])
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'porDia'         => $porDia,
            'porDiaPeriodo'  => $inicio->format('d/m/Y') . ' a ' . $fim->format('d/m/Y'),
            'porDiaCortado'  => $cortado,
            'porTipo'        => $porTipo,
            'porResponsavel' => $porResponsavel,
        ];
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

        $chamado->update([
            'status'       => $novoStatus,
            // Marca quando foi resolvido; se o chamado for reaberto, volta a contar
            'resolvido_em' => $novoStatus === 'resolvido' ? now() : null,
        ]);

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