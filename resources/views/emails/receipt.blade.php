<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><title>{{ $receipt->number }}</title></head>
<body style="margin:0;padding:24px;background:#F6F4EF;color:#1C1917;font-family:Arial,Helvetica,sans-serif;">
    <div style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1px solid #DDD8CE;border-radius:4px;overflow:hidden;">
        <div style="background:#115E59;color:#FFFFFF;padding:18px 22px;">
            <div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#DCEFEB;">{{ __('Kemora') }} · {{ __('Recibo') }} {{ $receipt->number }}</div>
            <div style="font-size:26px;font-weight:600;margin-top:6px;">{{ $receipt->formattedAmount() }}</div>
            <div style="font-size:12px;color:#DCEFEB;margin-top:4px;">{{ $receipt->amount_words }}</div>
        </div>
        <div style="padding:20px 22px;font-size:14px;line-height:1.6;">
            <p style="margin:0 0 10px;">{{ __('Olá, :name.', ['name' => $receipt->tenant_name]) }}</p>
            <p style="margin:0 0 10px;">{{ __('Segue o recibo :number referente a :property, competência :period.', ['number' => $receipt->number, 'property' => $receipt->property_nickname, 'period' => $receipt->period_label]) }}</p>
            <p style="margin:0 0 4px;"><strong>{{ __('Valor') }}:</strong> {{ $receipt->formattedAmount() }}</p>
            <p style="margin:0 0 4px;"><strong>{{ __('Forma de pagamento') }}:</strong> {{ $receipt->paymentMethodLabel() }}</p>
            <p style="margin:0 0 4px;"><strong>{{ __('Recebido em') }}:</strong> {{ \Carbon\CarbonImmutable::parse($receipt->received_on)->format('d/m/Y') }}</p>
            <p style="margin:16px 0 0;font-size:12px;color:#57534E;">{{ __('Recibo simples de aluguel. Não substitui documento fiscal nem contrato.') }}</p>
        </div>
    </div>
</body>
</html>
