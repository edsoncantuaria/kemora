@extends('layouts.app', ['title' => $contract ? __('Editar contrato de serviço') : __('Novo contrato de serviço')])

@section('content')
    @php
        $isEdit = $contract !== null;
        $amount = old('amount_brl', $contract ? 'R$ '.number_format($contract->amount_cents / 100, 2, ',', '.') : '');
        $mode = old('payment_mode', $contract?->payment_mode ?? 'metade');
        $modes = [
            ['value' => 'avista', 'label' => __('À vista')],
            ['value' => 'metade', 'label' => __('Metade na entrada e parcelas')],
            ['value' => 'parcelado', 'label' => __('Parcelado')],
        ];
        $today = now('America/Sao_Paulo')->toDateString();
        $iso = fn ($value, $fallback) => $value ? \Carbon\CarbonImmutable::parse($value)->toDateString() : $fallback;
        $counts = collect(range(1, 24))->map(fn ($n) => ['value' => $n, 'label' => (string) $n]);
    @endphp

    <div class="page-narrow">
        <div class="page-head">
            <div>
                <a class="crumb" href="{{ $isEdit ? route('service-contracts.show', $contract) : route('service-contracts.index') }}"><x-icon name="chevron-left" :size="14" />{{ __('Contratos de serviço') }}</a>
                <h1>{{ $isEdit ? __('Editar contrato de serviço') : __('Novo contrato de serviço') }}</h1>
                <p>{{ __($warning) }}</p>
            </div>
        </div>

        <form method="POST" action="{{ $isEdit ? route('service-contracts.update', $contract) : route('service-contracts.store') }}" class="sheet sheet-pad stack-sm" x-data="{ mode: @js($mode) }" novalidate>
            @csrf
            @if ($isEdit) @method('PUT') @endif

            @foreach (['contractor' => [__('Contratante'), __('CPF ou CNPJ do contratante'), __('Endereço do contratante (opcional)'), $contract?->contractor_name, $contract?->contractor_document, $contract?->contractor_address], 'provider' => [__('Contratado(a)'), __('CPF ou CNPJ do contratado'), __('Endereço do contratado (opcional)'), $contract?->provider_name ?? $providerName, $contract?->provider_document ?? $providerDocument, $contract?->provider_address]] as $party => [$nameLabel, $docLabel, $addressLabel, $name, $document, $address])
                <div class="form-grid">
                    <x-field :label="$nameLabel" :for="$party.'_name'" :name="$party.'_name'">
                        <input id="{{ $party }}_name" name="{{ $party }}_name" type="text" class="input" data-required value="{{ old($party.'_name', $name) }}">
                    </x-field>
                    <x-field :label="$docLabel" :for="$party.'_document'" :name="$party.'_document'">
                        <input id="{{ $party }}_document" name="{{ $party }}_document" type="text" class="input tnum" inputmode="numeric" data-required value="{{ old($party.'_document', $document) }}" @input="$el.value = window.kemoraMasks.document($el.value)">
                    </x-field>
                </div>
                <x-field :label="$addressLabel" :for="$party.'_address'" :name="$party.'_address'">
                    <input id="{{ $party }}_address" name="{{ $party }}_address" type="text" class="input" value="{{ old($party.'_address', $address) }}">
                </x-field>
            @endforeach

            <x-field :label="__('Objeto do serviço')" for="object" name="object">
                <textarea id="object" name="object" class="input" rows="3" data-required placeholder="{{ __('Ex.: criação de identidade visual, com duas rodadas de ajuste') }}">{{ old('object', $contract?->object) }}</textarea>
            </x-field>

            <div class="form-grid">
                <x-field :label="__('Valor total (R$)')" for="amount_brl" name="amount_brl">
                    <input id="amount_brl" name="amount_brl" type="text" inputmode="numeric" class="input tnum" data-required data-money value="{{ $amount }}" @input="$el.value = window.kemoraMasks.brl($el.value)" placeholder="R$ 3.000,00">
                </x-field>
                <x-field :label="__('Forma de pagamento')" for="payment_mode" name="payment_mode">
                    <x-combo id="payment_mode" name="payment_mode" :value="$mode" :options="$modes" :label="__('Forma de pagamento')" @combo-change="mode = $event.detail.value" />
                </x-field>
                <div x-show="mode !== 'avista'">
                    <x-field :label="__('Quantidade de parcelas')" for="installments_count" name="installments_count">
                        <x-combo id="installments_count" name="installments_count" :value="old('installments_count', $contract?->installments_count ?? 3)" :options="$counts" :label="__('Quantidade de parcelas')" />
                    </x-field>
                </div>
                <x-field :label="__('Primeiro vencimento')" for="first_due_on" name="first_due_on">
                    <x-date id="first_due_on" name="first_due_on" :value="old('first_due_on', $iso($contract?->first_due_on, $today))" :label="__('Primeiro vencimento')" required />
                </x-field>
                <x-field :label="__('Início da vigência')" for="starts_on" name="starts_on">
                    <x-date id="starts_on" name="starts_on" :value="old('starts_on', $iso($contract?->starts_on, $today))" :label="__('Início da vigência')" required />
                </x-field>
                <x-field :label="__('Fim da vigência (opcional)')" for="ends_on" name="ends_on">
                    <x-date id="ends_on" name="ends_on" :value="old('ends_on', $iso($contract?->ends_on, ''))" :label="__('Fim da vigência')" />
                </x-field>
                <x-field :label="__('Cidade do foro')" for="forum_city" name="forum_city">
                    <input id="forum_city" name="forum_city" type="text" class="input" data-required value="{{ old('forum_city', $contract?->forum_city ?? $providerCity) }}">
                </x-field>
                <x-field :label="__('UF do foro')" for="forum_uf" name="forum_uf">
                    <input id="forum_uf" name="forum_uf" type="text" class="input" data-required maxlength="2" value="{{ old('forum_uf', $contract?->forum_uf) }}" @input="$el.value = $el.value.toUpperCase()" placeholder="RJ">
                </x-field>
            </div>

            <x-field :label="__('Cláusula adicional (opcional)')" for="extra_clause" name="extra_clause">
                <textarea id="extra_clause" name="extra_clause" class="input" rows="3">{{ old('extra_clause', $contract?->extra_clause) }}</textarea>
            </x-field>

            <div class="row-end">
                <a href="{{ $isEdit ? route('service-contracts.show', $contract) : route('service-contracts.index') }}" class="btn">{{ __('Cancelar') }}</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? __('Salvar e revisar') : __('Gerar contrato') }}</button>
            </div>
        </form>
    </div>
@endsection
