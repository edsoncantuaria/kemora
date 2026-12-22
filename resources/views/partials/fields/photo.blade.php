@php $current = ($property ?? null)?->hasPhoto() ? route('properties.photo', $property).'?v='.$property->updated_at?->timestamp : ''; @endphp
<x-field :label="__('Foto do imóvel (opcional)')" name="photo" :hint="__('JPG, PNG ou WebP, até 4 MB.')">
    <div class="photo-field" x-data="photoField(@js($current))">
        <div class="photo-frame">
            <img x-show="preview" x-cloak :src="preview" alt="{{ __('Prévia da foto') }}">
            <span x-show="!preview" aria-hidden="true"><x-icon name="image" :size="28" /></span>
        </div>
        <input type="file" name="photo" x-ref="file" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" aria-hidden="true" @change="changed()">
        <input type="hidden" name="remove_photo" value="1" :disabled="!removed" disabled>
        <div class="stack-sm">
            <div class="row">
                <button type="button" class="btn btn-sm" @click="pick()"><x-icon name="upload" :size="14" /><span x-text="preview ? @js(__('Trocar foto')) : @js(__('Escolher foto'))">{{ __('Escolher foto') }}</span></button>
                <button type="button" class="btn btn-quiet btn-sm" x-show="preview" x-cloak @click="remove()"><x-icon name="trash-2" :size="14" />{{ __('Remover') }}</button>
            </div>
            <span class="hint" x-text="name"></span>
            <p class="field-error" role="alert" x-show="error" x-cloak x-text="error"></p>
        </div>
    </div>
</x-field>
