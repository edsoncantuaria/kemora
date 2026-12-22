@props(['name', 'value' => '1', 'checked' => false, 'label'])
<div x-data="{ on: {{ $checked ? 'true' : 'false' }} }" {{ $attributes }}>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" :disabled="!on" @disabled(! $checked)>
    <button type="button" role="checkbox" class="check" :aria-checked="String(on)" aria-checked="{{ $checked ? 'true' : 'false' }}" @click="on = !on">
        <span class="check-box" aria-hidden="true"><x-icon name="check" :size="13" /></span>
        <span>{{ $label }}</span>
    </button>
</div>
