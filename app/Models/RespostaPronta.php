<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RespostaPronta extends Model
{
    protected $table = 'respostas_prontas';

    /** Campos que podem aparecer no texto e são trocados ao inserir na resposta. */
    public const VARIAVEIS = [
        '{nome}'      => 'nome do servidor',
        '{protocolo}' => 'número do protocolo',
        '{local}'     => 'local/sala do chamado',
        '{tecnico}'   => 'seu nome',
    ];

    protected $fillable = [
        'titulo',
        'texto',
        'tipo',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
