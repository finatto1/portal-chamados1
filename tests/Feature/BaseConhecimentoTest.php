<?php

namespace Tests\Feature;

use App\Models\Artigo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BaseConhecimentoTest extends TestCase
{
    use RefreshDatabase;

    private function ti(): User
    {
        return User::factory()->create(['perfil' => 'ti']);
    }

    private function servidor(): User
    {
        return User::factory()->create(['perfil' => 'servidor']);
    }

    public function test_migration_traz_artigos_iniciais(): void
    {
        $this->assertSame(6, Artigo::count());
    }

    public function test_busca_por_relevancia_ignora_acentos(): void
    {
        $resultado = Artigo::buscar('A impressora não imprime nada, fica na fila');

        $this->assertNotEmpty($resultado);
        $this->assertSame('impressora', $resultado->first()->tipo);
        $this->assertEmpty(Artigo::buscar('com para que'));
    }

    public function test_tipo_do_chamado_desempata_a_favor_do_mesmo_tipo(): void
    {
        $this->assertSame('email', Artigo::buscar('não consigo enviar mensagem', 'email')->first()->tipo);
    }

    public function test_rascunho_nao_aparece_para_o_servidor(): void
    {
        $rascunho = Artigo::create(['titulo' => 'Rascunho impressora', 'conteudo' => str_repeat('texto ', 10), 'publicado' => false]);

        $this->assertFalse(Artigo::buscar('rascunho impressora')->contains('id', $rascunho->id));
        $this->actingAs($this->servidor())->get(route('ajuda.show', $rascunho))->assertNotFound();
        $this->actingAs($this->ti())->get(route('ajuda.show', $rascunho))->assertOk()->assertSee('Rascunho');
    }

    public function test_servidor_pesquisa_e_le_artigo_contando_uma_visualizacao_por_sessao(): void
    {
        $servidor = $this->servidor();
        $artigo = Artigo::where('tipo', 'internet')->first();

        $this->actingAs($servidor)->get('/ajuda?busca=sem+internet')->assertOk()->assertSee($artigo->titulo);
        $this->get(route('ajuda.show', $artigo))->assertOk()->assertSee('Isso resolveu o seu problema?');
        $this->get(route('ajuda.show', $artigo))->assertOk();

        $this->assertSame(1, $artigo->fresh()->visualizacoes);
    }

    public function test_avaliacao_conta_uma_vez_e_oferece_chamado_quando_nao_resolveu(): void
    {
        $artigo = Artigo::where('tipo', 'impressora')->first();
        $this->actingAs($this->servidor());

        $this->post(route('ajuda.avaliar', $artigo), ['util' => 'nao'])->assertRedirect(route('ajuda.show', $artigo));
        $this->post(route('ajuda.avaliar', $artigo), ['util' => 'sim']);

        $artigo->refresh();
        $this->assertSame([0, 1], [$artigo->util_sim, $artigo->util_nao]);
        $this->get(route('ajuda.show', $artigo))->assertSee(route('chamados.create', ['tipo' => 'impressora']), false);
    }

    public function test_sugestoes_em_json(): void
    {
        $this->actingAs($this->servidor())
            ->getJson('/ajuda/sugestoes?texto=esqueci+minha+senha&tipo=sistema')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.titulo', 'Esqueci a senha ou meu acesso foi bloqueado');

        $this->getJson('/ajuda/sugestoes?texto=')->assertOk()->assertJsonCount(0);
    }

    public function test_ti_cadastra_edita_e_exclui_artigo(): void
    {
        $this->actingAs($this->ti());

        $this->post('/ti/artigos', [
            'titulo' => 'Scanner não digitaliza', 'tipo' => 'computador', 'palavras_chave' => 'scanner, digitalizar',
            'conteudo' => 'Confira se o scanner está ligado e conectado.', 'publicado' => '1',
        ])->assertRedirect();

        $artigo = Artigo::where('titulo', 'Scanner não digitaliza')->sole();
        $this->assertTrue($artigo->publicado);
        $this->assertSame($artigo->id, Artigo::buscar('o scanner não funciona')->first()->id);

        $this->put(route('artigos.update', $artigo), [
            'titulo' => 'Scanner não digitaliza', 'conteudo' => 'Texto novo com mais de vinte letras.', 'publicado' => '0',
        ])->assertRedirect(route('ajuda.show', $artigo));
        $this->assertFalse($artigo->fresh()->publicado);
        $this->assertNull($artigo->fresh()->tipo);

        $this->post('/ti/artigos', ['titulo' => '', 'conteudo' => 'curto'])->assertSessionHasErrors(['titulo', 'conteudo']);

        $this->delete(route('artigos.destroy', $artigo))->assertRedirect(route('artigos.index'));
        $this->assertNull(Artigo::find($artigo->id));
    }

    public function test_servidor_nao_acessa_o_cadastro(): void
    {
        $this->actingAs($this->servidor())->get('/ti/artigos')->assertForbidden();
        $this->post('/ti/artigos', [])->assertForbidden();
    }

    public function test_formulario_de_chamado_tem_caixa_de_sugestoes_e_aceita_tipo_na_url(): void
    {
        $this->actingAs($this->servidor())->get('/chamados/novo?tipo=impressora')
            ->assertOk()
            ->assertSee('id="sugestoes"', false)
            ->assertSee('<option value="impressora" selected', false);
    }
}
