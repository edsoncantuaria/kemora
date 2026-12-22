@extends('layouts.app', ['title' => $contract ? __('Editar contrato') : __('Novo contrato')])

@section('content')
    @php
        $isEdit = $contract !== null;
        $index = (string) old('adjustment_index', $contract?->adjustment_index ?? '');
        $indexOptions = [
            ['value' => '', 'label' => __('Nenhum definido')],
            ['value' => 'IPCA', 'label' => 'IPCA (IBGE)'],
            ['value' => 'IGPM', 'label' => 'IGP-M (FGV)'],
            ['value' => 'INPC', 'label' => 'INPC (IBGE)'],
        ];
        $endsOn = old('ends_on', $contract?->ends_on ? \Carbon\CarbonImmutable::parse($contract->ends_on)->toDateString() : '');
    @endphp

    <div class="page-narrow">
        <div class="page-head">
            <div>
                <a class="crumb" href="{{ $isEdit ? route('contracts.show', $contract) : route('properties.index') }}"><x-icon name="chevron-left" :size="14" />{{ $property->nickname }}</a>
                <h1>{{ $isEdit ? __('Editar contrato') : __('Novo contrato') }}</h1>
                <p>{{ $property->address }} · {{ $property->city }}/{{ $property->state }}</p>
            </div>
        </div>

        <form method="POST" action="{{ $isEdit ? route('contracts.update', $contract) : route('contracts.store', $property) }}" class="sheet sheet-pad stack-sm" novalidate>
            @csrf
            @if ($isEdit) @method('PUT') @endif

            @include('partials.fields.tenant')
            @include('partials.fields.rent')

            <div class="form-grid">
                <x-field :label="__('Fim do contrato (opcional)')" for="ends_on" name="ends_on">
                    <x-date id="ends_on" name="ends_on" :value="$endsOn" :label="__('Fim do contrato')" />
                </x-field>
                <x-field :label="__('Índice de reajuste (opcional)')" for="adjustment_index" name="adjustment_index">
                    <x-combo id="adjustment_index" name="adjustment_index" :value="$index" :options="$indexOptions" :label="__('Índice de reajuste')" />
                </x-field>
            </div>
            <x-field :label="__('Observação de reajuste')" for="adjustment_note" name="adjustment_note">
                <input id="adjustment_note" name="adjustment_note" type="text" class="input" value="{{ old('adjustment_note', $contract?->adjustment_note) }}" placeholder="{{ __('Ex.: reajuste anual no aniversário do contrato') }}">
            </x-field>

            <div class="row-end">
                <a href="{{ $isEdit ? route('contracts.show', $contract) : route('properties.index') }}" class="btn">{{ __('Cancelar') }}</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? __('Salvar contrato') : __('Cadastrar contrato') }}</button>
            </div>
        </form>
    </div>
@endsection
