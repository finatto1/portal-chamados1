<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChamadoSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('chamado_historicos')->truncate();
        DB::table('chamados')->truncate();
        Schema::enableForeignKeyConstraints();

        // nome, setor, telefone, local, tipo, descrição, urgência, status, dias atrás
        $chamados = [
            ['Maria Aparecida Souza', 'Secretaria de Saúde', '(51) 3000-1101', 'UBS Central - Recepção', 'computador', 'O computador da recepção não liga desde ontem, já troquei a tomada e nada.', 'alta', 'aberto', 1],
            ['João Carlos Pereira', 'Secretaria de Educação', 'Ramal 2204', 'Sala 5 - Coordenação', 'impressora', 'A impressora está imprimindo com listras e manchas nas folhas.', 'baixa', 'aberto', 2],
            ['Ana Paula Ferreira', 'Fazenda', 'Ramal 3310', 'Setor de Tributos', 'sistema', 'O sistema de arrecadação fica travando ao emitir guias de IPTU.', 'alta', 'em_atendimento', 3],
            ['Roberto Almeida', 'Obras e Urbanismo', '(51) 3000-1450', 'Sala 8', 'internet', 'A internet cai toda hora, principalmente no período da tarde.', 'media', 'em_atendimento', 4],
            ['Fernanda Lima', 'Assistência Social', 'Ramal 1120', 'CRAS Centro', 'email', 'Não consigo receber e-mails no meu endereço institucional desde segunda.', 'media', 'aberto', 2],
            ['Carlos Eduardo Martins', 'Administração', 'Ramal 1005', 'Protocolo Geral', 'computador', 'O computador está muito lento e demora mais de 10 minutos para abrir.', 'media', 'resolvido', 9],
            ['Juliana Rocha', 'Meio Ambiente', 'Ramal 4012', 'Sala 3', 'outros', 'Preciso de instalação do pacote Office em um computador novo do setor.', 'baixa', 'resolvido', 12],
            ['Pedro Henrique Costa', 'Gabinete do Prefeito', 'Ramal 1001', 'Gabinete - Sala 1', 'internet', 'Sem acesso ao Wi-Fi na sala de reuniões, e temos reunião marcada hoje.', 'alta', 'resolvido', 5],
            ['Luciana Barbosa', 'Secretaria de Saúde', '(51) 3000-1130', 'Farmácia Municipal', 'sistema', 'Não consigo acessar o sistema de controle de medicamentos, aparece erro de login.', 'alta', 'em_atendimento', 2],
            ['Marcos Vinícius Dias', 'Secretaria de Educação', 'Ramal 2210', 'Escola Municipal Centro', 'computador', 'O notebook da secretaria da escola não reconhece o pen drive.', 'baixa', 'aberto', 6],
            ['Patrícia Nunes', 'Fazenda', 'Ramal 3305', 'Contabilidade', 'impressora', 'A impressora de rede não aparece mais na lista do meu computador.', 'media', 'resolvido', 15],
            ['Ricardo Teixeira', 'Obras e Urbanismo', 'Ramal 5502', 'Almoxarifado', 'outros', 'Precisamos de um ponto de rede novo para o computador do almoxarifado.', 'baixa', 'aberto', 10],
            ['Sandra Regina Lopes', 'Assistência Social', 'Ramal 1125', 'CREAS', 'email', 'Minha caixa de e-mail está cheia e não consigo enviar mensagens.', 'media', 'resolvido', 18],
            ['Felipe Andrade', 'Administração', 'Ramal 1010', 'Recursos Humanos', 'sistema', 'O sistema da folha de pagamento está lento e fecha sozinho ao gerar relatórios.', 'alta', 'resolvido', 7],
            ['Camila Ribeiro', 'Meio Ambiente', 'Ramal 4015', 'Fiscalização', 'computador', 'A tela do notebook ficou preta e só volta se eu mexer no cabo.', 'media', 'em_atendimento', 5],
            ['Anderson Silva', 'Gabinete do Prefeito', 'Ramal 1003', 'Assessoria de Imprensa', 'internet', 'A conexão está muito lenta para enviar vídeos e fotos para o site.', 'media', 'resolvido', 20],
            ['Teresa Cristina Gomes', 'Secretaria de Educação', 'Ramal 2201', 'Secretaria de Educação - Sala 2', 'impressora', 'Acabou o toner da impressora e preciso imprimir documentos para hoje.', 'alta', 'resolvido', 3],
            ['Gustavo Moreira', 'Fazenda', 'Ramal 3320', 'Setor de Compras', 'sistema', 'Erro ao lançar notas de empenho: o sistema mostra uma mensagem de falha desconhecida.', 'alta', 'aberto', 1],
            ['Daniela Freitas', 'Secretaria de Saúde', '(51) 3000-1140', 'Vigilância Sanitária', 'email', 'Preciso criar um e-mail institucional para uma servidora que começou esta semana.', 'baixa', 'em_atendimento', 4],
            ['Rafael Cardoso', 'Obras e Urbanismo', 'Ramal 5510', 'Engenharia', 'computador', 'O programa de desenho técnico trava o computador quando abro projetos grandes.', 'media', 'aberto', 8],
            ['Vanessa Pinto', 'Administração', 'Ramal 1015', 'Licitações', 'outros', 'Preciso de um segundo monitor para trabalhar com os editais.', 'baixa', 'resolvido', 25],
            ['Eduardo Santos', 'Assistência Social', 'Ramal 1130', 'Bolsa Família', 'internet', 'Sem internet em todo o setor desde as 8h da manhã.', 'alta', 'resolvido', 11],
            ['Mariana Azevedo', 'Secretaria de Educação', 'Ramal 2215', 'Biblioteca Municipal', 'computador', 'O computador de consulta ao acervo está com vírus, abre várias janelas sozinho.', 'media', 'em_atendimento', 6],
            ['Paulo Roberto Machado', 'Meio Ambiente', 'Ramal 4020', 'Sala 6', 'impressora', 'Atolamento de papel frequente na impressora do setor.', 'baixa', 'resolvido', 14],
        ];

        // Técnicos (usuários com perfil TI) criados no DatabaseSeeder
        $tecnicos = User::where('perfil', 'ti')->orderBy('id')->pluck('name', 'id')->all();
        $tecnicoIds = array_keys($tecnicos);

        $analise = 'Chamado recebido. Um técnico da TI está analisando o problema.';
        $solucoes = [
            'computador' => 'Equipamento verificado pelo técnico e problema corrigido no local.',
            'impressora' => 'Impressora ajustada e testada com o servidor. Funcionando normalmente.',
            'internet'   => 'Conexão restabelecida após ajuste na rede do setor.',
            'sistema'    => 'Problema no sistema corrigido e acesso normalizado.',
            'email'      => 'Caixa de e-mail ajustada e funcionando normalmente.',
            'outros'     => 'Solicitação atendida pela equipe de TI.',
        ];

        $protocolos = [];

        foreach ($chamados as $i => $c) {
            [$nome, $setor, $telefone, $local, $tipo, $descricao, $urgencia, $status, $dias] = $c;

            do {
                $protocolo = 'CH-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
            } while (in_array($protocolo, $protocolos));
            $protocolos[] = $protocolo;

            $criado = now()->subDays($dias)->setTime(8 + ($i % 9), ($i * 7) % 60);
            $atualizado = $status === 'aberto'
                ? $criado
                : $criado->copy()->addHours(2 + ($i % 5));

            // Cada chamado de exemplo pertence a um servidor (senha: servidor123)
            $servidor = User::firstOrCreate(
                ['email' => Str::slug($nome, '.') . '@prefeitura.local'],
                [
                    'name'      => $nome,
                    'password'  => Hash::make('servidor123'),
                    'perfil'    => 'servidor',
                    'setor'     => $setor,
                    'telefone'  => $telefone,
                    'matricula' => (string) (1000 + $i),
                ]
            );

            // Chamados abertos ficam sem responsável; os demais são distribuídos entre os técnicos
            $tecnicoId = $status === 'aberto' ? null : $tecnicoIds[$i % count($tecnicoIds)];

            $id = DB::table('chamados')->insertGetId([
                'user_id'    => $servidor->id,
                'tecnico_id' => $tecnicoId,
                'protocolo'  => $protocolo,
                'nome'       => $nome,
                'setor'      => $setor,
                'telefone'   => $telefone,
                'local'      => $local,
                'tipo'       => $tipo,
                'descricao'  => $descricao,
                'urgencia'   => $urgencia,
                'status'     => $status,
                'created_at' => $criado,
                'updated_at' => $atualizado,
            ]);

            if ($status === 'aberto') {
                continue;
            }

            $historico = [
                ['tipo' => 'status', 'mensagem' => 'Status alterado para Em atendimento.', 'quando' => $criado->copy()->addHour()],
                ['tipo' => 'atribuicao', 'mensagem' => 'Chamado atribuído ao técnico ' . $tecnicos[$tecnicoId] . '.', 'quando' => $criado->copy()->addHour()->addMinutes(2)],
                ['tipo' => 'resposta', 'mensagem' => $analise, 'quando' => $criado->copy()->addHour()->addMinutes(5)],
            ];

            if ($status === 'resolvido') {
                $historico[] = ['tipo' => 'resposta', 'mensagem' => $solucoes[$tipo], 'quando' => $atualizado->copy()->subMinutes(10)];
                $historico[] = ['tipo' => 'status', 'mensagem' => 'Status alterado para Resolvido.', 'quando' => $atualizado];
            }

            foreach ($historico as $h) {
                DB::table('chamado_historicos')->insert([
                    'chamado_id' => $id,
                    'user_id'    => $tecnicoId,
                    'tipo'       => $h['tipo'],
                    'mensagem'   => $h['mensagem'],
                    'created_at' => $h['quando'],
                    'updated_at' => $h['quando'],
                ]);
            }
        }
    }
}