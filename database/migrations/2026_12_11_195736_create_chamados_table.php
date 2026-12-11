<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chamados', function (Blueprint $table) {
            $table->id();
            $table->string('protocolo')->unique();
            $table->string('nome');
            $table->string('setor');
            $table->string('telefone');
            $table->string('local');
            $table->string('tipo');
            $table->text('descricao');
            $table->enum('urgencia', ['baixa', 'media', 'alta'])->default('media');
            $table->enum('status', ['aberto', 'em_atendimento', 'resolvido'])->default('aberto');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chamados');
    }
};
