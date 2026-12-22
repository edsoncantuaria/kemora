@props(['name', 'size' => 20, 'class' => ''])
@php
    $file = resource_path('icons/'.$name.'.svg');
    $svg = is_file($file) ? (string) file_get_contents($file) : '';
    $svg = preg_replace('/<!--.*?-->/s', '', $svg) ?? $svg;
    $svg = preg_replace('/class="[^"]*"/', 'class="icon '.e($class).'"', $svg, 1) ?? $svg;
    $svg = preg_replace('/width="[^"]*"/', 'width="'.(int) $size.'"', $svg, 1) ?? $svg;
    $svg = preg_replace('/height="[^"]*"/', 'height="'.(int) $size.'"', $svg, 1) ?? $svg;
    $svg = preg_replace('/<svg/', '<svg aria-hidden="true" focusable="false"', $svg, 1) ?? $svg;
@endphp
{!! $svg !!}
