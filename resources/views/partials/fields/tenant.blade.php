@php $contract = $contract ?? null; @endphp
<x-field :label="($optional ?? false) ? __('Nome do inquilino (opcional)') : __('Nome do inquilino')" for="tenant_name" name="tenant_name">
    <input id="tenant_name" name="tenant_name" type="text" class="input" maxlength="120" @if (! ($optional ?? false)) data-required @endif value="{{ old('tenant_name', $contract?->tenant_name) }}" placeholder="{{ __('Nome completo ou razão social') }}">
</x-field>
<div x-data="documentField(@js(route('cnpj.show', ['cnpj' => '__CNPJ__'])), @js(old('tenant_document', $contract?->tenant_document ?? '')))">
    <x-field :label="__('CPF ou CNPJ do inquilino (opcional)')" for="tenant_document" name="tenant_document">
        <div class="row">
            <input id="tenant_document" name="tenant_document" type="text" class="input" style="flex:1;" inputmode="numeric" x-model="value" @input="mask()" value="{{ old('tenant_document', $contract?->tenant_document) }}" placeholder="000.000.000-00">
            <button type="button" class="btn" x-show="isCnpj()" x-cloak :disabled="loading" :aria-busy="String(loading)" @click="lookup()"><x-icon name="search" :size="15" />{{ __('Buscar CNPJ') }}</button>
        </div>
        <p class="hint" role="status" x-show="status" x-cloak x-text="status"></p>
    </x-field>
</div>
<div class="form-grid">
    <x-field :label="__('WhatsApp do inquilino (opcional)')" for="tenant_phone" name="tenant_phone">
        <input id="tenant_phone" name="tenant_phone" type="text" class="input" inputmode="tel" autocomplete="off" x-data x-init="$el.value = window.kemoraMasks.phone($el.value)" @input="$el.value = window.kemoraMasks.phone($el.value)" value="{{ old('tenant_phone', $contract?->tenant_phone) }}" placeholder="(31) 99999-0000">
    </x-field>
    <x-field :label="__('E-mail do inquilino (opcional)')" for="tenant_email" name="tenant_email">
        <input id="tenant_email" name="tenant_email" type="email" class="input" value="{{ old('tenant_email', $contract?->tenant_email) }}" placeholder="{{ __('nome@exemplo.com') }}">
    </x-field>
</div>
