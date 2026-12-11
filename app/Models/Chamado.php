<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chamado extends Model
{
    protected $fillable = [
        'protocolo',
        'nome',
        'setor',
        'telefone',
        'local',
        'tipo',
        'descricao',
        'urgencia',
        'status',
    ];
}