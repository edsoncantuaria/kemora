@php
    $tones = ['recebido' => 'is-paid', 'atrasado' => 'is-late', 'parcial' => 'is-partial', 'aguardando' => 'is-due'];
@endphp
<div class="stack-sm" x-data="{ query: '', filter: 'all' }">
    <input type="text" class="input" x-model="query" placeholder="{{ __('Filtrar carteira…') }}" aria-label="{{ __('Filtrar carteira') }}">
    <div class="segmented" role="group" aria-label="{{ __('Situação') }}">
        <button type="button" class="seg btn-sm" :aria-pressed="String(filter === 'all')" @click="filter = 'all'">{{ __('Todos') }}</button>
        <button type="button" class="seg btn-sm" :aria-pressed="String(filter === 'open')" @click="filter = 'open'">{{ __('Em aberto') }}</button>
    </div>
    <ul class="wallet-list">
        @forelse ($contextProperties ?? [] as $entry)
            @php
                $property = $entry['property'];
                $contract = $entry['contract'];
                $blob = mb_strtolower($property->nickname.' '.($contract->tenant_name ?? ''));
                $isOpen = in_array($entry['status_key'], ['atrasado', 'parcial', 'aguardando'], true);
                $current = request()->route('contract')?->property_id === $property->id || request()->route('property')?->id === $property->id;
            @endphp
            <li x-show="(filter === 'all' || {{ $isOpen ? 'true' : 'false' }}) && (!query.trim() || @js($blob).includes(query.trim().toLowerCase()))">
                <a class="wallet-item {{ $tones[$entry['status_key']] ?? '' }}" href="{{ $contract ? route('contracts.show', $contract) : route('contracts.create', $property) }}" @if ($current) aria-current="page" @endif>
                    <x-thumb :property="$property" />
                    <span class="wallet-text">
                        <b>{{ $property->nickname }}</b>
                        <x-status :key="$contract ? $entry['status_key'] : 'vago'" />
                    </span>
                </a>
            </li>
        @empty
            <li class="muted">{{ __('Nenhum imóvel cadastrado.') }}</li>
        @endforelse
    </ul>
    <a class="btn btn-sm" href="{{ route('properties.create') }}"><x-icon name="plus" :size="15" />{{ __('Novo imóvel') }}</a>
</div>
