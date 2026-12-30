{{-- O que o inquilino vai precisar informar para abrir o link. Só em telas do locador autenticado. --}}
@php $expected = app(\App\Services\TenantIdentity::class)->expected($contract); @endphp
@if (($expected['kind'] ?? null) === 'pin')
    <div class="notice tenant-pin">
        <x-icon name="key-round" />
        <div>
            <b>{{ __('PIN do inquilino:') }} <span class="money" data-tenant-pin>{{ $expected['value'] }}</span></b>
            <p class="small muted">{{ __('Informe este PIN ao inquilino em uma mensagem separada. Ele não vai junto com o link.') }}</p>
        </div>
    </div>
@elseif ($expected !== null)
    <p class="muted small">
        {{ match ($expected['kind']) {
            'document' => __('Antes de ver os dados, o inquilino confirma os 4 últimos dígitos do CPF ou CNPJ.'),
            'phone' => __('Antes de ver os dados, o inquilino confirma os 4 últimos dígitos do telefone.'),
            default => __('Antes de ver os dados, o inquilino confirma o e-mail cadastrado.'),
        } }}
    </p>
@endif
