@extends('layouts.app', ['title' => 'Imóveis'])

@section('content')
    @php
        $monthShort = mb_strtolower($month->locale('pt_BR')->translatedFormat('M'));
        $monthFull = mb_strtolower($month->locale('pt_BR')->translatedFormat('F'));
    @endphp

    <div class="page-head">
        <div>
            <div class="eyebrow">Carteira · {{ $cards->count() }} {{ $cards->count() === 1 ? 'imóvel' : 'imóveis' }}</div>
            <h1>Seus imóveis, um fluxo cada</h1>
            <p class="page-lead">Valor, inquilino, situação de {{ $monthFull }} e o lucro real do mês.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('properties.create') }}" class="btn">Cadastrar imóvel</a>
        </div>
    </div>

    <div x-data="{ query: '', filter: 'todos' }">
        <div class="row mb-4">
            <input type="search" class="input" style="max-width:340px;" x-model="query" placeholder="Buscar por imóvel, inquilino ou bairro…" aria-label="Buscar imóveis">
            <div class="chips" role="group" aria-label="Filtrar imóveis">
                <button type="button" class="chip" :class="{ 'ativo': filter === 'todos' }" :aria-pressed="String(filter === 'todos')" @click="filter = 'todos'">Todos</button>
                <button type="button" class="chip" :class="{ 'ativo': filter === 'alugados' }" :aria-pressed="String(filter === 'alugados')" @click="filter = 'alugados'">Alugados</button>
                <button type="button" class="chip" :class="{ 'ativo': filter === 'vagos' }" :aria-pressed="String(filter === 'vagos')" @click="filter = 'vagos'">Vagos</button>
            </div>
        </div>

        @if ($cards->isEmpty())
            <div class="card empty-state">
                <p>Nenhum imóvel cadastrado ainda. Cadastre o primeiro para iniciar o fluxo mensal.</p>
                <a href="{{ route('properties.create') }}" class="btn">Cadastrar imóvel</a>
            </div>
        @else
            <div class="grid-2">
                @foreach ($cards as $card)
                    @php
                        $property = $card['property'];
                        $active = $card['active_contract'];
                        $latest = $card['latest_contract'];
                        $comp = $card['month_comp'];
                        $visual = $card['month_visual'];
                        $searchBlob = mb_strtolower(implode(' ', array_filter([
                            $property->nickname,
                            $property->neighborhood,
                            $property->address,
                            $property->city,
                            $active?->tenant_name,
                        ])));
                        $segClass = 'aberto';
                        if ($comp && $comp->isPaid()) {
                            $segClass = 'recebido';
                        } elseif ($comp && $comp->status($today) === \App\Models\Competency::STATUS_LATE) {
                            $segClass = 'atrasado';
                        }
                    @endphp
                    <article class="card imovel-card"
                             x-show="(filter === 'todos' || (filter === 'alugados' && {{ $card['is_rented'] ? 'true' : 'false' }}) || (filter === 'vagos' && {{ ! $card['is_rented'] ? 'true' : 'false' }})) && (!query.trim() || @js($searchBlob).includes(query.trim().toLowerCase()))">
                        <div class="imovel-top">
                            <div>
                                <h3>{{ $property->nickname }}</h3>
                                <div class="im-tipo">
                                    {{ $property->type ?: 'Imóvel' }}
                                    @if ($property->neighborhood) · {{ $property->neighborhood }} @endif
                                    · {{ $property->city }}/{{ $property->state }}
                                </div>
                            </div>
                            @if ($visual)
                                <span class="pill {{ $visual['pill_class'] }}">{{ $visual['label'] }}</span>
                            @elseif (! $active)
                                <span class="pill p-aberto">VAGO</span>
                            @endif
                        </div>

                        <div class="imovel-valor">
                            @if ($active)
                                <div class="v tnum">R$ {{ number_format($active->monthly_rent_cents / 100, 2, ',', '.') }} <small>/ mês</small></div>
                                <div class="s">
                                    {{ $active->tenant_name }} · vence dia {{ str_pad((string) $active->due_day, 2, '0', STR_PAD_LEFT) }}
                                    · R$ {{ number_format($card['year_received_cents'] / 100, 2, ',', '.') }} recebidos em {{ $month->year }}
                                </div>
                            @else
                                <div class="v muted" style="font-size:16px;">Sem contrato ativo</div>
                                <div class="s">{{ $property->address }}</div>
                            @endif
                        </div>

                        <div class="imovel-fluxo">
                            <div class="rio" role="img" aria-label="Fluxo de {{ $monthFull }} deste imóvel">
                                <div class="rio-seg {{ $segClass }}" style="width:100%;"></div>
                            </div>
                            <div class="rio-legenda">
                                <span>Recebido {{ $monthShort }}: <b class="tnum">R$ {{ number_format($card['month_received_cents'] / 100, 2, ',', '.') }}</b></span>
                                <span>Despesas {{ $monthShort }}: <b class="tnum">R$ {{ number_format($card['month_expenses_cents'] / 100, 2, ',', '.') }}</b></span>
                                <span>Lucro real: <b class="tnum">{{ $card['month_profit_cents'] < 0 ? '-R$ ' . number_format(abs($card['month_profit_cents']) / 100, 2, ',', '.') : 'R$ ' . number_format($card['month_profit_cents'] / 100, 2, ',', '.') }}</b></span>
                            </div>
                        </div>

                        <div class="imovel-foot">
                            @if ($active)
                                <a class="btn btn-sec btn-sm" href="{{ route('contracts.show', $active) }}">Contrato e reajuste</a>
                                <div class="row-menu"
                                     x-data="rowMenu()"
                                     @click.outside="close()"
                                     @keydown.escape.window="if (open) close()">
                                    <button type="button"
                                            class="row-menu-btn"
                                            aria-haspopup="menu"
                                            :aria-expanded="String(open)"
                                            aria-label="Mais ações para {{ $property->nickname }}"
                                            @click="toggle()">···</button>
                                    <div class="row-menu-pop" x-show="open" x-cloak role="menu">
                                        <a class="row-menu-item" role="menuitem" href="{{ route('portal.show', $active) }}">Portal do inquilino</a>
                                        @if ($comp && $comp->receipt)
                                            <a class="row-menu-item" role="menuitem" href="{{ route('receipts.show', $comp->receipt) }}">Recibo {{ $comp->receipt->number }}</a>
                                        @endif
                                        <a class="row-menu-item" role="menuitem" href="{{ route('properties.edit', $property) }}">Editar imóvel</a>
                                    </div>
                                </div>
                            @else
                                <a class="btn btn-sm" href="{{ route('contracts.create', $property) }}">Criar contrato</a>
                                <div class="row-menu"
                                     x-data="rowMenu()"
                                     @click.outside="close()"
                                     @keydown.escape.window="if (open) close()">
                                    <button type="button"
                                            class="row-menu-btn"
                                            aria-haspopup="menu"
                                            :aria-expanded="String(open)"
                                            aria-label="Mais ações para {{ $property->nickname }}"
                                            @click="toggle()">···</button>
                                    <div class="row-menu-pop" x-show="open" x-cloak role="menu">
                                        <a class="row-menu-item" role="menuitem" href="{{ route('properties.edit', $property) }}">Editar imóvel</a>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
