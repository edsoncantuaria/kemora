@extends('layouts.app', ['title' => 'Recibos'])

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">
                @if ($firstNumber && $lastNumber)
                    Sequência {{ $firstNumber }} → {{ $lastNumber }}
                @else
                    Sequência numérica
                @endif
            </div>
            <h1>Recibos, sem pular número</h1>
            <p class="page-lead">Cada recebimento vira um recibo numerado. Se um for cancelado, ele continua listado — a sequência não pula.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('export.csv') }}" class="btn btn-sec">Exportar CSV</a>
        </div>
    </div>

    <form method="GET" action="{{ route('receipts.index') }}" class="row mb-4">
        <input type="search" name="q" value="{{ $search }}" class="input" style="max-width:340px;" placeholder="Buscar por número, imóvel ou inquilino…" aria-label="Buscar recibos">
        <input type="hidden" name="status" value="{{ $statusFilter }}">

        <div class="chips" role="group" aria-label="Filtrar recibos">
            <a href="{{ route('receipts.index', ['q' => $search, 'status' => 'todos', 'ordem' => $order]) }}"
               class="chip {{ $statusFilter === 'todos' ? 'ativo' : '' }}"
               @if($statusFilter === 'todos') aria-current="true" @endif>Todos</a>
            <a href="{{ route('receipts.index', ['q' => $search, 'status' => 'ativos', 'ordem' => $order]) }}"
               class="chip {{ $statusFilter === 'ativos' ? 'ativo' : '' }}"
               @if($statusFilter === 'ativos') aria-current="true" @endif>Ativos</a>
            <a href="{{ route('receipts.index', ['q' => $search, 'status' => 'cancelados', 'ordem' => $order]) }}"
               class="chip {{ $statusFilter === 'cancelados' ? 'ativo' : '' }}"
               @if($statusFilter === 'cancelados') aria-current="true" @endif>Cancelados</a>
        </div>

        <select name="ordem" class="input" style="max-width:190px;" aria-label="Ordenar recibos">
            <option value="recentes" @selected($order === 'recentes')>Mais recentes</option>
            <option value="antigos" @selected($order === 'antigos')>Mais antigos</option>
        </select>

        <button type="submit" class="btn btn-sec btn-sm">Filtrar</button>
    </form>

    <p class="muted mb-3" style="font-size:13.5px;">
        {{ $receipts->total() }} {{ $receipts->total() === 1 ? 'recibo' : 'recibos' }} · sequência sem pular número
    </p>

    <section class="card" aria-label="Lista de recibos">
        @if ($receipts->isEmpty())
            <div class="card-pad muted">Nenhum recibo encontrado para esse filtro.</div>
        @else
            <div class="tabela-wrap">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Recibo</th>
                            <th>Mês</th>
                            <th>Imóvel · inquilino</th>
                            <th style="text-align:right;">Valor</th>
                            <th>Situação</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receipts as $receipt)
                            @php
                                $cancelled = $receipt->isCancelled();
                                $refShort = mb_strtolower(\Carbon\CarbonImmutable::parse($receipt->reference_month)->locale('pt_BR')->translatedFormat('M/Y'));
                            @endphp
                            <tr>
                                <td style="font-family:var(--font-display);font-weight:700;white-space:nowrap;">
                                    {{ $receipt->number }}
                                    <div class="pill-sub">{{ $receipt->paymentKindLabel() }}</div>
                                </td>
                                <td>
                                    {{ $refShort }}
                                    <div class="pill-sub tnum">{{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}</div>
                                </td>
                                <td>
                                    <b>{{ $receipt->property_nickname }}</b>
                                    <div class="pill-sub">{{ $receipt->tenant_name }}</div>
                                </td>
                                <td class="num">{{ $receipt->formattedAmount() }}</td>
                                <td>
                                    <span class="pill {{ $cancelled ? 'p-cancelado' : 'p-recebido' }}">{{ $cancelled ? '✕ CANCELADO' : '✓ ATIVO' }}</span>
                                </td>
                                <td style="text-align:right;">
                                    <a class="btn btn-sec btn-sm" href="{{ route('receipts.show', $receipt) }}">Abrir</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($receipts->hasPages())
        <div class="mt-4">
            {{ $receipts->links() }}
        </div>
    @endif
@endsection
