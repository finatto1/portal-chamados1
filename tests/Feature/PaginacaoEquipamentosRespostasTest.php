<?php

namespace Tests\Feature;

use App\Models\Chamado;
use App\Models\Equipamento;
use App\Models\RespostaPronta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginacaoEquipamentosRespostasTest extends TestCase
{
    use RefreshDatabase;

    private function tecnico(): User
    {
        return User::factory()->create(['perfil' => 'ti']);
    }

    private function servidor(): User
    {
        return User::factory()->create(['perfil' => 'servidor', 'setor' => 'Saúde', 'telefone' => '1234']);
    }

    private function chamado(array $dados = []): Chamado
    {
        static $n = 0;
        $n++;

        return Chamado::create($dados + [
            'user_id'   => $this->servidor()->id,
            'protocolo' => sprintf('CH-TESTE-%04d', $n),
            'nome'      => "Servidor {$n}",
            'setor'     => 'Saúde',
            'telefone'  => '1234',
            'local'     => 'Sala 1',
            'tipo'      => 'impressora',
            'descricao' => 'Descrição de teste do chamado.',
            'urgencia'  => 'media',
            'status'    => 'aberto',
        ]);
    }

    // ---------- Paginação e ordenação ----------

    public function test_painel_mostra_vinte_por_pagina(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->chamado();
        }

        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)->get('/ti')
            ->assertOk()
            ->assertSee('Mostrando 1–20 de 25')
            ->assertSee('25 chamados na lista')
            ->assertSee('Próxima →');

        $this->actingAs($tecnico)->get('/ti?page=2')
            ->assertOk()
            ->assertSee('Mostrando 21–25 de 25');
    }

    public function test_ordenar_pela_coluna_vale_para_todas_as_paginas(): void
    {
        $baixa = $this->chamado(['urgencia' => 'baixa']);
        $alta = $this->chamado(['urgencia' => 'alta']);
        $media = $this->chamado(['urgencia' => 'media']);
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)->get('/ti?coluna=urgencia&direcao=desc')
            ->assertOk()
            ->assertSeeInOrder([$alta->protocolo, $media->protocolo, $baixa->protocolo]);

        $this->actingAs($tecnico)->get('/ti?coluna=urgencia&direcao=asc')
            ->assertSeeInOrder([$baixa->protocolo, $media->protocolo, $alta->protocolo]);

        // Coluna inválida é ignorada (volta para a ordem padrão)
        $this->actingAs($tecnico)->get('/ti?coluna=senha&direcao=asc')->assertOk();
    }

    public function test_ordenar_por_responsavel_deixa_sem_responsavel_no_fim(): void
    {
        $semTecnico = $this->chamado();
        $comTecnico = $this->chamado(['tecnico_id' => $this->tecnico()->id]);

        $this->actingAs($this->tecnico())->get('/ti?coluna=responsavel&direcao=asc')
            ->assertSeeInOrder([$comTecnico->protocolo, $semTecnico->protocolo]);
    }

    // ---------- Equipamentos ----------

    public function test_ti_cadastra_equipamento_e_patrimonio_nao_repete(): void
    {
        $tecnico = $this->tecnico();
        $dados = ['patrimonio' => ' PAT-0042 ', 'tipo' => 'impressora', 'descricao' => 'HP LaserJet M402', 'setor' => 'Saúde', 'ativo' => '1'];

        $this->actingAs($tecnico)->post('/ti/equipamentos', $dados)->assertRedirect();
        $this->assertDatabaseHas('equipamentos', ['patrimonio' => 'PAT-0042', 'ativo' => true]);

        $this->actingAs($tecnico)->post('/ti/equipamentos', $dados)->assertSessionHasErrors('patrimonio');
        $this->assertSame(1, Equipamento::count());
    }

    public function test_servidor_nao_acessa_inventario(): void
    {
        $this->actingAs($this->servidor())->get('/ti/equipamentos')->assertForbidden();
        $this->actingAs($this->servidor())->get('/ti/respostas-prontas')->assertForbidden();
    }

    public function test_servidor_informa_patrimonio_ao_abrir_chamado(): void
    {
        $equipamento = Equipamento::create(['patrimonio' => 'PAT-7', 'tipo' => 'computador', 'descricao' => 'Dell Optiplex']);
        $servidor = $this->servidor();
        $dados = [
            'nome' => 'Maria', 'setor' => 'Saúde', 'telefone' => '1234', 'local' => 'Sala 1',
            'tipo' => 'computador', 'descricao' => 'O computador não liga desde ontem.', 'urgencia' => 'media',
        ];

        // Patrimônio que não existe: erro, nada é criado
        $this->actingAs($servidor)->post('/chamados', $dados + ['patrimonio' => 'NAO-EXISTE'])
            ->assertSessionHasErrors('patrimonio');
        $this->assertSame(0, Chamado::count());

        // Patrimônio cadastrado: chamado fica ligado ao equipamento
        $this->actingAs($servidor)->post('/chamados', $dados + ['patrimonio' => 'PAT-7'])->assertRedirect();
        $this->assertSame($equipamento->id, Chamado::firstOrFail()->equipamento_id);

        // Em branco continua permitido
        $this->actingAs($servidor)->post('/chamados', $dados + ['patrimonio' => ''])->assertRedirect();
        $this->assertNull(Chamado::latest('id')->first()->equipamento_id);
    }

    public function test_ti_liga_e_desliga_equipamento_do_chamado(): void
    {
        $equipamento = Equipamento::create(['patrimonio' => 'PAT-9', 'tipo' => 'impressora', 'descricao' => 'Epson L3150']);
        $chamado = $this->chamado();
        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)->patch("/ti/chamados/{$chamado->id}/equipamento", ['patrimonio' => 'PAT-9']);
        $this->assertSame($equipamento->id, $chamado->fresh()->equipamento_id);
        $this->assertDatabaseHas('chamado_historicos', ['chamado_id' => $chamado->id, 'tipo' => 'equipamento']);

        $this->actingAs($tecnico)->get("/ti/equipamentos/{$equipamento->id}")
            ->assertOk()
            ->assertSee($chamado->protocolo);

        $this->actingAs($tecnico)->patch("/ti/chamados/{$chamado->id}/equipamento", ['patrimonio' => 'XYZ'])
            ->assertSessionHasErrors('patrimonio');
        $this->assertSame($equipamento->id, $chamado->fresh()->equipamento_id);

        $this->actingAs($tecnico)->patch("/ti/chamados/{$chamado->id}/equipamento", ['patrimonio' => '']);
        $this->assertNull($chamado->fresh()->equipamento_id);
    }

    public function test_inventario_mostra_quem_teve_mais_chamados_primeiro(): void
    {
        $pouco = Equipamento::create(['patrimonio' => 'PAT-A', 'tipo' => 'computador', 'descricao' => 'Pouco problema']);
        $muito = Equipamento::create(['patrimonio' => 'PAT-B', 'tipo' => 'impressora', 'descricao' => 'Muito problema']);

        $this->chamado(['equipamento_id' => $pouco->id]);
        $this->chamado(['equipamento_id' => $muito->id]);
        $this->chamado(['equipamento_id' => $muito->id]);

        $this->actingAs($this->tecnico())->get('/ti/equipamentos')
            ->assertOk()
            ->assertSeeInOrder(['Muito problema', 'Pouco problema']);
    }

    // ---------- Respostas prontas ----------

    public function test_respostas_prontas_vem_com_modelos_e_ti_gerencia(): void
    {
        $this->assertGreaterThan(0, RespostaPronta::count()); // modelos da migration

        $tecnico = $this->tecnico();

        $this->actingAs($tecnico)->post('/ti/respostas-prontas', [
            'titulo' => 'Cabo de rede trocado',
            'tipo'   => 'internet',
            'texto'  => 'Olá, {nome}. Trocamos o cabo de rede em {local}.',
        ])->assertRedirect('/ti/respostas-prontas');

        $resposta = RespostaPronta::where('titulo', 'Cabo de rede trocado')->firstOrFail();
        $this->assertSame($tecnico->id, $resposta->user_id);

        $this->actingAs($tecnico)->put("/ti/respostas-prontas/{$resposta->id}", [
            'titulo' => 'Cabo trocado', 'tipo' => '', 'texto' => 'Texto atualizado da resposta.',
        ])->assertRedirect();
        $this->assertNull($resposta->fresh()->tipo);

        $this->actingAs($tecnico)->delete("/ti/respostas-prontas/{$resposta->id}")->assertRedirect();
        $this->assertModelMissing($resposta);
    }

    public function test_chamado_mostra_respostas_do_tipo_primeiro(): void
    {
        $chamado = $this->chamado(['tipo' => 'impressora']);

        $this->actingAs($this->tecnico())->get("/ti/chamados/{$chamado->id}")
            ->assertOk()
            ->assertSee('Para impressora')
            ->assertSeeInOrder(['Toner trocado', 'Outras', 'Problema resolvido'])
            ->assertSee('data-protocolo="' . $chamado->protocolo . '"', false);
    }
}
