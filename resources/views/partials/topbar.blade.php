@php
    $areas = [
        ['url' => route('dashboard'), 'icon' => 'calendar-days', 'label' => __('Mês'), 'on' => request()->routeIs('dashboard')],
        ['url' => route('properties.index'), 'icon' => 'building-2', 'label' => __('Imóveis'), 'on' => request()->routeIs('properties.*', 'contracts.*', 'portal.*')],
        ['url' => route('receipts.index'), 'icon' => 'receipt-text', 'label' => __('Recibos'), 'on' => request()->routeIs('receipts.*')],
        ['url' => route('service-contracts.index'), 'icon' => 'file-text', 'label' => __('Serviços'), 'on' => request()->routeIs('service-contracts.*')],
        ['url' => route('reports.index'), 'icon' => 'chart-column', 'label' => __('Relatórios'), 'on' => request()->routeIs('reports.*')],
    ];
@endphp
<header class="topbar no-print">
    <a href="{{ route('dashboard') }}" class="brand" aria-label="Kemora">
        <span class="seal" aria-hidden="true"><x-icon name="key-round" :size="18" /></span>
        <span class="brand-word">Kemora</span>
    </a>
    <nav class="topnav" aria-label="{{ __('Navegação principal') }}">
        @foreach ($areas as $area)
            <a href="{{ $area['url'] }}" @if ($area['on']) aria-current="page" @endif>{{ $area['label'] }}</a>
        @endforeach
    </nav>
    <span class="spacer"></span>
    <button type="button" class="search-trigger" @click="$dispatch('kemora-palette', { trigger: $el })" aria-label="{{ __('Buscar ou ir para…') }}">
        <x-icon name="search" :size="18" />
        <span>{{ __('Buscar ou ir para…') }}</span>
        <kbd aria-hidden="true" data-keys="Ctrl K"></kbd>
    </button>
    <button type="button" class="btn btn-quiet btn-icon desk-only" @click="$store.panel.toggle()" :aria-expanded="String($store.panel.open)" aria-controls="wallet" aria-label="{{ __('Mostrar ou ocultar a carteira') }}" data-tip="{{ __('Carteira') }}">
        <x-icon name="panel-left" />
    </button>
    <button type="button" class="btn btn-quiet btn-icon only-mobile" @click="$dispatch('kemora-wallet', { trigger: $el })" aria-label="{{ __('Carteira') }}">
        <x-icon name="list" />
    </button>
    <button type="button" class="btn btn-primary" aria-label="{{ __('Registrar recebimento') }}" @click="$dispatch('kemora-picker', { trigger: $el })">
        <x-icon name="hand-coins" :size="18" />
        <span class="desk-only">{{ __('Registrar recebimento') }}</span>
        <span class="only-mobile">{{ __('Registrar') }}</span>
    </button>
    <div class="menu account" x-data="menu" @click.outside="close()" @keydown.escape="escape($event)">
        <button type="button" class="btn btn-quiet btn-icon" x-ref="trigger" @click="toggle()" aria-haspopup="true" :aria-expanded="String(open)" aria-label="{{ __('Conta') }} {{ auth()->user()->initials() }}">
            <span class="avatar">{{ auth()->user()->initials() }}</span>
        </button>
        <div class="menu-pop" x-show="open" x-cloak>@include('partials.account-menu')</div>
    </div>
</header>
