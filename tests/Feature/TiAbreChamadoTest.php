<?php

namespace Tests\Feature;

use App\Models\Chamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiAbreChamadoTest extends TestCase
{
    use RefreshDatabase;

    private function dados(array $extra = []): array
    {
        return $extra + [
            'nome'      => 'Fulano',
            'setor'     => 'Saúde',
            'telefone'  => '1234',
            'local'     => 'Sala 2',
            'tipo'      => 'computador',
            'urgencia'  => 'alta',
            'descricao' => 'Computador não liga desde cedo.',
        ];
    }

    public function test_formulario_da_ti_lista_os_servidores(): void
    {
        $ti = User::factory()->create(['perfil' => 'ti']);
        User::factory()->create(['perfil' => 'servidor', 'name' => 'Maria Servidora']);
        User::factory()->create(['perfil' => 'ti', 'name' => 'Outro Tecnico']);

        $this->actingAs($ti)->get('/ti/chamados/novo')
            ->assertOk()
            ->assertSee('Solicitante')
            ->assertSee('Maria Servidora')
            ->assertDontSee('Outro Tecnico');
    }

    public function test_ti_abre_para_si_mesma(): void
    {
        $ti = User::factory()->create(['perfil' => 'ti', 'name' => 'Rafa']);

        $resposta = $this->actingAs($ti)->post('/ti/chamados', $this->dados());

        $chamado = Chamado::sole();
        $resposta->assertRedirect(route('painel.show', $chamado));
        $this->assertSame($ti->id, $chamado->user_id);
        $this->assertSame('Chamado registrado por Rafa (TI).', $chamado->historicos()->sole()->mensagem);
    }

    public function test_ti_abre_em_nome_de_servidor_e_ele_ve_em_meus_chamados(): void
    {
        $ti = User::factory()->create(['perfil' => 'ti', 'name' => 'Rafa']);
        $servidor = User::factory()->create(['perfil' => 'servidor', 'name' => 'Maria']);

        $this->actingAs($ti)->post('/ti/chamados', $this->dados(['solicitante_id' => $servidor->id]))
            ->assertSessionHas('sucesso');

        $chamado = Chamado::sole();
        $this->assertSame($servidor->id, $chamado->user_id);
        $this->assertSame('abertura', $chamado->historicos()->sole()->tipo);
        $this->assertStringContainsString('em nome de Maria', $chamado->historicos()->sole()->mensagem);

        $this->actingAs($servidor)->get('/meus-chamados')->assertSee($chamado->protocolo);
        $this->actingAs($servidor)->get(route('chamados.show', $chamado->protocolo))->assertOk();
    }

    public function test_solicitante_precisa_ser_servidor(): void
    {
        $ti = User::factory()->create(['perfil' => 'ti']);
        $outroTi = User::factory()->create(['perfil' => 'ti']);

        $this->actingAs($ti)->post('/ti/chamados', $this->dados(['solicitante_id' => $outroTi->id]))
            ->assertSessionHasErrors('solicitante_id');

        $this->assertSame(0, Chamado::count());
    }

    public function test_campos_continuam_validados(): void
    {
        $ti = User::factory()->create(['perfil' => 'ti']);

        $this->actingAs($ti)->post('/ti/chamados', $this->dados(['descricao' => 'curta']))
            ->assertSessionHasErrors('descricao');
    }

    public function test_servidor_nao_acessa_formulario_da_ti(): void
    {
        $servidor = User::factory()->create(['perfil' => 'servidor']);

        $this->actingAs($servidor)->get('/ti/chamados/novo')->assertForbidden();
        $this->actingAs($servidor)->post('/ti/chamados', $this->dados())->assertForbidden();
    }

    public function test_servidor_continua_abrindo_normalmente(): void
    {
        $servidor = User::factory()->create(['perfil' => 'servidor']);

        $this->actingAs($servidor)->post('/chamados', $this->dados())->assertRedirect();

        $chamado = Chamado::sole();
        $this->assertSame($servidor->id, $chamado->user_id);
        $this->assertSame(0, $chamado->historicos()->count());
    }
}
