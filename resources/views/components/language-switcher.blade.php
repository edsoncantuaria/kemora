@props(['compact' => false])
@php
    $current = app()->getLocale();
    $options = [
        'pt_BR' => ['flag' => 'br', 'code' => 'PT', 'label' => 'Português (Brasil)'],
        'en' => ['flag' => 'us', 'code' => 'EN', 'label' => 'English (US)'],
        'es' => ['flag' => 'es', 'code' => 'ES', 'label' => 'Español'],
    ];
@endphp
<nav class="lang-switch" aria-label="{{ __('Idioma') }}">
    @foreach ($options as $code => $opt)
        <a href="{{ route('locale.switch', ['locale' => $code, 'redirect' => request()->getRequestUri()]) }}"
           class="lang-link {{ $current === $code ? 'is-active' : '' }}"
           hreflang="{{ str_replace('_', '-', $code) }}"
           lang="{{ str_replace('_', '-', $code) }}"
           aria-label="{{ $opt['code'] }} — {{ $opt['label'] }}"
           @if ($current === $code) aria-current="true" @endif>
            <img src="/flags/{{ $opt['flag'] }}.svg" alt="" width="18" height="13" loading="lazy">
            <span>{{ $opt['code'] }}</span>
        </a>
    @endforeach
</nav>
