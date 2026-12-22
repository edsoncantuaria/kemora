@props(['name', 'value' => '', 'label', 'id' => null, 'required' => false, 'bind' => null])
<div {{ $attributes->class(['combo']) }} x-data="datefield({{ $bind ?? \Illuminate\Support\Js::from((string) $value) }})" @click.outside="open = false" @keydown.escape="escape($event)">
    <input type="hidden" name="{{ $name }}" :value="value" value="{{ $value }}" @if ($required) data-required @endif>
    <button type="button" class="input combo-trigger" x-ref="trigger" @if ($id) id="{{ $id }}" @endif
            aria-haspopup="dialog" :aria-expanded="String(open)" :aria-label="{{ \Illuminate\Support\Js::from($label) }} + ': ' + display" @click="toggle()">
        <span class="tnum" x-text="display"></span>
        <x-icon name="calendar-days" :size="16" />
    </button>
    <div class="date-pop" x-show="open" x-cloak role="dialog" aria-label="{{ $label }}">
        <div class="date-head">
            <button type="button" class="btn btn-quiet btn-icon" @click="shift(-1)" aria-label="{{ __('Mês anterior') }}"><x-icon name="chevron-left" :size="16" /></button>
            <span class="date-title" x-text="title" aria-live="polite"></span>
            <button type="button" class="btn btn-quiet btn-icon" @click="shift(1)" aria-label="{{ __('Próximo mês') }}"><x-icon name="chevron-right" :size="16" /></button>
        </div>
        <div class="date-grid">
            <template x-for="(weekday, index) in weekdays" :key="index">
                <span class="date-dow" x-text="weekday"></span>
            </template>
            <template x-for="cell in days" :key="cell.key">
                <span>
                    <button type="button" class="date-day" style="width:100%" x-show="cell.day" x-text="cell.day" :data-date="cell.iso"
                            :class="{ 'is-selected': cell.iso === value, 'is-today': cell.today }" :aria-pressed="String(cell.iso === value)" @click="pick(cell.iso)"></button>
                </span>
            </template>
        </div>
        @unless ($required)
            <button type="button" class="btn btn-quiet btn-sm" @click="clear()">{{ __('Limpar data') }}</button>
        @endunless
    </div>
</div>
