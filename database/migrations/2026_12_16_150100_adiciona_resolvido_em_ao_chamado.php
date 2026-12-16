<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Guarda quando o chamado foi resolvido, para medir prazo e tempo de atendimento.
 * Os chamados já resolvidos recebem a data do último "Status alterado para Resolvido."
 * do histórico (ou o updated_at, se não houver).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->timestamp('resolvido_em')->nullable()->after('status');
        });

        // Preenche os já resolvidos: só no MySQL (nos testes o banco começa vazio)
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("
            UPDATE chamados c
            SET c.resolvido_em = COALESCE(
                (SELECT MAX(h.created_at)
                   FROM chamado_historicos h
                  WHERE h.chamado_id = c.id
                    AND h.tipo = 'status'
                    AND h.mensagem = 'Status alterado para Resolvido.'),
                c.updated_at
            ),
            c.updated_at = c.updated_at
            WHERE c.status = 'resolvido'
        ");
    }

    public function down(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->dropColumn('resolvido_em');
        });
    }
};
