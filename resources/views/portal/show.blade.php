@extends('layouts.app', ['title' => __('Portal do inquilino').' — '.$contract->tenant_name])

@section('content')
    @php
        $locale = app()->getLocale();
        $brl = fn (int $cents): string => 'R$ '.number_format($cents / 100, 2, ',', '.');
        $date = fn ($value): string => \Carbon\CarbonImmutable::parse($value)->format('d/m/Y');
        $heroComp = $openComp ?? $currentComp;
        $heroVisual = $heroComp?->visualStatus($today);
        $heroPaid = $currentComp && $currentComp->isPaid() && $openComp === null;
    @endphp

    <div class="page-head">
        <div class="row">
            <x-thumb :property="$property" class="thumb-md" />
            <div>
                <a class="crumb" href="{{ route('contracts.show', $contract) }}"><x-icon name="chevron-left" :size="14" />{{ __('Voltar ao contrato') }}</a>
                <h1>{{ __('Portal do inquilino') }}</h1>
                <p>{{ $contract->tenant_name }} · {{ $property->nickname }} · {{ $property->address }}</p>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="grid-2">
            <section class="sheet sheet-pad">
                <div class="sheet-head">
                    <h2>
                        @if ($nextInstallment) {{ __('Próxima parcela') }} ({{ $nextInstallment->kindLabel() }})
                        @elseif ($openComp && $openComp->isPartial()) {{ __('Resto a pagar') }}
                        @else {{ __('Próximo aluguel') }}
                        @endif
                    </h2>
                    @if ($heroPaid)
                        <x-status key="recebido" :label="__('Quitado')" />
                    @elseif ($heroVisual)
                        <x-status :key="$heroVisual['key']" />
                    @endif
                </div>
                <b class="slip-value money">{{ $brl($pixAmountCents) }}</b>
                <p class="muted">
                    @if ($nextInstallment)
                        {{ __('vence :date', ['date' => $date($nextInstallment->due_on)]) }}
                    @else
                        {{ __('vence dia :day', ['day' => str_pad((string) $contract->due_day, 2, '0', STR_PAD_LEFT)]) }}
                        @if ($heroComp) · {{ $heroComp->referenceLabel() }} @endif
                    @endif
                    @if ($openComp && $openComp->isPartial()) · {{ __('recebido :amount', ['amount' => $brl($openComp->receivedCents())]) }} @endif
                    @if ($heroPaid) · {{ __('paga em :date', ['date' => $date($currentComp->received_at)]) }} · {{ $currentComp->paymentMethodLabel() }} @endif
                </p>

                @if ($pixPayload !== '')
                    <div class="pix" style="margin-top:14px;">
                        <div class="pix-qr">{!! $pixQrSvg !!}</div>
                        <div class="pix-body">
                            <b>{{ __('Pix copia e cola') }}</b>
                            <div class="pix-code" id="portal-pix-code" tabindex="0" aria-label="{{ __('Código Pix copia e cola') }}">{{ $pixPayload }}</div>
                            <button type="button" class="btn btn-sm" data-copy-text="{{ $pixPayload }}" data-copy-msg="{{ __('Pix copiado.') }}"><x-icon name="copy" :size="14" />{{ __('Copiar Pix') }}</button>
                        </div>
                    </div>
                    <p class="muted small">{{ __('Após o pagamento, avise quem recebe: o recibo aparece aqui quando o recebimento for registrado.') }}</p>
                @else
                    <p class="muted">{{ __('Cadastre a chave Pix em') }} <a href="{{ route('account.show') }}">{{ __('Conta') }}</a> {{ __('para gerar o copia e cola neste portal.') }}</p>
                @endif

                <div class="defs" style="margin-top:12px;">
                    <div class="def"><span>{{ __('Chave Pix de quem recebe') }}</span><b>{{ $landlord->pix_key ?: __('Não cadastrada') }}</b></div>
                    @foreach ($upcomingInstallments as $inst)
                        <div class="def"><span>{{ $inst->kindLabel() }} · {{ __('vence :date', ['date' => $date($inst->due_on)]) }}</span><b class="money">{{ $inst->formattedAmount() }}</b></div>
                    @endforeach
                </div>

                @if ($latestReceipt)
                    <div class="row" style="margin-top:12px;">
                        <a href="{{ route('receipts.pdf', $latestReceipt) }}" class="btn btn-primary"><x-icon name="file-down" :size="16" />{{ __('Baixar 2ª via em PDF') }}</a>
                        <a href="{{ route('receipts.show', $latestReceipt) }}" class="btn">{{ __('Abrir :number', ['number' => $latestReceipt->number]) }}</a>
                    </div>
                @endif
            </section>

            <section class="sheet sheet-pad">
                <div class="sheet-head"><h2>{{ __('Histórico mês a mês') }}</h2></div>
                <div class="defs">
                    @forelse ($history as $comp)
                        @php $vis = $comp->visualStatus($today); $receipts = $comp->activeReceipts; @endphp
                        <div class="def" style="align-items:center; flex-wrap:wrap;">
                            <span>
                                {{ \Illuminate\Support\Str::ucfirst($comp->referenceLabel()) }}
                                @if ($comp->isPartial()) <span class="small">({{ __('recebido :amount', ['amount' => $brl($comp->receivedCents())]) }})</span> @endif
                            </span>
                            <span class="row">
                                <x-status :key="$vis['key']" />
                                <b class="money">{{ $brl((int) $comp->amount_cents) }}</b>
                                @if ($receipts->count() > 1)
                                    @foreach ($receipts as $rec)
                                        <a class="btn btn-sm" href="{{ route('receipts.show', $rec) }}">{{ $rec->number }}</a>
                                    @endforeach
                                @elseif ($comp->receipt)
                                    <a class="btn btn-sm" href="{{ route('receipts.show', $comp->receipt) }}">{{ __('2ª via') }}</a>
                                @endif
                            </span>
                        </div>
                    @empty
                        <p class="muted">{{ __('Nenhuma competência registrada ainda.') }}</p>
                    @endforelse
                </div>
            </section>
        </div>

        @if ($latestReceipt)
            @include('receipts._paper', ['receipt' => $latestReceipt])
        @endif
    </div>
@endsection
