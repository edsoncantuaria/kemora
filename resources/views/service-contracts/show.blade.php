@extends('layouts.app', ['title' => __('Contrato de serviço')])

@section('content')
    <div class="page-head">
        <div>
            <a class="crumb" href="{{ route('service-contracts.index') }}"><x-icon name="chevron-left" :size="14" />{{ __('Contratos de serviço') }}</a>
            <h1>{{ $contract->contractor_name }} × {{ $contract->provider_name }}</h1>
            <p>{{ $contract->formattedAmount() }} · {{ __($contract->paymentModeLabel()) }} · {{ __('vigência a partir de :date', ['date' => \Carbon\CarbonImmutable::parse($contract->starts_on)->format('d/m/Y')]) }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('service-contracts.pdf', $contract) }}" class="btn btn-primary"><x-icon name="file-down" :size="16" />{{ __('Baixar PDF') }}</a>
            <a href="{{ route('service-contracts.edit', $contract) }}" class="btn"><x-icon name="pencil" :size="15" />{{ __('Editar') }}</a>
            <button type="button" class="btn btn-danger" @click="$dispatch('kemora-confirm', {
                title: @js(__('Remover contrato?')),
                message: @js(__('O contrato gerado é apagado. PDFs já baixados não mudam.')),
                confirmLabel: @js(__('Remover')),
                danger: true,
                method: 'DELETE',
                action: @js(route('service-contracts.destroy', $contract)),
                trigger: $el
            })">{{ __('Remover') }}</button>
        </div>
    </div>

    <div class="stack">
        <section class="sheet sheet-pad" aria-label="{{ __('Plano de pagamento') }}">
            <div class="sheet-head"><h2>{{ __('Plano de pagamento') }}</h2></div>
            <div class="defs">
                @foreach ($contract->paymentSchedule() as $item)
                    <div class="def"><span>{{ $item['label'] }} · {{ __('vence :date', ['date' => $item['due_on']->format('d/m/Y')]) }}</span><b class="money">R$ {{ number_format($item['amount_cents'] / 100, 2, ',', '.') }}</b></div>
                @endforeach
            </div>
        </section>

        <div class="sheet paper" lang="pt-BR">
            @include('service-contracts._paper')
        </div>
    </div>
@endsection
