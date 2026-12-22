@extends('layouts.app', ['title' => __('Recibos')])

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('Recibos') }}</h1>
            <p>
                @if ($firstNumber && $lastNumber)
                    {{ __('Sequência de :first a :last. Cancelados continuam listados.', ['first' => $firstNumber, 'last' => $lastNumber]) }}
                @else
                    {{ __('Cada recebimento vira um recibo numerado.') }}
                @endif
            </p>
        </div>
        <div class="head-actions">
            <a href="{{ route('export.csv') }}" class="btn"><x-icon name="file-down" :size="16" />{{ __('Exportar CSV') }}</a>
        </div>
    </div>

    <form method="GET" action="{{ route('receipts.index') }}" class="toolbar row-between" novalidate>
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <input type="text" name="q" value="{{ $search }}" class="input" placeholder="{{ __('Número, imóvel ou inquilino…') }}" aria-label="{{ __('Buscar recibos') }}">
        <nav class="segmented" aria-label="{{ __('Situação') }}">
            @foreach (['todos' => __('Todos'), 'ativos' => __('Ativos'), 'cancelados' => __('Cancelados')] as $key => $label)
                <a class="seg" href="{{ route('receipts.index', ['q' => $search, 'status' => $key, 'ordem' => $order]) }}" @if ($statusFilter === $key) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <span class="spacer"></span>
        <x-combo name="ordem" :value="$order" :label="__('Ordem')" submit :options="[['value' => 'recentes', 'label' => __('Mais recentes')], ['value' => 'antigos', 'label' => __('Mais antigos')]]" />
    </form>

    <section class="sheet" aria-label="{{ __('Lista de recibos') }}" style="margin-top:14px;">
        @if ($receipts->isEmpty())
            <div class="empty">
                <x-icon name="receipt-text" :size="34" />
                <b>{{ __('Nenhum recibo encontrado') }}</b>
                @if ($search !== '' || $statusFilter !== 'todos')
                    <a href="{{ route('receipts.index') }}" class="btn">{{ __('Limpar filtros') }}</a>
                @else
                    <p>{{ __('Registre um recebimento para emitir o primeiro recibo.') }}</p>
                    <a href="{{ route('dashboard') }}" class="btn">{{ __('Ir para o mês') }}</a>
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead>
                        <tr>
                            <th>{{ __('Recibo') }}</th>
                            <th>{{ __('Competência') }}</th>
                            <th>{{ __('Imóvel · inquilino') }}</th>
                            <th class="right">{{ __('Valor') }}</th>
                            <th>{{ __('Situação') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receipts as $receipt)
                            <tr>
                                <td>
                                    <a href="{{ route('receipts.show', $receipt) }}"><b class="tnum">{{ $receipt->number }}</b></a>
                                    <div class="small muted">{{ $receipt->paymentKindLabel() }}</div>
                                </td>
                                <td>
                                    {{ \Carbon\CarbonImmutable::parse($receipt->reference_month)->locale(app()->getLocale())->translatedFormat('M/Y') }}
                                    <div class="small muted tnum">{{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}</div>
                                </td>
                                <td>
                                    <b>{{ $receipt->property_nickname }}</b>
                                    <div class="small muted">{{ $receipt->tenant_name }}</div>
                                </td>
                                <td class="right"><span class="money">{{ $receipt->formattedAmount() }}</span></td>
                                <td><x-status :key="$receipt->isCancelled() ? 'cancelado' : 'ativo'" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($receipts->hasPages())
        <nav class="row row-between" aria-label="{{ __('Páginas') }}" style="margin-top:12px;">
            @if ($receipts->previousPageUrl())
                <a class="btn btn-sm" href="{{ $receipts->previousPageUrl() }}"><x-icon name="chevron-left" :size="14" />{{ __('Anteriores') }}</a>
            @else
                <span></span>
            @endif
            @if ($receipts->nextPageUrl())
                <a class="btn btn-sm" href="{{ $receipts->nextPageUrl() }}">{{ __('Seguintes') }}<x-icon name="chevron-right" :size="14" /></a>
            @endif
        </nav>
    @endif
@endsection
