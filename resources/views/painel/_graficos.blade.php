{{-- Gráficos do painel da TI: seguem os mesmos filtros da tabela --}}
@php
    $dias = $graficos['porDia'];
    $maxDia = collect($dias)->max('total') ?? 0;
    $totalPeriodo = collect($dias)->sum('total');

    // Eixo Y com números inteiros "redondos" (até 5 marcas)
    $passo = max(1, (int) ceil($maxDia / 4));
    $teto = max($passo, $passo * (int) ceil($maxDia / $passo));
    $marcas = range($teto, 0, -$passo);

    // Rótulo do eixo X a cada N dias, contando a partir do último dia, para não encavalar
    $cadaN = max(1, (int) ceil(count($dias) / 10));
    $pico = $maxDia > 0 ? collect($dias)->search(fn ($d) => $d['total'] === $maxDia) : null;

    $barras = [
        ['titulo' => 'Por tipo de problema', 'dados' => $graficos['porTipo']],
        ['titulo' => 'Por responsável', 'dados' => $graficos['porResponsavel']],
    ];
@endphp

<section class="graficos" aria-label="Gráficos dos chamados">
    <figure class="grafico grafico-largo">
        <figcaption>
            <strong>Chamados abertos por dia</strong>
            <span>
                {{ $totalPeriodo }} {{ $totalPeriodo === 1 ? 'chamado' : 'chamados' }} de {{ $graficos['porDiaPeriodo'] }}
                @if ($graficos['porDiaCortado']) · mostrando os últimos 60 dias do período @endif
            </span>
        </figcaption>

        @if ($totalPeriodo === 0)
            <p class="grafico-vazio">Nenhum chamado aberto neste período.</p>
        @else
            <div class="colunas" style="--teto: {{ $teto }}">
                <div class="eixo-y" aria-hidden="true">
                    @foreach ($marcas as $marca)
                        <span style="--v: {{ $marca }}">{{ $marca }}</span>
                    @endforeach
                </div>

                <div class="area-colunas">
                    @foreach ($marcas as $marca)
                        <span class="grade" style="--v: {{ $marca }}" aria-hidden="true"></span>
                    @endforeach

                    @foreach ($dias as $i => $dia)
                        <div class="coluna" tabindex="0"
                             data-dica="{{ $dia['curta'] }} · {{ $dia['total'] }} {{ $dia['total'] === 1 ? 'chamado' : 'chamados' }}"
                             aria-label="{{ $dia['curta'] }}: {{ $dia['total'] }}">
                            <span class="barra" style="--v: {{ $dia['total'] }}">
                                @if ($i === $pico)<b>{{ $dia['total'] }}</b>@endif
                            </span>
                            @php $doFim = count($dias) - 1 - $i; @endphp
                            <small @class([
                                'oculto' => $doFim % $cadaN !== 0,
                                'oculto-estreito' => $doFim % ($cadaN * 2) !== 0,
                            ])>{{ $dia['curta'] }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <details class="tabela-grafico">
            <summary>Ver como tabela</summary>
            <table>
                <thead><tr><th>Dia</th><th>Chamados</th></tr></thead>
                <tbody>
                    @foreach ($dias as $dia)
                        <tr><td>{{ $dia['curta'] }}</td><td>{{ $dia['total'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </details>
    </figure>

    @foreach ($barras as $grafico)
        @php $maxBarra = max(1, collect($grafico['dados'])->max('total') ?? 0); @endphp

        {{-- Começa fechado; o usuário clica no título para abrir --}}
        <details class="grafico grafico-recolhivel">
            <summary>
                <span>
                    <strong>{{ $grafico['titulo'] }}</strong>
                    <span>Chamados que aparecem na lista abaixo</span>
                </span>
            </summary>

            @if (collect($grafico['dados'])->sum('total') === 0)
                <p class="grafico-vazio">Nenhum chamado com estes filtros.</p>
            @else
                <ul class="barras">
                    @foreach ($grafico['dados'] as $linha)
                        <li tabindex="0" data-dica="{{ $linha['rotulo'] }} · {{ $linha['total'] }}">
                            <span class="barras-rotulo">{{ $linha['rotulo'] }}</span>
                            <span class="barras-trilho">
                                <span class="barras-area">
                                    <span class="barras-barra" style="width: {{ $linha['total'] / $maxBarra * 100 }}%"></span>
                                </span>
                                <b>{{ $linha['total'] }}</b>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </details>
    @endforeach

    {{-- Tempo médio de resolução por urgência, como % do prazo de cada uma (100% = no limite) --}}
    @php
        $tempos = collect($indicadores['porUrgencia'])->map(fn ($t) => $t + [
            'pct' => $t['media'] === null ? null : (int) round($t['media'] / $t['prazo'] * 100),
        ]);
        $escala = max(100, $tempos->max('pct') ?? 0) * 1.1;
    @endphp

    <details class="grafico grafico-recolhivel grafico-largo">
        <summary>
            <span>
                <strong>Tempo médio de resolução por urgência</strong>
                <span>Quanto do prazo foi usado, em média, nos chamados resolvidos da lista</span>
            </span>
        </summary>

        @if ($indicadores['qtdResolvidos'] === 0)
            <p class="grafico-vazio">Nenhum chamado resolvido com estes filtros.</p>
        @else
            <ul class="barras barras-tempo" style="--prazo: {{ 100 / $escala * 100 }}%">
                @foreach ($tempos as $t)
                    <li tabindex="0" data-dica="{{ $t['rotulo'] }} · média {{ $t['texto'] }} de {{ \App\Models\Chamado::duracao($t['prazo']) }} · {{ $t['qtd'] }} resolvidos">
                        <span class="barras-rotulo">{{ $t['rotulo'] }} <small>({{ $t['qtd'] }})</small></span>
                        <span class="barras-trilho">
                            <span class="barras-area">
                                <span class="barras-barra" style="width: {{ ($t['pct'] ?? 0) / $escala * 100 }}%"></span>
                                <span class="marca-prazo" aria-hidden="true"></span>
                            </span>
                            <b>
                                @if ($t['pct'] === null)
                                    sem resolvidos
                                @else
                                    {{ $t['pct'] }}% <small>· {{ $t['texto'] }} de {{ \App\Models\Chamado::duracao($t['prazo']) }}</small>
                                    @if ($t['pct'] > 100)<span class="acima-prazo">acima do prazo</span>@endif
                                @endif
                            </b>
                        </span>
                    </li>
                @endforeach
            </ul>
            <p class="legenda-prazo"><span></span> Linha tracejada = 100% do prazo</p>
        @endif
    </details>
</section>
