<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventário de equipamentos (patrimônio) e ligação do chamado com o equipamento,
 * para saber quais computadores e impressoras dão mais problema.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipamentos', function (Blueprint $table) {
            $table->id();
            $table->string('patrimonio', 30)->unique(); // número da etiqueta
            $table->string('tipo', 20);
            $table->string('descricao', 150);            // marca e modelo
            $table->string('setor', 100)->nullable();
            $table->string('local', 100)->nullable();
            $table->boolean('ativo')->default(true);     // desativado = baixado/fora de uso
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::table('chamados', function (Blueprint $table) {
            $table->foreignId('equipamento_id')
                ->nullable()
                ->after('tecnico_id')
                ->constrained('equipamentos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('equipamento_id');
        });

        Schema::dropIfExists('equipamentos');
    }
};
