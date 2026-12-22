@php
    $cityName = $cityName ?? 'city';
    $typeLabels = collect(\App\Models\Property::TYPES)->mapWithKeys(fn ($type) => [$type => __($type)]);
    $states = collect(['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'])->map(fn ($uf) => ['value' => $uf, 'label' => $uf]);
    $type = old('type', $property?->type ?? \App\Models\Property::TYPES[0]);
    $state = old('state', $property?->state ?? 'MG');
@endphp
<x-field :label="__('Apelido do imóvel')" for="nickname" name="nickname">
    <input id="nickname" name="nickname" type="text" class="input" data-required maxlength="80" value="{{ old('nickname', $property?->nickname) }}" placeholder="{{ __('Ex.: Apto. 501') }}">
</x-field>
<x-field :label="__('Tipo')" name="type">
    <div class="segmented" role="radiogroup" aria-label="{{ __('Tipo') }}" x-data="{ type: @js($type) }">
        <input type="hidden" name="type" :value="type" value="{{ $type }}">
        @foreach ($typeLabels as $value => $label)
            <button type="button" class="seg" role="radio" :aria-checked="String(type === @js($value))" aria-checked="{{ $type === $value ? 'true' : 'false' }}" @click="type = @js($value)">{{ $label }}</button>
        @endforeach
    </div>
</x-field>
<x-field :label="__('Endereço')" for="address" name="address">
    <input id="address" name="address" type="text" class="input" data-required value="{{ old('address', $property?->address) }}" placeholder="{{ __('Rua, número, complemento') }}">
</x-field>
<div class="form-grid">
    <x-field :label="__('Bairro (opcional)')" for="neighborhood" name="neighborhood">
        <input id="neighborhood" name="neighborhood" type="text" class="input" value="{{ old('neighborhood', $property?->neighborhood) }}">
    </x-field>
    <x-field :label="__('Cidade')" :for="$cityName" :name="$cityName">
        <input id="{{ $cityName }}" name="{{ $cityName }}" type="text" class="input" data-required value="{{ old($cityName, $property?->city) }}">
    </x-field>
    <x-field :label="__('UF')" for="state" name="state">
        <x-combo id="state" name="state" :value="$state" :options="$states" :label="__('UF')" search />
    </x-field>
</div>
<x-field :label="__('Observações (opcional)')" for="notes" name="notes">
    <textarea id="notes" name="notes" class="input" rows="3" placeholder="{{ __('Garagem, IPTU, condomínio…') }}">{{ old('notes', $property?->notes) }}</textarea>
</x-field>
