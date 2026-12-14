@extends('layouts.app', ['title' => 'Contrato de serviço'])

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow">
                <a href="{{ route('service-contracts.index') }}">Contratos de serviço</a> · modelo educacional
            </div>
            <h1>{{ $contract->contractor_name }} × {{ $contract->provider_name }}</h1>
            <p class="page-lead">{{ $contract->formattedAmount() }} · {{ $contract->paymentModeLabel() }}
                @if ($contract->payment_mode !== 'avista')
                    ({{ $contract->installments_count }}x no plano)
                @endif
                · vigência a partir de {{ \Carbon\CarbonImmutable::parse($contract->starts_on)->format('d/m/Y') }}
            </p>
        </div>
        <div class="head-actions">
            <a href="{{ route('service-contracts.pdf', $contract) }}" class="btn">Baixar PDF</a>
            <a href="{{ route('service-contracts.edit', $contract) }}" class="btn btn-sec">Editar</a>
            <button type="button" class="btn btn-sec"
                @click="$dispatch('zelo-confirm', {
                    title: 'Remover contrato?',
                    message: 'O contrato de serviço gerado será removido. PDFs já baixados não são afetados.',
                    confirmLabel: 'Remover',
                    cancelLabel: 'Cancelar',
                    danger: true,
                    action: '{{ route('service-contracts.destroy', $contract) }}',
                    method: 'DELETE',
                    trigger: $el
                })">Remover</button>
        </div>
    </div>

    <section class="card card-pad mb-4" aria-label="Plano de pagamento">
        <div class="card-head"><h2>Plano de pagamento</h2></div>
        @foreach ($contract->paymentSchedule() as $item)
            <div class="resumo-linha">
                <span>{{ $item['label'] }} · vence em {{ $item['due_on']->format('d/m/Y') }}</span>
                <b class="tnum">R$ {{ number_format($item['amount_cents'] / 100, 2, ',', '.') }}</b>
            </div>
        @endforeach
    </section>

    @include('service-contracts._paper')
@endsection
