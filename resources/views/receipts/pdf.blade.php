<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $receipt->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1C1917; margin: 24px; background: #FFFFFF; }
        .brand { font-size: 15px; font-weight: bold; color: #115E59; margin-bottom: 14px; }
        .brand span { display: inline-block; width: 8px; height: 8px; background: #0F766E; margin-right: 6px; }
        .card { border: 1px solid #DDD8CE; border-top: 4px solid #0F766E; border-radius: 4px; }
        .top { padding: 20px 22px; }
        .top-table { width: 100%; border-collapse: collapse; }
        .top-table td { vertical-align: top; }
        .rt-num { font-size: 10px; font-weight: bold; letter-spacing: 1px; color: #57534E; text-transform: uppercase; }
        .rt-valor { font-size: 28px; font-weight: bold; margin-top: 6px; }
        .rt-extenso { font-size: 11px; font-style: italic; color: #57534E; margin-top: 4px; }
        .pill { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 10px; font-weight: bold; letter-spacing: 0.6px; text-transform: uppercase; }
        .pill-ok { border: 1.5px solid #1F6B45; color: #1F6B45; }
        .pill-canc { border: 1.5px dashed #57534E; color: #57534E; }
        .lifecycle { border-top: 1px solid #DDD8CE; border-bottom: 1px solid #DDD8CE; padding: 10px 22px; background: #F6F4EF; }
        .lc-table { width: 100%; border-collapse: collapse; }
        .lc-table td { font-size: 10.5px; color: #57534E; }
        .lc-table b { color: #1C1917; }
        .details { width: 100%; border-collapse: collapse; }
        .details td { width: 33.33%; vertical-align: top; padding: 16px 18px; border-right: 1px solid #DDD8CE; }
        .details td:last-child { border-right: 0; }
        .rot { font-size: 9px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #57534E; margin-bottom: 4px; }
        .val { font-size: 12px; font-weight: bold; margin-bottom: 3px; }
        .sub { font-size: 10.5px; color: #57534E; line-height: 1.45; }
        .decl { padding: 16px 22px; border-top: 1px solid #DDD8CE; font-size: 11.5px; line-height: 1.6; }
        .aviso { font-size: 10px; color: #57534E; margin-top: 8px; }
        .cancel-box { padding: 12px 22px; border-top: 1px solid #DDD8CE; background: #FBEDEA; color: #A32A18; font-size: 11px; }
    </style>
</head>
<body>
    @php
        $isCancelled = $receipt->isCancelled();
        $dueDay = $receipt->competency?->contract?->due_day;
        $kindLabel = $receipt->paymentKindLabel();
        $remainingCents = $receipt->competency ? $receipt->competency->remainingCents() : 0;
    @endphp
    <div class="brand"><span></span>Kemora</div>
    <div class="card">
        <div class="top">
            <table class="top-table">
                <tr>
                    <td>
                        <div class="rt-num">RECIBO {{ $receipt->number }} · {{ mb_strtoupper($receipt->period_label) }}</div>
                        <div class="rt-valor">{{ $receipt->formattedAmount() }}</div>
                        <div class="rt-extenso">{{ $receipt->amount_words }}</div>
                    </td>
                    <td style="text-align:right; width: 180px;">
                        <span class="pill {{ $isCancelled ? 'pill-canc' : 'pill-ok' }}">
                            {{ $isCancelled ? 'CANCELADO' : 'RECEBIDO' }}
                        </span>
                        <div style="font-size:10.5px; color:#57534E; margin-top:8px;">
                            {{ $receipt->paymentMethodLabel() }} · {{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="lifecycle">
            <table class="lc-table">
                <tr>
                    <td><b>Emitido:</b> {{ \Carbon\CarbonImmutable::parse($receipt->issued_on)->format('d/m/Y') }}</td>
                    <td><b>{{ $isCancelled ? 'Cancelado' : 'Recebido' }}:</b> {{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}</td>
                    <td style="text-align:right;"><b>Reimpressões:</b> {{ $receipt->reprint_count }}</td>
                </tr>
            </table>
        </div>

        <table class="details">
            <tr>
                <td>
                    <div class="rot">Locador(a)</div>
                    <div class="val">{{ $receipt->landlord_name }}</div>
                    <div class="sub">
                        @if ($receipt->landlord_cpf) CPF {{ $receipt->landlord_cpf }}<br> @endif
                        {{ $receipt->landlord_city ?: $receipt->issued_place }}
                    </div>
                </td>
                <td>
                    <div class="rot">Inquilino</div>
                    <div class="val">{{ $receipt->tenant_name }}</div>
                    <div class="sub">
                        {{ $receipt->property_nickname }}<br>
                        {{ $receipt->property_address }}
                        @if ($receipt->tenant_document)
                            <br>{{ strlen(preg_replace('/\D/', '', $receipt->tenant_document) ?? '') === 14 ? 'CNPJ' : 'CPF' }} {{ $receipt->tenant_document }}
                        @endif
                    </div>
                </td>
                <td>
                    <div class="rot">Competência</div>
                    <div class="val">{{ $receipt->period_label }}</div>
                    <div class="sub">
                        Pagamento: {{ $kindLabel }}<br>
                        {{ $receipt->property_city_state }}
                        @if ($dueDay)<br>Vencimento dia {{ str_pad((string) $dueDay, 2, '0', STR_PAD_LEFT) }} @endif
                        @if (! $isCancelled && $remainingCents > 0)
                            <br><strong>Resta R$ {{ number_format($remainingCents / 100, 2, ',', '.') }} desta competência</strong>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <div class="decl">
            <p style="margin:0;">Declaro que recebi de <strong>{{ $receipt->tenant_name }}</strong> o valor acima referente ao aluguel do imóvel <strong>{{ $receipt->property_nickname }}</strong>, competência <strong>{{ $receipt->period_label }}</strong>.</p>
            <p class="aviso">Recibo simples de aluguel. Não substitui documento fiscal nem contrato.</p>
        </div>

        @if ($isCancelled)
            <div class="cancel-box">
                <strong>Cancelado em {{ $receipt->cancelled_at?->format('d/m/Y H:i') }}.</strong>
                Motivo: {{ $receipt->cancel_reason }}
            </div>
        @endif
    </div>
</body>
</html>
