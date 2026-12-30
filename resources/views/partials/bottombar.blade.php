<nav class="bottombar no-print" aria-label="{{ __('Navegação no celular') }}">
    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif><x-icon name="calendar-days" /><span>{{ __('Mês') }}</span></a>
    <a href="{{ route('properties.index') }}" @if (request()->routeIs('properties.*', 'contracts.*', 'portal.*')) aria-current="page" @endif><x-icon name="building-2" /><span>{{ __('Imóveis') }}</span></a>
    <a href="{{ route('receipts.index') }}" @if (request()->routeIs('receipts.*')) aria-current="page" @endif><x-icon name="receipt-text" /><span>{{ __('Recibos') }}</span></a>
    <a href="{{ route('service-contracts.index') }}" @if (request()->routeIs('service-contracts.*')) aria-current="page" @endif><x-icon name="file-text" /><span>{{ __('Serviços') }}</span></a>
    <a href="{{ route('reports.index') }}" @if (request()->routeIs('reports.*')) aria-current="page" @endif><x-icon name="chart-column" /><span>{{ __('Relatórios') }}</span></a>
</nav>
