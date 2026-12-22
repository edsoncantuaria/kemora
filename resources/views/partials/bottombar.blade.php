<nav class="bottombar no-print" aria-label="{{ __('Navegação no celular') }}">
    <a class="rail-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="calendar-days" /><span>{{ __('Mês') }}</span></a>
    <a class="rail-link" href="{{ route('properties.index') }}" @if (request()->routeIs('properties.*', 'contracts.*', 'portal.*')) aria-current="page" @endif><x-icon name="building-2" /><span>{{ __('Imóveis') }}</span></a>
    <a class="rail-link" href="{{ route('receipts.index') }}" @if (request()->routeIs('receipts.*')) aria-current="page" @endif><x-icon name="receipt-text" /><span>{{ __('Recibos') }}</span></a>
    <a class="rail-link" href="{{ route('reports.index') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif><x-icon name="chart-column" /><span>{{ __('Relatórios') }}</span></a>
    <div class="menu" x-data="menu" @click.outside="close()" @keydown.escape="escape($event)">
        <button type="button" class="rail-link" x-ref="trigger" @click="toggle()" aria-haspopup="true" :aria-expanded="String(open)" @if (request()->routeIs('service-contracts.*', 'account.*')) aria-current="page" @endif>
            <x-icon name="menu" /><span>{{ __('Mais') }}</span>
        </button>
        <div class="menu-pop" x-show="open" x-cloak>
            <button type="button" class="menu-item" @click="close(); $dispatch('kemora-wallet', { trigger: $refs.trigger })"><x-icon name="list" :size="16" />{{ __('Carteira') }}</button>
            <button type="button" class="menu-item" @click="close(); $dispatch('kemora-palette', { trigger: $refs.trigger })"><x-icon name="search" :size="16" />{{ __('Buscar') }}</button>
            <a class="menu-item" href="{{ route('service-contracts.index') }}"><x-icon name="file-text" :size="16" />{{ __('Serviços') }}</a>
            @include('partials.account-menu')
        </div>
    </div>
</nav>
