{{-- Abas com o estado na URL (?tab=). Uso dentro de x-data="tabs(...)". --}}
<div class="tabs" role="tablist" aria-label="{{ $label }}" @keydown="move($event)">
    @foreach ($tabs as $key => $text)
        <button type="button" class="tab" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                aria-selected="{{ $active === $key ? 'true' : 'false' }}" tabindex="{{ $active === $key ? 0 : -1 }}"
                :aria-selected="String(tab === '{{ $key }}')" :tabindex="tab === '{{ $key }}' ? 0 : -1"
                @click="select('{{ $key }}')">{{ $text }}</button>
    @endforeach
</div>
