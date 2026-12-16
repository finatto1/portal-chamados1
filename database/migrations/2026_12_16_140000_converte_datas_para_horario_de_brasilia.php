<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Até aqui o app rodava em UTC, então as datas foram gravadas 3 horas à frente
 * do horário de Brasília. Com config('app.timezone') = America/Sao_Paulo, as
 * datas já existentes são trazidas para o horário local.
 * O Brasil não tem horário de verão desde 2019, então a diferença é sempre de 3 horas.
 */
return new class extends Migration
{
    private const COLUNAS = [
        'chamados'           => ['created_at', 'updated_at'],
        'chamado_historicos' => ['created_at', 'updated_at'],
        'users'              => ['created_at', 'updated_at', 'email_verified_at'],
    ];

    public function up(): void
    {
        $this->deslocar('-');
    }

    public function down(): void
    {
        $this->deslocar('+');
    }

    private function deslocar(string $sinal): void
    {
        // Conversão de dados existentes: só no MySQL (nos testes o banco começa vazio)
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach (self::COLUNAS as $tabela => $colunas) {
            // Valores NULL continuam NULL
            $sets = collect($colunas)
                ->map(fn ($coluna) => "`{$coluna}` = `{$coluna}` {$sinal} INTERVAL 3 HOUR")
                ->join(', ');

            DB::statement("UPDATE `{$tabela}` SET {$sets}");
        }
    }
};
