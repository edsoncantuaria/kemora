@if ($installments->isNotEmpty())
    <div class="plan">
        <div class="plan-head">
            <span><b>{{ __('Parcelamento') }}</b> · {{ __(':paid de :total pagas', ['paid' => $installments->whereNotNull('paid_on')->count(), 'total' => $installments->count()]) }}</span>
            @if ($cancellable)
                <button type="button" class="btn btn-quiet btn-sm" @click="$dispatch('kemora-confirm', {
                    title: @js(__('Cancelar parcelas em aberto?')),
                    message: @js(__('As parcelas não pagas são removidas e o saldo volta para a competência. Parcelas pagas e recibos são mantidos.')),
                    confirmLabel: @js(__('Cancelar plano')),
                    danger: true,
                    action: @js(route('competencies.installments.cancel', $comp)),
                    trigger: $el
                })">{{ __('Cancelar plano') }}</button>
            @endif
        </div>
        @foreach ($installments as $inst)
            @php
                $instPaid = $inst->isPaid();
                $instPix = $installmentPix[$inst->id] ?? ['payload' => '', 'svg' => ''];
            @endphp
            <div class="plan-row">
                <div class="row">
                    <b>{{ $inst->kindLabel() }}</b>
                    <span class="money">{{ $inst->formattedAmount() }}</span>
                    <span class="muted tnum">
                        @if ($instPaid)
                            {{ __('paga em :date', ['date' => \Carbon\CarbonImmutable::parse($inst->paid_on)->format('d/m/Y')]) }} · {{ $inst->paymentMethodLabel() }}
                        @else
                            {{ __('vence :date', ['date' => \Carbon\CarbonImmutable::parse($inst->due_on)->format('d/m/Y')]) }}
                        @endif
                    </span>
                    <x-status :key="$instPaid ? 'recebido' : ($inst->isOverdue($today) ? 'atrasado' : 'agendada')" />
                </div>
                <div class="row">
                    @if ($instPaid)
                        @if ($inst->receipt)
                            <a class="btn btn-sm" href="{{ route('receipts.show', $inst->receipt) }}">{{ $inst->receipt->number }}</a>
                        @else
                            <form method="POST" action="{{ route('receipts.store', $comp) }}">
                                @csrf
                                <input type="hidden" name="payment_id" value="{{ $inst->id }}">
                                <button type="submit" class="btn btn-sm">{{ __('Emitir recibo') }}</button>
                            </form>
                        @endif
                    @else
                        <button type="button" class="btn btn-sm" @click="$dispatch('kemora-receive', {
                            action: @js(route('competencies.installments.pay', [$comp, $inst])),
                            label: @js($inst->kindLabel().' · '.$property->nickname),
                            subtitle: @js($contract->tenant_name.' — '.$inst->formattedAmount()),
                            receivedAt: @js($today->toDateString()),
                            paymentMethod: 'pix',
                            emitReceipt: true,
                            remainingCents: {{ (int) $inst->amount_cents }},
                            fixedAmount: true,
                            pixPayload: @js($instPix['payload']),
                            pixQrSvg: @js($instPix['svg']),
                            trigger: $el
                        })">{{ __('Baixar parcela') }}</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
