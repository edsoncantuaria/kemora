@props(['property', 'large' => false])
@if ($property->hasPhoto())
    <img src="{{ route('properties.photo', $property) }}?v={{ $property->updated_at?->timestamp }}" alt="{{ __('Foto de :name', ['name' => $property->nickname]) }}" {{ $attributes->class(['thumb', 'thumb-lg' => $large]) }} loading="lazy">
@else
    <span {{ $attributes->class(['thumb', 'thumb-lg' => $large]) }} aria-hidden="true"><x-icon name="house" :size="$large ? 36 : 20" /></span>
@endif
