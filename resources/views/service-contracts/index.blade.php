@extends('layouts.app', ['title' => 'Contratos de serviço'])

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">Prestação de serviços · PJ/autônomo</div>
            <h1>Contratos de serviço</h1>
            <p class="page-lead">Modelo com cláusulas claras, preview e PDF.
                <span class="info">
                    <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o modelo de contrato">i</button>
                    <span class="popover" hidden>{{ $warning }} Não é contrato de locação nem proposta comercial.</span>
                </span>
            </p>
        </div>
        <div class="head-actions">
            <a href="{{ route('service-contracts.create') }}" class="btn">Novo contrato de serviço</a>
        </div>
    </div>

    <form method="GET" action="{{ route('service-contracts.index') }}" class="toolbar-bar mb-4" role="search">
        <div class="toolbar-group">
            <input type="search" name="q" value="{{ $search }}" class="input toolbar-search"
                   placeholder="Buscar por contratante, contratado ou objeto…" aria-label="Buscar contratos de serviço">
            <button type="submit" class="btn btn-sec">Buscar</button>
        </div>
    </form>

    <section class="card" aria-label="Lista de contratos de serviço">
        @if ($contracts->isEmpty())
            <div class="empty-state">
                <p>{{ $search !== '' ? 'Nenhum contrato encontrado para esta busca.' : 'Nenhum contrato de serviço gerado ainda.' }}</p>
                <a href="{{ route('service-contracts.create') }}" class="btn">Gerar o primeiro contrato</a>
            </div>
        @else
            @foreach ($contracts as $contract)
                <div class="resumo-linha" style="padding: 12px 16px;">
                    <span>
                        <a href="{{ route('service-contracts.show', $contract) }}">
                            <strong>{{ $contract->contractor_name }}</strong> × {{ $contract->provider_name }}
                        </a>
                        <br>
                        <span class="muted">{{ \Illuminate\Support\Str::limit($contract->object, 90) }} · {{ $contract->paymentModeLabel() }}</span>
                    </span>
                    <b class="tnum">{{ $contract->formattedAmount() }}</b>
                </div>
            @endforeach
        @endif
    </section>

    @if ($contracts->hasPages())
        <div class="mt-4">{{ $contracts->links() }}</div>
    @endif
@endsection
