@extends('layouts.app', ['title' => $property ? __('Editar imóvel') : __('Novo imóvel')])

@section('content')
    @php $isEdit = $property !== null; @endphp

    <div class="page-narrow">
        <div class="page-head">
            <div>
                <a class="crumb" href="{{ route('properties.index') }}"><x-icon name="chevron-left" :size="14" />{{ __('Imóveis') }}</a>
                <h1>{{ $isEdit ? __('Editar :name', ['name' => $property->nickname]) : __('Novo imóvel') }}</h1>
            </div>
        </div>

        @if ($isEdit)
            <form method="POST" action="{{ route('properties.update', $property) }}" enctype="multipart/form-data" class="sheet sheet-pad stack-sm" novalidate>
                @csrf
                @method('PUT')
                @include('partials.fields.photo')
                @include('partials.fields.property')
                <div class="row-end">
                    <a href="{{ route('properties.index') }}" class="btn">{{ __('Cancelar') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('Salvar imóvel') }}</button>
                </div>
            </form>
        @else
            <div x-data="{
                step: {{ $errors->hasAny(['tenant_name', 'tenant_document', 'tenant_email', 'monthly_rent_brl', 'due_day', 'starts_on']) ? 2 : 1 }},
                next() { if (window.kemoraValidate(this.$refs.first)) this.step = 2; }
            }">
                <ol class="wizard-steps">
                    <li :class="{ 'is-done': step > 1 }" :aria-current="step === 1 ? 'step' : null">{{ __('Imóvel') }}</li>
                    <li :aria-current="step === 2 ? 'step' : null">{{ __('Contrato (opcional)') }}</li>
                </ol>
                <form method="POST" action="{{ route('properties.store') }}" enctype="multipart/form-data" class="sheet sheet-pad stack-sm" novalidate>
                    @csrf
                    <div class="stack-sm" x-show="step === 1" x-ref="first">
                        @include('partials.fields.photo', ['property' => null])
                        @include('partials.fields.property')
                    </div>
                    <div class="stack-sm" x-show="step === 2" x-cloak>
                        <p class="muted">{{ __('Sem inquilino, o imóvel é salvo como vago. O contrato pode ser criado depois.') }}</p>
                        @include('partials.fields.tenant', ['optional' => true])
                        @include('partials.fields.rent', ['optional' => true])
                    </div>
                    <div class="row-end">
                        <a href="{{ route('properties.index') }}" class="btn btn-quiet" x-show="step === 1">{{ __('Cancelar') }}</a>
                        <button type="button" class="btn" x-show="step === 2" x-cloak @click="step = 1">{{ __('Voltar') }}</button>
                        <button type="button" class="btn" x-show="step === 1" @click="next()">{{ __('Adicionar contrato') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Salvar imóvel') }}</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endsection
