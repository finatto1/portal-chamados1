<?php

namespace App\Http\Controllers;

use App\Models\Chamado;
use App\Models\ChamadoAnexo;
use App\Models\Equipamento;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChamadoController extends Controller
{
    /** Anexos ao abrir chamado: até 3 imagens de até 5 MB. */
    private const MAX_FOTOS = 3;
    private const MAX_KB = 5120;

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
        $chamado = $this->criarChamado($request, $request->user());

        return redirect()->route('chamados.show', $chamado->protocolo);
    }

    /** Formulário da TI: abre para si mesmo ou em nome de um servidor (atendimento por telefone/balcão). */
    public function createTi()
    {
        $servidores = User::where('perfil', 'servidor')
            ->orderBy('name')
            ->get(['id', 'name', 'setor', 'telefone']);

        return view('chamados.create', ['paraTi' => true, 'servidores' => $servidores]);
    }

    public function storeTi(Request $request)
    {
        $request->validate([
            'solicitante_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('perfil', 'servidor')],
        ], [
            'solicitante_id.exists' => 'Selecione um servidor válido como solicitante.',
        ]);

        // Sem solicitante = "Eu mesmo": o chamado fica na conta do técnico
        $solicitante = $request->filled('solicitante_id')
            ? User::find($request->integer('solicitante_id'))
            : $request->user();

        $chamado = $this->criarChamado($request, $solicitante);

        $chamado->historicos()->create([
            'user_id'  => $request->user()->id,
            'tipo'     => 'abertura',
            'mensagem' => $solicitante->is($request->user())
                ? "Chamado registrado por {$request->user()->name} (TI)."
                : "Chamado registrado por {$request->user()->name} (TI) em nome de {$solicitante->name}.",
        ]);

        return redirect()->route('painel.show', $chamado)
            ->with('sucesso', "Chamado {$chamado->protocolo} aberto" . ($solicitante->is($request->user()) ? '.' : " em nome de {$solicitante->name}."));
    }

    /** Valida o formulário e grava o chamado (com patrimônio e fotos) na conta do solicitante. */
    private function criarChamado(Request $request, User $solicitante): Chamado
    {
        $dados = $request->validate([
            'nome'      => 'required|string|max:100',
            'setor'     => 'required|string|max:100',
            'telefone'  => 'required|string|max:20',
            'local'     => 'required|string|max:100',
            'tipo'      => 'required|in:computador,impressora,internet,sistema,email,outros',
            'descricao' => 'required|string|min:10|max:2000',
            'urgencia'  => 'required|in:baixa,media,alta',
            'patrimonio' => 'nullable|string|max:30',
            'fotos'     => 'nullable|array|max:' . self::MAX_FOTOS,
            'fotos.*'   => 'file|mimes:jpg,jpeg,png,webp|max:' . self::MAX_KB,
        ], [
            'required'     => 'O campo :attribute é obrigatório.',
            'max'          => 'O campo :attribute deve ter no máximo :max caracteres.',
            'min'          => 'O campo :attribute deve ter no mínimo :min caracteres.',
            'in'           => 'Selecione uma opção válida em :attribute.',
            'fotos.max'    => 'Envie no máximo ' . self::MAX_FOTOS . ' imagens.',
            'fotos.*.mimes' => 'Cada anexo deve ser uma imagem JPG, PNG ou WEBP.',
            'fotos.*.max'  => 'Cada imagem deve ter no máximo ' . (self::MAX_KB / 1024) . ' MB.',
            'fotos.*.uploaded' => 'Não foi possível enviar uma das imagens. Tente novamente.',
        ], [
            'nome'      => 'nome',
            'setor'     => 'secretaria/setor',
            'telefone'  => 'telefone/ramal',
            'local'     => 'local/sala',
            'tipo'      => 'tipo do problema',
            'descricao' => 'descrição',
            'urgencia'  => 'urgência',
            'patrimonio' => 'nº de patrimônio',
        ]);

        // Patrimônio (opcional): liga o chamado ao equipamento cadastrado pela TI
        $patrimonio = trim($dados['patrimonio'] ?? '');
        unset($dados['patrimonio']);

        if ($patrimonio !== '') {
            $equipamento = Equipamento::where('patrimonio', $patrimonio)->first();

            if (! $equipamento) {
                throw ValidationException::withMessages([
                    'patrimonio' => "Não encontramos o patrimônio {$patrimonio}. Confira o número da etiqueta ou deixe o campo em branco.",
                ]);
            }

            $dados['equipamento_id'] = $equipamento->id;
        }

        $dados['protocolo'] = 'CH-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
        $dados['user_id'] = $solicitante->id;

        $chamado = Chamado::create(Arr::except($dados, 'fotos'));

        // Fotos/prints: ficam em storage/app/private/anexos, fora da pasta pública
        foreach ($request->file('fotos', []) as $foto) {
            $chamado->anexos()->create([
                'user_id'       => $request->user()->id,
                'caminho'       => $foto->store("anexos/{$chamado->id}", 'local'),
                'nome_original' => Str::limit($foto->getClientOriginalName(), 200, ''),
                'mime'          => $foto->getMimeType(),
                'tamanho'       => $foto->getSize(),
            ]);
        }

        return $chamado;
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
            $chamado = Chamado::with(['historicos', 'tecnico', 'anexos', 'equipamento'])
                ->where('protocolo', $protocolo)
                ->where('user_id', $request->user()->id)
                ->first();

            $naoEncontrado = $chamado === null;
        }

        return view('chamados.consultar', compact('chamado', 'protocolo', 'naoEncontrado'));
    }

    /** Exibe uma foto anexada: só para quem abriu o chamado ou para a TI. */
    public function anexo(Request $request, ChamadoAnexo $anexo)
    {
        $user = $request->user();

        abort_unless(
            $user->perfil === 'ti' || $anexo->chamado->user_id === $user->id,
            403,
            'Você não tem permissão para ver este anexo.'
        );

        abort_unless(Storage::disk('local')->exists($anexo->caminho), 404);

        return Storage::disk('local')->response($anexo->caminho, $anexo->nome_original, [
            'Content-Type'           => $anexo->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=86400',
        ], 'inline');
    }
}