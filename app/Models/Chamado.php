<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Chamado extends Model
{
    /** Prazo de atendimento por urgência, em horas corridas. */
    public const PRAZO_HORAS = [
        'alta'  => 4,
        'media' => 24,
        'baixa' => 72,
    ];

    protected $fillable = [
        'user_id',
        'tecnico_id',
        'equipamento_id',
        'protocolo',
        'nome',
        'setor',
        'telefone',
        'local',
        'tipo',
        'descricao',
        'urgencia',
        'status',
        'resolvido_em',
    ];

    protected function casts(): array
    {
        return [
            'resolvido_em' => 'datetime',
        ];
    }

    public function historicos()
    {
        return $this->hasMany(ChamadoHistorico::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function anexos()
    {
        return $this->hasMany(ChamadoAnexo::class)->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tecnico()
    {
        return $this->belongsTo(User::class, 'tecnico_id');
    }

    public function equipamento()
    {
        return $this->belongsTo(Equipamento::class);
    }

    /** Até quando o chamado deveria ser resolvido. */
    public function prazo(): Carbon
    {
        return $this->created_at->copy()->addHours(self::PRAZO_HORAS[$this->urgencia] ?? 24);
    }

    /** Ainda não resolvido e com o prazo vencido. */
    public function atrasado(): bool
    {
        return $this->status !== 'resolvido' && now()->greaterThan($this->prazo());
    }

    /** Resolvido dentro do prazo? (null enquanto não for resolvido) */
    public function resolvidoNoPrazo(): ?bool
    {
        return $this->resolvido_em ? $this->resolvido_em->lessThanOrEqualTo($this->prazo()) : null;
    }

    /** Minutos entre a abertura e a resolução. */
    public function minutosAteResolver(): ?int
    {
        return $this->resolvido_em ? (int) $this->created_at->diffInMinutes($this->resolvido_em) : null;
    }

    /** Texto curto da situação do prazo: "Atrasado há 3h", "Vence em 40min", "No prazo"... */
    public function situacaoPrazo(): array
    {
        if ($this->status === 'resolvido') {
            return $this->resolvidoNoPrazo()
                ? ['classe' => 'prazo-ok', 'texto' => 'Resolvido no prazo']
                : ['classe' => 'prazo-fora', 'texto' => 'Resolvido fora do prazo'];
        }

        $minutos = (int) now()->diffInMinutes($this->prazo(), false);

        return $minutos < 0
            ? ['classe' => 'prazo-atrasado', 'texto' => 'Atrasado há ' . self::duracao(-$minutos)]
            : ['classe' => $minutos <= 60 ? 'prazo-alerta' : 'prazo-ok', 'texto' => 'Vence em ' . self::duracao($minutos)];
    }

    /** 75 -> "1h 15min"; 3000 -> "2d 2h". */
    public static function duracao(?float $minutos): string
    {
        if ($minutos === null) {
            return '—';
        }

        $minutos = (int) round($minutos);
        $dias = intdiv($minutos, 1440);
        $horas = intdiv($minutos % 1440, 60);
        $min = $minutos % 60;

        return match (true) {
            $dias > 0  => $dias . 'd' . ($horas ? " {$horas}h" : ''),
            $horas > 0 => $horas . 'h' . ($min ? " {$min}min" : ''),
            default    => $min . 'min',
        };
    }

    /** Não resolvidos com o prazo vencido (para filtrar no banco). */
    public function scopeAtrasados(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', 'resolvido')
            ->whereRaw(
                "TIMESTAMPADD(HOUR, CASE urgencia WHEN 'alta' THEN ? WHEN 'media' THEN ? ELSE ? END, created_at) < ?",
                [...array_values(self::PRAZO_HORAS), now()->toDateTimeString()]
            );
    }
}
