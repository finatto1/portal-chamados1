<?php

namespace Tests\Feature;

use App\Models\Chamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnexosEPrazosTest extends TestCase
{
    use RefreshDatabase;

    private function servidor(): User
    {
        return User::factory()->create(['perfil' => 'servidor', 'setor' => 'Saúde', 'telefone' => '1234']);
    }

    private function tecnico(): User
    {
        return User::factory()->create(['perfil' => 'ti']);
    }

    private function dadosChamado(array $extra = []): array
    {
        return [
            'nome'      => 'Maria',
            'setor'     => 'Saúde',
            'telefone'  => '1234',
            'local'     => 'Sala 1',
            'tipo'      => 'impressora',
            'descricao' => 'A impressora não liga desde ontem.',
            'urgencia'  => 'alta',
        ] + $extra;
    }

    public function test_servidor_anexa_fotos_ao_abrir_chamado(): void
    {
        Storage::fake('local');
        $servidor = $this->servidor();

        $resposta = $this->actingAs($servidor)->post('/chamados', $this->dadosChamado([
            'fotos' => [UploadedFile::fake()->image('erro.png', 800, 600), UploadedFile::fake()->image('impressora.jpg')],
        ]));

        $chamado = Chamado::firstOrFail();
        $resposta->assertRedirect("/chamados/{$chamado->protocolo}");

        $this->assertCount(2, $chamado->anexos);
        $anexo = $chamado->anexos->first();
        $this->assertSame('erro.png', $anexo->nome_original);
        Storage::disk('local')->assertExists($anexo->caminho);

        $this->actingAs($servidor)->get("/chamados/{$chamado->protocolo}")
            ->assertOk()
            ->assertSee(route('anexos.show', $anexo), false);
    }

    public function test_anexo_que_nao_e_imagem_ou_demais_arquivos_sao_recusados(): void
    {
        Storage::fake('local');
        $servidor = $this->servidor();

        $this->actingAs($servidor)
            ->post('/chamados', $this->dadosChamado(['fotos' => [UploadedFile::fake()->create('virus.exe', 10)]]))
            ->assertSessionHasErrors('fotos.0');

        $quatro = array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.png"), range(1, 4));
        $this->actingAs($servidor)
            ->post('/chamados', $this->dadosChamado(['fotos' => $quatro]))
            ->assertSessionHasErrors('fotos');

        $this->assertSame(0, Chamado::count());
    }

    public function test_so_o_dono_e_a_ti_veem_o_anexo(): void
    {
        Storage::fake('local');
        $dono = $this->servidor();

        $this->actingAs($dono)->post('/chamados', $this->dadosChamado([
            'fotos' => [UploadedFile::fake()->image('erro.png')],
        ]));
        $anexo = Chamado::firstOrFail()->anexos->first();

        $this->actingAs($dono)->get("/anexos/{$anexo->id}")->assertOk();
        $this->actingAs($this->tecnico())->get("/anexos/{$anexo->id}")->assertOk();
        $this->actingAs($this->servidor())->get("/anexos/{$anexo->id}")->assertForbidden();
    }

    public function test_resolver_marca_a_data_e_reabrir_limpa(): void
    {
        $tecnico = $this->tecnico();
        $this->actingAs($this->servidor())->post('/chamados', $this->dadosChamado());
        $chamado = Chamado::firstOrFail();

        $this->actingAs($tecnico)->patch("/ti/chamados/{$chamado->id}/status", ['status' => 'resolvido']);
        $this->assertNotNull($chamado->fresh()->resolvido_em);
        $this->assertTrue($chamado->fresh()->resolvidoNoPrazo());

        $this->actingAs($tecnico)->patch("/ti/chamados/{$chamado->id}/status", ['status' => 'aberto']);
        $this->assertNull($chamado->fresh()->resolvido_em);
    }

    public function test_prazo_e_atraso_por_urgencia(): void
    {
        $this->actingAs($this->servidor())->post('/chamados', $this->dadosChamado(['urgencia' => 'alta']));
        $chamado = Chamado::firstOrFail();

        $this->assertTrue($chamado->prazo()->equalTo($chamado->created_at->copy()->addHours(4)));
        $this->assertFalse($chamado->atrasado());

        $this->travel(5)->hours();
        $this->assertTrue($chamado->fresh()->atrasado());
        $this->assertStringStartsWith('Atrasado há 1h', $chamado->fresh()->situacaoPrazo()['texto']);
    }

    public function test_atribuir_tecnico_salva_o_responsavel(): void
    {
        $tecnico = $this->tecnico();
        $this->actingAs($this->servidor())->post('/chamados', $this->dadosChamado());
        $chamado = Chamado::firstOrFail();

        $this->actingAs($tecnico)->patch("/ti/chamados/{$chamado->id}/responsavel", ['tecnico_id' => $tecnico->id]);

        $this->assertSame($tecnico->id, $chamado->fresh()->tecnico_id);
    }

    public function test_exportacoes_da_ti(): void
    {
        $tecnico = $this->tecnico();
        $this->actingAs($this->servidor())->post('/chamados', $this->dadosChamado());
        $chamado = Chamado::firstOrFail();

        $csv = $this->actingAs($tecnico)->get('/ti/relatorio.csv');
        $csv->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($chamado->protocolo, $csv->streamedContent());

        $this->actingAs($tecnico)->get('/ti/relatorio')->assertOk()->assertSee($chamado->protocolo);
        $this->actingAs($this->servidor())->get('/ti/relatorio.csv')->assertForbidden();
    }
}
