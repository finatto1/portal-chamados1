<?php

namespace App\Http\Controllers;

use App\Models\Equipamento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Inventário de equipamentos (área da TI). */
class EquipamentoController extends Controller
{
    public function index(Request $request)
    {
        $query = Equipamento::withCount('chamados')
            ->withMax('chamados', 'created_at');

        if ($request->filled('busca')) {
            $busca = $request->busca;

            $query->where(function ($q) use ($busca) {
                $q->where('patrimonio', 'like', "%{$busca}%")
                  ->orWhere('descricao', 'like', "%{$busca}%")
                  ->orWhere('setor', 'like', "%{$busca}%")
                  ->orWhere('local', 'like', "%{$busca}%");
            });
        }

        $tipo = $request->query('tipo');
        if (is_string($tipo) && isset(Equipamento::TIPOS[$tipo])) {
            $query->where('tipo', $tipo);
        }

        // Padrão: só os em uso
        match ($request->query('situacao')) {
            'inativos' => $query->where('ativo', false),
            'todos'    => null,
            default    => $query->where('ativo', true),
        };

        // Padrão: os que mais tiveram chamados primeiro
        match ($request->query('ordem')) {
            'patrimonio' => $query->orderBy('patrimonio'),
            'recentes'   => $query->orderByDesc('chamados_max_created_at')->orderBy('patrimonio'),
            default      => $query->orderByDesc('chamados_count')->orderBy('patrimonio'),
        };

        return view('equipamentos.index', [
            'equipamentos' => $query->paginate(PainelController::POR_PAGINA)->withQueryString(),
            'tipos'        => Equipamento::TIPOS,
        ]);
    }

    public function create()
    {
        return view('equipamentos.form', [
            'equipamento' => new Equipamento(['ativo' => true]),
            'tipos'       => Equipamento::TIPOS,
        ]);
    }

    public function store(Request $request)
    {
        $equipamento = Equipamento::create($this->validar($request));

        return redirect()
            ->route('equipamentos.show', $equipamento)
            ->with('sucesso', "Equipamento {$equipamento->patrimonio} cadastrado.");
    }

    public function show(Equipamento $equipamento)
    {
        return view('equipamentos.show', [
            'equipamento' => $equipamento,
            'chamados'    => $equipamento->chamados()
                ->with('tecnico')
                ->latest()
                ->paginate(PainelController::POR_PAGINA),
        ]);
    }

    public function edit(Equipamento $equipamento)
    {
        return view('equipamentos.form', [
            'equipamento' => $equipamento,
            'tipos'       => Equipamento::TIPOS,
        ]);
    }

    public function update(Request $request, Equipamento $equipamento)
    {
        $equipamento->update($this->validar($request, $equipamento));

        return redirect()
            ->route('equipamentos.show', $equipamento)
            ->with('sucesso', 'Equipamento atualizado.');
    }

    private function validar(Request $request, ?Equipamento $equipamento = null): array
    {
        $request->merge(['patrimonio' => trim((string) $request->input('patrimonio'))]);

        $dados = $request->validate([
            'patrimonio'  => ['required', 'string', 'max:30', Rule::unique('equipamentos')->ignore($equipamento)],
            'tipo'        => ['required', Rule::in(array_keys(Equipamento::TIPOS))],
            'descricao'   => 'required|string|max:150',
            'setor'       => 'nullable|string|max:100',
            'local'       => 'nullable|string|max:100',
            'observacoes' => 'nullable|string|max:1000',
        ], [
            'required' => 'O campo :attribute é obrigatório.',
            'max'      => 'O campo :attribute deve ter no máximo :max caracteres.',
            'in'       => 'Selecione uma opção válida em :attribute.',
            'unique'   => 'Já existe um equipamento com este número de patrimônio.',
        ], [
            'patrimonio'  => 'nº de patrimônio',
            'tipo'        => 'tipo',
            'descricao'   => 'descrição (marca/modelo)',
            'setor'       => 'secretaria/setor',
            'local'       => 'local/sala',
            'observacoes' => 'observações',
        ]);

        $dados['ativo'] = $request->boolean('ativo');

        return $dados;
    }
}
