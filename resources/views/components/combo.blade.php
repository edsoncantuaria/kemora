@props(['name' => null, 'options', 'value' => '', 'label', 'id' => null, 'search' => false, 'submit' => false, 'bind' => null])
@php
    $list = collect($options)->map(fn ($option) => ['value' => (string) $option['value'], 'label' => $option['label'], 'url' => $option['url'] ?? null])->values()->all();
@endphp
<div {{ $attributes->class(['combo']) }} x-data="combo({{ \Illuminate\Support\Js::from($list) }}, {{ $bind ?? \Illuminate\Support\Js::from((string) $value) }}, {{ $submit ? 'true' : 'false' }})" @click.outside="close()" @keydown="key($event)">
    @if ($name)
        <input type="hidden" name="{{ $name }}" :value="value" value="{{ $value }}">
    @endif
    <button type="button" class="input combo-trigger" x-ref="trigger" @if ($id) id="{{ $id }}" @endif
            aria-haspopup="listbox" :aria-expanded="String(open)" :aria-label="{{ \Illuminate\Support\Js::from($label) }} + ': ' + label" @click="toggle()">
        <span x-text="label"></span>
        <x-icon name="chevron-down" :size="16" />
    </button>
    <div class="combo-panel" x-show="open" x-cloak>
        @if ($search)
            <input type="text" class="combo-search" x-ref="search" x-model="query" @input="highlight = 0" placeholder="{{ __('Filtrar…') }}" aria-label="{{ __('Filtrar') }} {{ $label }}">
        @endif
        <div class="combo-list" role="listbox" aria-label="{{ $label }}">
            <template x-for="(option, index) in filtered" :key="option.value">
                <button type="button" role="option" class="combo-option" :class="{ 'is-hl': index === highlight }"
                        :aria-selected="String(option.value === value)" @click="choose(option)" x-text="option.label"></button>
            </template>
        </div>
        <div class="combo-empty" x-show="filtered.length === 0">{{ __('Nenhuma opção encontrada.') }}</div>
    </div>
</div>
