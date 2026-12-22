@php
    $isCancelled = $receipt->isCancelled();
    $dueDay = $receipt->competency?->contract?->due_day;
    $adjusted = (bool) ($receipt->competency?->manually_adjusted ?? false);
    $remainingCents = $receipt->competency ? $receipt->competency->remainingCents() : 0;
    $date = fn ($value): string => \Carbon\CarbonImmutable::parse($value)->format('d/m/Y');
@endphp
<article class="slip {{ $isCancelled ? 'is-cancelled' : '' }} {{ ! empty($animate) ? 'born' : '' }}" aria-label="{{ __('Recibo :number', ['number' => $receipt->number]) }}">
    <div class="slip-top">
        <div>
            <div class="slip-num">{{ __('Recibo') }} {{ $receipt->number }} · {{ $receipt->period_label }}</div>
            <b class="slip-value money">{{ $receipt->formattedAmount() }}</b>
            <div class="slip-words" lang="pt-BR">{{ $receipt->amount_words }}</div>
        </div>
        <div class="slip-meta">
            <x-status :key="$isCancelled ? 'cancelado' : 'recebido'" />
            <span class="muted tnum">{{ $receipt->paymentMethodLabel() }} · {{ $date($receipt->received_on) }}</span>
        </div>
    </div>

    <div class="slip-grid">
        <div>
            <span class="k">{{ __('Locador(a)') }}</span>
            <b>{{ $receipt->landlord_name }}</b>
            <span>
                @if ($receipt->landlord_cpf) CPF {{ $receipt->landlord_cpf }} · @endif
                {{ $receipt->landlord_city ?: $receipt->issued_place }}
            </span>
        </div>
        <div>
            <span class="k">{{ __('Inquilino') }}</span>
            <b>{{ $receipt->tenant_name }}</b>
            <span>{{ $receipt->property_nickname }} · {{ $receipt->property_address }}</span>
            @if ($receipt->tenant_document)
                <span>{{ strlen(preg_replace('/\D/', '', $receipt->tenant_document) ?? '') === 14 ? 'CNPJ' : 'CPF' }} {{ $receipt->tenant_document }}</span>
            @endif
        </div>
        <div>
            <span class="k">{{ __('Competência') }}</span>
            <b>{{ $receipt->period_label }}</b>
            <span>{{ __('Pagamento: :kind', ['kind' => $receipt->paymentKindLabel()]) }}@if ($adjusted) · {{ __('valor ajustado') }}@endif</span>
            <span>@if ($dueDay){{ __('vencimento dia :day', ['day' => str_pad((string) $dueDay, 2, '0', STR_PAD_LEFT)]) }}@else{{ $receipt->property_city_state }}@endif</span>
            @if (! $isCancelled && $remainingCents > 0)
                <b>{{ __('Resta :amount desta competência', ['amount' => 'R$ '.number_format($remainingCents / 100, 2, ',', '.')]) }}</b>
            @endif
        </div>
    </div>

    <div class="slip-foot">
        <p lang="pt-BR">Declaro que recebi de <strong>{{ $receipt->tenant_name }}</strong> o valor acima referente ao aluguel do imóvel <strong>{{ $receipt->property_nickname }}</strong>, competência <strong>{{ $receipt->period_label }}</strong>.</p>
        <p class="slip-note">{{ __('Recibo simples de aluguel. Não substitui documento fiscal nem contrato.') }}</p>
        <div class="slip-trail">
            <span>{{ __('Emitido em') }} <b class="tnum">{{ $date($receipt->issued_on) }}</b></span>
            @if ($receipt->reprint_count > 0)
                <span>{{ __('Reimpressões:') }} <b class="tnum">{{ $receipt->reprint_count }}</b></span>
            @endif
        </div>
        @if ($isCancelled && $receipt->cancel_reason)
            <div class="notice notice-error"><x-icon name="info" /><div><b>{{ __('Motivo do cancelamento:') }}</b> {{ $receipt->cancel_reason }}</div></div>
        @endif
    </div>
</article>
