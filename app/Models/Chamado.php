<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chamado extends Model
{
    protected $fillable = [
        'user_id',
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

    public function historicos()
    {
        return $this->hasMany(ChamadoHistorico::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tecnico()
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }
}