@props(['label', 'for' => null, 'name' => null, 'hint' => null])
<div {{ $attributes->class(['field']) }} @if ($name && $errors->has($name)) data-invalid="true" @endif>
    @if ($for)
        <label for="{{ $for }}">{{ $label }}</label>
    @else
        <span class="label">{{ $label }}</span>
    @endif
    {{ $slot }}
    @if ($hint)
        <span class="hint">{{ $hint }}</span>
    @endif
    @if ($name)
        @error($name)
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    @endif
</div>
