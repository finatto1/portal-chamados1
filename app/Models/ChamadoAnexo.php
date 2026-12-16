<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChamadoAnexo extends Model
{
    protected $table = 'chamado_anexos';

    protected $fillable = ['chamado_id', 'user_id', 'caminho', 'nome_original', 'mime', 'tamanho'];

    public function chamado(): BelongsTo
    {
        return $this->belongsTo(Chamado::class);
    }

    /** 2.3 MB, 840 KB... */
    public function tamanhoLegivel(): string
    {
        return $this->tamanho >= 1048576
            ? number_format($this->tamanho / 1048576, 1, ',', '') . ' MB'
            : max(1, round($this->tamanho / 1024)) . ' KB';
    }
}
