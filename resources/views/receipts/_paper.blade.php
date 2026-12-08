@php
    $isCancelled = $receipt->isCancelled();
    $shared = $receipt->reprint_count > 0;
    $dueDay = $receipt->competency?->contract?->due_day;
    $adjusted = (bool) ($receipt->competency?->manually_adjusted ?? false);
    $kindLabel = $receipt->paymentKindLabel();
    $remainingCents = $receipt->competency ? $receipt->competency->remainingCents() : 0;
@endphp

<article class="card recibo-card {{ ! empty($animate) ? 'nascer' : '' }}" aria-label="Recibo {{ $receipt->number }}">
    <div class="recibo-topo">
        <div>
            <div class="rt-num">RECIBO {{ $receipt->number }} · {{ mb_strtoupper($receipt->period_label) }}</div>
            <div class="rt-valor tnum">{{ $receipt->formattedAmount() }}</div>
            <div class="rt-extenso">{{ $receipt->amount_words }}</div>
        </div>
        <div class="rt-status">
            <span class="pill {{ $isCancelled ? 'pill-canc-inv' : 'pill-inv' }}">
                {{ $isCancelled ? '✕ CANCELADO' : '✓ RECEBIDO' }}
            </span>
            <span style="font-size:12.5px;opacity:0.86;">
                {{ $receipt->paymentMethodLabel() }} · {{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}
            </span>
        </div>
    </div>

    <div class="lifecycle" aria-label="Linha de vida do recibo">
        <div class="lc-step feito">
            <span class="lc-dot" aria-hidden="true">✓</span>
            <div class="lc-txt">
                <b>Emitido</b>
                <span class="tnum">{{ \Carbon\CarbonImmutable::parse($receipt->issued_on)->format('d/m/Y') }}</span>
            </div>
        </div>
        <div class="lc-line feito" aria-hidden="true"></div>
        <div class="lc-step {{ $isCancelled ? '' : 'feito' }}">
            <span class="lc-dot" aria-hidden="true">{{ $isCancelled ? '✕' : '✓' }}</span>
            <div class="lc-txt">
                <b>{{ $isCancelled ? 'Cancelado' : 'Recebido' }}</b>
                <span class="tnum">{{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}</span>
            </div>
        </div>
        <div class="lc-line {{ $shared && ! $isCancelled ? 'feito' : '' }}" aria-hidden="true"></div>
        <div class="lc-step {{ $shared && ! $isCancelled ? 'hoje' : '' }}">
            <span class="lc-dot" aria-hidden="true">{{ $shared && ! $isCancelled ? '↗' : '·' }}</span>
            <div class="lc-txt">
                <b>Compartilhado</b>
                <span>
                    @if ($shared && ! $isCancelled)
                        {{ $receipt->reprint_count }} {{ $receipt->reprint_count === 1 ? 'reimpressão' : 'reimpressões' }}
                    @else
                        ainda não enviado
                    @endif
                </span>
            </div>
        </div>
    </div>

    <div class="recibo-detalhes">
        <div>
            <div class="rd-rot">Locador(a)</div>
            <b>{{ $receipt->landlord_name }}</b>
            <span>
                @if ($receipt->landlord_cpf) CPF {{ $receipt->landlord_cpf }}@if($receipt->landlord_city) · @endif @endif
                {{ $receipt->landlord_city ?: $receipt->issued_place }}
            </span>
        </div>
        <div>
            <div class="rd-rot">Inquilino</div>
            <b>{{ $receipt->tenant_name }}</b>
            <span>
                {{ $receipt->property_nickname }} · {{ $receipt->property_address }}
                @if ($receipt->tenant_document)
                    <br>{{ strlen(preg_replace('/\D/', '', $receipt->tenant_document) ?? '') === 14 ? 'CNPJ' : 'CPF' }} {{ $receipt->tenant_document }}
                @endif
            </span>
        </div>
        <div>
            <div class="rd-rot">Competência</div>
            <b>{{ $receipt->period_label }}</b>
            <span>
                Pagamento: {{ $kindLabel }}
                @if ($adjusted) · Valor ajustado @endif
                @if ($dueDay) · vencimento dia {{ str_pad((string) $dueDay, 2, '0', STR_PAD_LEFT) }} @else · {{ $receipt->property_city_state }} @endif
                @if (! $isCancelled && $remainingCents > 0)
                    <br><strong>Resta R$ {{ number_format($remainingCents / 100, 2, ',', '.') }} desta competência</strong>
                @endif
            </span>
        </div>
    </div>

    <div class="recibo-declaracao">
        <p>Declaro que recebi de <strong>{{ $receipt->tenant_name }}</strong> o valor acima referente ao aluguel do imóvel <strong>{{ $receipt->property_nickname }}</strong>, competência <strong>{{ $receipt->period_label }}</strong>.</p>
        <p class="recibo-aviso">Recibo simples de aluguel. Não substitui documento fiscal nem contrato.</p>
    </div>

    @if ($isCancelled && $receipt->cancel_reason)
        <div class="recibo-cancelamento">
            <b>Motivo do cancelamento:</b> {{ $receipt->cancel_reason }}
        </div>
    @endif
</article>
