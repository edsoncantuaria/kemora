@php
    $items = [
        ['url' => route('dashboard'), 'icon' => 'calendar-days', 'label' => __('Mês'), 'tip' => __('Painel do mês'), 'on' => request()->routeIs('dashboard')],
        ['url' => route('properties.index'), 'icon' => 'building-2', 'label' => __('Imóveis'), 'tip' => __('Imóveis e contratos'), 'on' => request()->routeIs('properties.*', 'contracts.*', 'portal.*')],
        ['url' => route('receipts.index'), 'icon' => 'receipt-text', 'label' => __('Recibos'), 'tip' => __('Recibos numerados'), 'on' => request()->routeIs('receipts.*')],
        ['url' => route('service-contracts.index'), 'icon' => 'file-text', 'label' => __('Serviços'), 'tip' => __('Contratos de serviço'), 'on' => request()->routeIs('service-contracts.*')],
        ['url' => route('reports.index'), 'icon' => 'chart-column', 'label' => __('Relatórios'), 'tip' => __('Relatórios e despesas'), 'on' => request()->routeIs('reports.*')],
    ];
@endphp
<nav class="rail no-print" aria-label="{{ __('Navegação principal') }}">
    <a href="{{ route('dashboard') }}" class="brand" aria-label="Kemora">
        <span class="seal" aria-hidden="true"><x-icon name="key-round" :size="18" /></span>
    </a>
    @foreach ($items as $item)
        <a class="rail-link" href="{{ $item['url'] }}" data-tip="{{ $item['tip'] }}" data-tip-side="right" @if ($item['on']) aria-current="page" @endif>
            <x-icon :name="$item['icon']" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
    <div class="rail-foot menu" x-data="menu" @click.outside="close()" @keydown.escape="escape($event)">
        <button type="button" class="rail-link" x-ref="trigger" @click="toggle()" aria-haspopup="true" :aria-expanded="String(open)" aria-label="{{ __('Menu da conta de :name', ['name' => auth()->user()->name]) }}">
            <span class="avatar" aria-hidden="true">{{ auth()->user()->initials() }}</span>
            <span>{{ __('Conta') }}</span>
        </button>
        <div class="menu-pop" x-show="open" x-cloak>@include('partials.account-menu')</div>
    </div>
</nav>
