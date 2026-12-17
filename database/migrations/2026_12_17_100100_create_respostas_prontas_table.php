<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Textos padrão que a TI insere na resposta ao servidor.
 * Aceitam {nome}, {protocolo}, {local} e {tecnico}, trocados na hora de inserir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respostas_prontas', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 100);
            $table->text('texto');
            $table->string('tipo', 20)->nullable(); // tipo de problema em que aparece primeiro; null = geral
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Alguns modelos para começar (a TI pode editar ou apagar)
        $agora = now();
        $modelos = [
            ['Técnico a caminho', null,
                'Olá, {nome}. Recebemos o chamado {protocolo} e um técnico está indo até {local} para verificar o problema.'],
            ['Problema resolvido', null,
                'Olá, {nome}. O problema do chamado {protocolo} foi resolvido. Se voltar a acontecer, abra um novo chamado e informe este protocolo.'],
            ['Reiniciar o computador', 'computador',
                'Olá, {nome}. Pedimos que reinicie o computador (Iniciar > Desligar > Reiniciar) e teste novamente. Se o problema continuar, avise a equipe de TI.'],
            ['Toner trocado', 'impressora',
                'Olá, {nome}. Fizemos a troca do toner e a limpeza da impressora. Ela já está imprimindo normalmente.'],
            ['Rede normalizada', 'internet',
                'Olá, {nome}. Identificamos uma instabilidade na rede do seu setor. O equipamento foi reiniciado e a conexão já está normal.'],
            ['Senha redefinida', 'sistema',
                'Olá, {nome}. Sua senha foi redefinida. No próximo acesso, o sistema vai pedir que você crie uma nova senha.'],
        ];

        DB::table('respostas_prontas')->insert(array_map(fn ($m) => [
            'titulo'     => $m[0],
            'tipo'       => $m[1],
            'texto'      => $m[2],
            'created_at' => $agora,
            'updated_at' => $agora,
        ], $modelos));
    }

    public function down(): void
    {
        Schema::dropIfExists('respostas_prontas');
    }
};
