<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipamento extends Model
{
    public const TIPOS = [
        'computador' => 'Computador',
        'notebook'   => 'Notebook',
        'impressora' => 'Impressora',
        'monitor'    => 'Monitor',
        'rede'       => 'Rede (roteador/switch)',
        'telefone'   => 'Telefone',
        'outros'     => 'Outros',
    ];

    protected $fillable = [
        'patrimonio',
        'tipo',
        'descricao',
        'setor',
        'local',
        'ativo',
        'observacoes',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }

    public function chamados()
    {
        return $this->hasMany(Chamado::class);
    }

    public function tipoLegivel(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst($this->tipo);
    }

    /** "PAT-0042 · Impressora HP M402" */
    public function rotulo(): string
    {
        return "{$this->patrimonio} · {$this->descricao}";
    }
}
