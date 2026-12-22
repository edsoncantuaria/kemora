<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><meta charset="utf-8"><title>{{ __('Lembrete de aluguel') }}</title></head>
<body style="margin:0;padding:24px;background:#ECEDEA;color:#1B1E20;font-family:Arial,Helvetica,sans-serif;">
    <div style="max-width:560px;margin:0 auto;background:#FBFBF9;border:1px solid #D5D7D1;border-radius:6px;overflow:hidden;">
        <div style="background:#1F2428;color:#FBFBF9;padding:18px 22px;font-size:12px;letter-spacing:.12em;text-transform:uppercase;">{{ __('Kemora') }} · {{ __('Lembrete de aluguel') }}</div>
        <div style="padding:20px 22px;font-size:14px;line-height:1.6;">
            <p style="margin:0 0 10px;">{{ __('Olá, :name.', ['name' => $contract->tenant_name]) }}</p>
            <p style="margin:0 0 10px;">{{ __('Lembrete do aluguel de :property (:address).', ['property' => $contract->property->nickname, 'address' => $contract->property->address]) }}</p>
            @if ($competency)
                <p style="margin:0 0 4px;"><strong>{{ __('Competência') }}:</strong> {{ ucfirst(\Carbon\CarbonImmutable::parse($competency->reference_month)->locale(app()->getLocale())->translatedFormat('F/Y')) }}</p>
                <p style="margin:0 0 4px;"><strong>{{ __('Vencimento') }}:</strong> {{ \Carbon\CarbonImmutable::parse($competency->due_on)->format('d/m/Y') }}</p>
                <p style="margin:0 0 4px;"><strong>{{ __('Valor em aberto') }}:</strong> R$ {{ number_format($competency->remainingCents() / 100, 2, ',', '.') }}</p>
            @endif
            <p style="margin:16px 0 0;font-size:12px;color:#5B6268;">{{ __('Mensagem enviada pelo locador pelo Kemora.') }}</p>
        </div>
    </div>
</body>
</html>
