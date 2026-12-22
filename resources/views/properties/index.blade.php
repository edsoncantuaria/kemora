@extends('layouts.app', ['title' => __('Imóveis')])

@section('content')
    @php
        $brl = fn (int $cents): string => ($cents < 0 ? '-' : '').'R$ '.number_format(abs($cents) / 100, 2, ',', '.');
        $monthName = $month->locale(app()->getLocale())->translatedFormat('F');
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('Imóveis') }}</h1>
            <p>{{ __('Contrato, situação e lucro real de :month.', ['month' => $monthName]) }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('properties.create') }}" class="btn"><x-icon name="plus" :size="16" />{{ __('Cadastrar imóvel') }}</a>
        </div>
    </div>

    <div x-data="{ query: '', filter: 'all' }" class="stack-sm">
        <div class="toolbar">
            <input type="text" class="input" x-model="query" placeholder="{{ __('Imóvel, inquilino ou bairro…') }}" aria-label="{{ __('Buscar imóveis') }}">
            <div class="segmented" role="group" aria-label="{{ __('Filtrar imóveis') }}">
                <button type="button" class="seg" :aria-pressed="String(filter === 'all')" @click="filter = 'all'">{{ __('Todos') }}</button>
                <button type="button" class="seg" :aria-pressed="String(filter === 'rented')" @click="filter = 'rented'">{{ __('Alugados') }}</button>
                <button type="button" class="seg" :aria-pressed="String(filter === 'vacant')" @click="filter = 'vacant'">{{ __('Vagos') }}</button>
            </div>
        </div>

        @if ($cards->isEmpty())
            <div class="sheet empty">
                <x-icon name="building-2" :size="34" />
                <b>{{ __('Nenhum imóvel cadastrado') }}</b>
                <p>{{ __('Cadastre o primeiro imóvel para acompanhar o mês.') }}</p>
                <a href="{{ route('properties.create') }}" class="btn">{{ __('Cadastrar imóvel') }}</a>
            </div>
        @else
            <div class="cards">
                @foreach ($cards as $card)
                    @php
                        $property = $card['property'];
                        $active = $card['active_contract'];
                        $comp = $card['month_comp'];
                        $visual = $card['month_visual'];
                        $blob = mb_strtolower(implode(' ', array_filter([$property->nickname, $property->neighborhood, $property->address, $property->city, $active?->tenant_name])));
                        $tone = ! $visual ? '' : match ($visual['key']) { 'recebido', 'atraso-pago' => 'is-paid', 'atrasado' => 'is-late', 'parcial' => 'is-partial', default => 'is-due' };
                        $group = $card['is_rented'] ? 'rented' : 'vacant';
                    @endphp
                    <article class="sheet unit {{ $tone }}" x-show="(filter === 'all' || filter === '{{ $group }}') && (!query.trim() || @js($blob).includes(query.trim().toLowerCase()))">
                        <div class="unit-body">
                            <div class="row-between">
                                <div class="row">
                                    <x-thumb :property="$property" large />
                                    <div>
                                        <h3>{{ $property->nickname }}</h3>
                                        <div class="small muted">{{ __($property->type ?: 'Imóvel') }} · {{ $property->city }}/{{ $property->state }}</div>
                                    </div>
                                </div>
                            </div>
                            @if ($active)
                                <div class="row-between">
                                    <span><b class="money">{{ $brl((int) $active->monthly_rent_cents) }}</b> <span class="small muted">{{ __('por mês') }}</span></span>
                                    @if ($visual)<x-status :key="$visual['key']" />@else<x-status key="ativo" />@endif
                                </div>
                                <div class="small muted">{{ $active->tenant_name }} · {{ __('vence dia :day', ['day' => str_pad((string) $active->due_day, 2, '0', STR_PAD_LEFT)]) }} · {{ __(':amount recebidos em :year', ['amount' => $brl($card['year_received_cents']), 'year' => $month->year]) }}</div>
                            @else
                                <div class="row-between"><span class="muted">{{ $property->address }}</span><x-status key="vago" /></div>
                            @endif
                            <div class="profit">
                                <span>{{ __('Recebido') }}<b class="money">{{ $brl($card['month_received_cents']) }}</b></span>
                                <span>{{ __('Despesas') }}<b class="money">{{ $brl($card['month_expenses_cents']) }}</b></span>
                                <span>{{ __('Lucro real') }}<b class="money">{{ $brl($card['month_profit_cents']) }}</b></span>
                            </div>
                        </div>
                        <div class="unit-foot">
                            @if ($active)
                                <a class="btn btn-sm" href="{{ route('contracts.show', $active) }}">{{ __('Abrir contrato') }}</a>
                            @else
                                <a class="btn btn-sm" href="{{ route('contracts.create', $property) }}">{{ __('Criar contrato') }}</a>
                            @endif
                            <x-menu :label="__('Mais ações para :name', ['name' => $property->nickname])">
                                @if ($active)
                                    <a class="menu-item" href="{{ route('portal.show', $active) }}"><x-icon name="external-link" :size="16" />{{ __('Portal do inquilino') }}</a>
                                @endif
                                @if ($comp && $comp->receipt)
                                    <a class="menu-item" href="{{ route('receipts.show', $comp->receipt) }}"><x-icon name="receipt-text" :size="16" />{{ __('Recibo :number', ['number' => $comp->receipt->number]) }}</a>
                                @endif
                                <a class="menu-item" href="{{ route('properties.edit', $property) }}"><x-icon name="pencil" :size="16" />{{ __('Editar imóvel') }}</a>
                            </x-menu>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
