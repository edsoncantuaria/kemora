@extends('layouts.app', ['title' => __('Primeiros passos')])

@section('content')
    @php $user = auth()->user(); @endphp
    <div class="page page-narrow" x-data="{
        step: {{ $errors->hasAny(['nickname', 'address', 'property_city', 'state', 'photo', 'tenant_name', 'tenant_email', 'monthly_rent_brl']) ? 2 : 1 }},
        next() { if (window.kemoraValidate(this.$refs['step' + this.step])) this.step++; }
    }">
        <div class="page-head">
            <div>
                <h1>{{ __('Primeiros passos') }}</h1>
                <p>{{ __('Quem recebe, o primeiro imóvel e o mês já aparece montado.') }}</p>
            </div>
        </div>
        <ol class="wizard-steps">
            <li :class="{ 'is-done': step > 1 }" :aria-current="step === 1 ? 'step' : null">{{ __('Perfil') }}</li>
            <li :aria-current="step === 2 ? 'step' : null">{{ __('Primeiro imóvel') }}</li>
        </ol>

        <form method="POST" action="{{ route('onboarding.store') }}" enctype="multipart/form-data" class="sheet sheet-pad stack-sm" novalidate>
            @csrf
            <div class="stack-sm" x-show="step === 1" x-ref="step1">
                <x-field :label="__('Nome completo')" for="name" name="name">
                    <input id="name" name="name" type="text" class="input" data-required value="{{ old('name', $user?->name) }}">
                </x-field>
                <x-field :label="__('CPF (opcional)')" for="cpf" name="cpf">
                    <input id="cpf" name="cpf" type="text" class="input tnum" inputmode="numeric" value="{{ old('cpf', $user?->cpf) }}" @input="$el.value = window.kemoraMasks.cpf($el.value)" placeholder="000.000.000-00">
                </x-field>
                <x-field :label="__('Cidade de quem recebe')" for="landlord_city" name="landlord_city">
                    <input id="landlord_city" name="landlord_city" type="text" class="input" value="{{ old('landlord_city', $user?->city) }}">
                </x-field>
                <x-field :label="__('Chave Pix para receber (opcional)')" for="pix_key" name="pix_key" :hint="__('Gera o Pix copia e cola do saldo.')">
                    <input id="pix_key" name="pix_key" type="text" class="input" value="{{ old('pix_key', $user?->pix_key) }}" placeholder="{{ __('E-mail, CPF, telefone ou chave aleatória') }}">
                </x-field>
            </div>

            <div class="stack-sm" x-show="step === 2" x-cloak x-ref="step2">
                @include('partials.fields.photo', ['property' => null])
                @include('partials.fields.property', ['property' => null, 'cityName' => 'property_city'])
                <p class="muted">{{ __('Com inquilino e valor preenchidos, o contrato começa no mês atual.') }}</p>
                <div class="form-grid">
                    <x-field :label="__('Nome do inquilino (opcional)')" for="tenant_name" name="tenant_name">
                        <input id="tenant_name" name="tenant_name" type="text" class="input" value="{{ old('tenant_name') }}">
                    </x-field>
                    <x-field :label="__('E-mail do inquilino (opcional)')" for="tenant_email" name="tenant_email">
                        <input id="tenant_email" name="tenant_email" type="email" class="input" value="{{ old('tenant_email') }}">
                    </x-field>
                    <x-field :label="__('Aluguel mensal (opcional)')" for="monthly_rent_brl" name="monthly_rent_brl">
                        <input id="monthly_rent_brl" name="monthly_rent_brl" type="text" inputmode="numeric" class="input tnum" value="{{ old('monthly_rent_brl') }}" @input="$el.value = window.kemoraMasks.brl($el.value)" placeholder="R$ 1.800,00">
                    </x-field>
                    <x-field :label="__('Dia do vencimento')" for="due_day" name="due_day">
                        <x-combo id="due_day" name="due_day" :value="old('due_day', 10)" :options="collect(range(1, 28))->map(fn ($d) => ['value' => $d, 'label' => (string) $d])" :label="__('Dia do vencimento')" />
                    </x-field>
                </div>
            </div>

            <div class="row-end">
                <button type="button" class="btn" x-show="step > 1" x-cloak @click="step--">{{ __('Voltar') }}</button>
                <button type="button" class="btn btn-primary" x-show="step === 1" @click="next()">{{ __('Continuar') }}</button>
                <button type="submit" class="btn btn-primary" x-show="step === 2" x-cloak>{{ __('Abrir o mês') }}</button>
            </div>
        </form>
    </div>
@endsection
