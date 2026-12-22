@extends('layouts.app', ['title' => __('Contratos de serviço')])

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('Contratos de serviço') }}</h1>
            <p>{{ __('Prestação de serviços, com cláusulas, preview e PDF. Não é contrato de locação.') }}</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('service-contracts.create') }}" class="btn"><x-icon name="plus" :size="16" />{{ __('Novo contrato de serviço') }}</a>
        </div>
    </div>

    <div class="notice" style="margin-bottom:14px;"><x-icon name="info" /><div>{{ __($warning) }}</div></div>

    <form method="GET" action="{{ route('service-contracts.index') }}" class="toolbar" role="search">
        <input type="text" name="q" value="{{ $search }}" class="input" placeholder="{{ __('Contratante, contratado ou objeto…') }}" aria-label="{{ __('Buscar contratos de serviço') }}">
        <button type="submit" class="btn"><x-icon name="search" :size="15" />{{ __('Buscar') }}</button>
    </form>

    <section class="sheet" aria-label="{{ __('Lista de contratos de serviço') }}" style="margin-top:14px;">
        @if ($contracts->isEmpty())
            <div class="empty">
                <x-icon name="file-text" :size="34" />
                <b>{{ $search !== '' ? __('Nenhum contrato encontrado') : __('Nenhum contrato de serviço ainda') }}</b>
                <a href="{{ route('service-contracts.create') }}" class="btn">{{ __('Gerar contrato') }}</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table table-stack">
                    <thead><tr><th>{{ __('Partes e objeto') }}</th><th>{{ __('Pagamento') }}</th><th class="right">{{ __('Valor') }}</th></tr></thead>
                    <tbody>
                        @foreach ($contracts as $contract)
                            <tr>
                                <td>
                                    <a href="{{ route('service-contracts.show', $contract) }}"><b>{{ $contract->contractor_name }}</b> × {{ $contract->provider_name }}</a>
                                    <div class="small muted">{{ \Illuminate\Support\Str::limit($contract->object, 90) }}</div>
                                </td>
                                <td>{{ __($contract->paymentModeLabel()) }}</td>
                                <td class="right"><span class="money">{{ $contract->formattedAmount() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($contracts->hasPages())
        <nav class="row row-between" aria-label="{{ __('Páginas') }}" style="margin-top:12px;">
            @if ($contracts->previousPageUrl())<a class="btn btn-sm" href="{{ $contracts->previousPageUrl() }}">{{ __('Anteriores') }}</a>@else<span></span>@endif
            @if ($contracts->nextPageUrl())<a class="btn btn-sm" href="{{ $contracts->nextPageUrl() }}">{{ __('Seguintes') }}</a>@endif
        </nav>
    @endif
@endsection
