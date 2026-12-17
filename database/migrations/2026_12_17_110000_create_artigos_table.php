<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Base de conhecimento: artigos curtos que o servidor consulta antes de abrir chamado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artigos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 150);
            $table->string('tipo', 20)->nullable(); // tipo de problema do chamado; null = geral
            $table->string('palavras_chave', 255)->nullable(); // ajudam a sugerir o artigo
            $table->text('conteudo');
            $table->boolean('publicado')->default(true); // false = rascunho, só a TI vê
            $table->unsignedInteger('visualizacoes')->default(0);
            $table->unsignedInteger('util_sim')->default(0); // "Isso resolveu?" sim
            $table->unsignedInteger('util_nao')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Alguns artigos para começar (a TI pode editar ou apagar)
        $agora = now();
        $artigos = [
            ['Impressora não imprime ou o documento fica parado na fila', 'impressora',
                'impressora, imprimir, imprime, fila, travada, papel, atolado, toner, offline',
                "Antes de abrir um chamado, tente estes passos:\n\n"
                . "1. Confira se a impressora está ligada e sem luz de erro piscando.\n"
                . "2. Veja se tem papel na bandeja e se não há folha presa (abra a tampa com cuidado).\n"
                . "3. No computador, abra Iniciar > Configurações > Impressoras, clique na impressora e em \"Abrir fila\". Cancele os documentos parados e mande imprimir de novo.\n"
                . "4. Desligue a impressora, espere 30 segundos e ligue novamente.\n"
                . "5. Se aparecer \"offline\", confira se o cabo de rede ou USB está bem encaixado.\n\n"
                . "Se a impressão sair falhada, com manchas ou clara demais, provavelmente é o toner: abra um chamado informando o nº de patrimônio da impressora."],
            ['Computador lento ou travando', 'computador',
                'lento, devagar, travando, travou, congelou, demora, pesado, não responde',
                "Algumas coisas resolvem a maior parte dos casos:\n\n"
                . "1. Reinicie o computador (Iniciar > Desligar > Reiniciar). Só desligar a tela não conta.\n"
                . "2. Feche programas e abas do navegador que não está usando.\n"
                . "3. Se um programa parou de responder, aperte Ctrl + Shift + Esc, selecione o programa e clique em \"Finalizar tarefa\".\n"
                . "4. Não desligue o computador durante atualizações do Windows: espere terminar.\n\n"
                . "Se continuar lento depois de reiniciar, abra um chamado dizendo desde quando acontece e em quais programas."],
            ['Sem internet ou rede no computador', 'internet',
                'internet, rede, conexão, conectar, wifi, wi-fi, cabo, offline, sem acesso, site não abre',
                "Antes de abrir um chamado:\n\n"
                . "1. Veja se os colegas do setor também estão sem internet. Se todos estiverem, é um problema da rede: abra um chamado só, informando o setor.\n"
                . "2. Confira se o cabo de rede está encaixado no computador e na tomada de rede (deve ter uma luz acesa perto do encaixe).\n"
                . "3. No Wi-Fi, desconecte e conecte de novo na rede da prefeitura.\n"
                . "4. Reinicie o computador.\n"
                . "5. Se só um site não abre, teste outro site para saber se é a internet ou apenas aquele endereço."],
            ['Esqueci a senha ou meu acesso foi bloqueado', 'sistema',
                'senha, esqueci, login, acesso, bloqueado, bloqueio, usuário, entrar, expirou',
                "Para sua segurança, a TI não pede sua senha por telefone nem por e-mail.\n\n"
                . "1. Confira se o Caps Lock não está ligado e se está digitando o usuário certo.\n"
                . "2. Depois de várias tentativas erradas o acesso pode ser bloqueado por alguns minutos: espere 15 minutos antes de tentar de novo.\n"
                . "3. Se ainda assim não conseguir, abra um chamado do tipo \"Sistema\" informando o nome do sistema e seu usuário (nunca a senha).\n\n"
                . "Quando a senha for redefinida, o sistema vai pedir que você crie uma nova no próximo acesso."],
            ['E-mail não envia ou não recebe mensagens', 'email',
                'email, e-mail, enviar, receber, caixa cheia, outlook, anexo, mensagem, webmail',
                "Verifique:\n\n"
                . "1. Se a caixa de entrada não está cheia: apague mensagens antigas com anexos grandes e esvazie a lixeira.\n"
                . "2. Se o anexo não passa do limite (normalmente 25 MB). Para arquivos maiores, use uma pasta compartilhada.\n"
                . "3. Se o endereço do destinatário está escrito certo.\n"
                . "4. Se as mensagens não foram para a pasta Spam ou Lixo eletrônico.\n"
                . "5. Feche e abra o programa de e-mail, ou teste pelo webmail.\n\n"
                . "Se o problema continuar, abra um chamado com a mensagem de erro que aparece (um print ajuda muito)."],
            ['Como abrir um chamado que é resolvido mais rápido', null,
                'chamado, abrir, protocolo, foto, print, urgência, como funciona',
                "Um chamado bem descrito evita idas e vindas:\n\n"
                . "- Diga o que aconteceu, desde quando e o que você já tentou.\n"
                . "- Copie a mensagem de erro ou anexe um print da tela.\n"
                . "- Informe o nº de patrimônio do equipamento (etiqueta colada nele).\n"
                . "- Escolha a urgência com sinceridade: \"Alta\" é para quando o trabalho está parado.\n\n"
                . "Guarde o protocolo: com ele você acompanha o chamado em \"Meus chamados\"."],
        ];

        DB::table('artigos')->insert(array_map(fn ($a) => [
            'titulo'         => $a[0],
            'tipo'           => $a[1],
            'palavras_chave' => $a[2],
            'conteudo'       => $a[3],
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ], $artigos));
    }

    public function down(): void
    {
        Schema::dropIfExists('artigos');
    }
};
