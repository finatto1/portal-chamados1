<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Artigo da base de conhecimento. */
class Artigo extends Model
{
    /** Palavras comuns demais para ajudar na busca. */
    private const IGNORAR = [
        'que', 'nao', 'com', 'para', 'por', 'uma', 'dos', 'das', 'nos', 'nas', 'meu', 'minha', 'esta',
        'ele', 'ela', 'mas', 'tem', 'sem', 'sao', 'foi', 'ser', 'ter', 'mais', 'muito', 'quando', 'como', 'aqui',
        'isso', 'este', 'essa', 'esse', 'pela', 'pelo', 'tambem', 'ainda', 'aparece', 'consigo', 'favor',
        'funciona', 'funcionando', 'problema', 'problemas', 'dia', 'hoje', 'quero', 'preciso', 'fica', 'ficou',
    ];

    protected $fillable = ['titulo', 'tipo', 'palavras_chave', 'conteudo', 'publicado', 'user_id'];

    protected $casts = ['publicado' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Começo do texto, para listas e sugestões. */
    public function resumo(int $limite = 140): string
    {
        return Str::limit(preg_replace('/\s+/', ' ', $this->conteudo), $limite);
    }

    /** % de "sim" em "Isso resolveu?", ou null se ninguém respondeu. */
    public function aproveitamento(): ?int
    {
        $total = $this->util_sim + $this->util_nao;

        return $total ? (int) round($this->util_sim * 100 / $total) : null;
    }

    /** Minúsculas e sem acento, para comparar "não" com "nao". */
    public static function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii($texto));
    }

    /** Palavras úteis de um texto (3+ letras, sem as muito comuns). */
    public static function termos(string $texto): array
    {
        $palavras = preg_split('/[^a-z0-9]+/', self::normalizar($texto), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter(
            $palavras,
            fn ($p) => strlen($p) >= 3 && ! in_array($p, self::IGNORAR, true)
        )));
    }

    /**
     * Artigos publicados mais parecidos com o texto, do mais relevante ao menos.
     * Cada palavra vale 3 no título/palavras-chave e 1 no texto; o mesmo tipo de problema soma 2.
     * A base é pequena, então a nota é calculada aqui e não no banco (funciona igual em MySQL e SQLite).
     */
    public static function buscar(string $texto, ?string $tipo = null, ?int $limite = null): Collection
    {
        $termos = self::termos($texto);
        if (! $termos) {
            return new Collection();
        }

        $resultado = self::where('publicado', true)->get()
            ->map(function (Artigo $artigo) use ($termos, $tipo) {
                $titulo = self::normalizar($artigo->titulo . ' ' . $artigo->palavras_chave);
                $conteudo = self::normalizar($artigo->conteudo);

                $nota = 0;
                foreach ($termos as $termo) {
                    $nota += (str_contains($titulo, $termo) ? 3 : 0) + (str_contains($conteudo, $termo) ? 1 : 0);
                }

                if ($nota > 0 && $tipo && $artigo->tipo === $tipo) {
                    $nota += 2;
                }

                $artigo->setAttribute('nota', $nota);

                return $artigo;
            })
            ->filter(fn ($a) => $a->nota > 0)
            ->sortBy([['nota', 'desc'], ['util_sim', 'desc'], ['titulo', 'asc']])
            ->values();

        return $limite ? $resultado->take($limite) : $resultado;
    }
}
