@props(['name', 'size' => 20, 'class' => ''])
@php
    $file = resource_path('icons/'.$name.'.svg');
    $svg = is_file($file) ? (string) file_get_contents($file) : '';
    $svg = preg_replace('/<!--.*?-->/s', '', $svg) ?? $svg;
    $attributesText = 'class="icon '.e($class).'" width="'.(int) $size.'" height="'.(int) $size.'" aria-hidden="true" focusable="false"';
    $svg = preg_replace('/<svg/', '<svg '.$attributesText, $svg, 1) ?? $svg;
@endphp
{!! $svg !!}
