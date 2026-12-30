@extends('layouts.app', ['title' => __('Portal do inquilino').' — '.$contract->tenant_name])

@section('content')
    @php
        $locale = app()->getLocale();
        $brl = fn (int $cents): string => 'R$ '.number_format($cents / 100, 2, ',', '.');
        $date = fn ($value): string => \Carbon\CarbonImmutable::parse($value)->format('d/m/Y');
        $heroComp = $openComp ?? $currentComp;
        $heroVisual = $heroComp?->visualStatus($today);
        $heroPaid = $currentComp && $currentComp->isPaid() && $openComp === null;
        // O inquilino não tem conta: no acesso público, recibos também vão por link assinado.
        // Links derivados do portal público nunca vivem além do link que os abriu.
        $linkExpires = $public ? \Carbon\CarbonImmutable::createFromTimestamp((int) request()->query('expires'), 'America/Sao_Paulo') : null;
        $receiptUrl = fn ($receipt): string => $public
            ? \Illuminate\Support\Facades\URL::temporarySignedRoute('receipts.public', $linkExpires, ['receipt' => $receipt->id])
            : route('receipts.show', $receipt);
        $pdfUrl = fn ($receipt): string => $public
            ? \Illuminate\Support\Facades\URL::temporarySignedRoute('receipts.public-pdf', $linkExpires, ['receipt' => $receipt->id])
            : route('receipts.pdf', $receipt);
    @endphp

    <div @class(['public-page' => $public])>
    <div class="page-head">
        <div class="row">
            @unless ($public)<x-thumb :property="$property" class="thumb-md" />@endunless
            <div>
                @unless ($public)<a class="crumb" href="{{ route('contracts.show', $contract) }}"><x-icon name="chevron-left" :size="14" />{{ __('Voltar ao contrato') }}</a>@endunless
                <h1>{{ __('Portal do inquilino') }}</h1>
                <p>{{ $contract->tenant_name }} · {{ $property->nickname }} · {{ $property->address }}</p>
            </div>
        </div>
    </div>

    <div class="stack">
        @if ($public)
            <p class="issuer">{{ __('Link enviado por :name pela Kemora.', ['name' => $landlord->name]) }} {{ __('Válido até :date.', ['date' => $linkExpires->format('d/m/Y')]) }}</p>
        @endif
        @unless ($public)
            <section class="sheet sheet-pad">
                <div class="sheet-head"><h2>{{ __('Link do inquilino') }}</h2></div>
                <p class="muted small">{{ __('Acesso sem senha a este portal, válido até :date.', ['date' => $shareUntil->format('d/m/Y')]) }}</p>
                @include('partials.share-identity')
                <div class="pix-code" id="portal-share-url" tabindex="0" aria-label="{{ __('Link do inquilino') }}">{{ $shareUrl }}</div>
                <div class="row" style="margin-top:8px;">
                    <button type="button" class="btn btn-sm" data-copy-text="{{ $shareUrl }}" data-copy-msg="{{ __('Link copiado.') }}"><x-icon name="copy" :size="14" />{{ __('Copiar link') }}</button>
                    <a class="btn btn-sm" href="https://wa.me/?text={{ rawurlencode($shareUrl) }}" target="_blank" rel="noopener noreferrer"><x-icon name="send" :size="14" />{{ __('Enviar por WhatsApp') }}</a>
                </div>
            </section>
        @endunless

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
                @elseif (! $public)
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
                        <a href="{{ $pdfUrl($latestReceipt) }}" class="btn btn-primary"><x-icon name="file-down" :size="16" />{{ __('Baixar 2ª via em PDF') }}</a>
                        <a href="{{ $receiptUrl($latestReceipt) }}" class="btn">{{ __('Abrir :number', ['number' => $latestReceipt->number]) }}</a>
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
                                        <a class="btn btn-sm" href="{{ $receiptUrl($rec) }}">{{ $rec->number }}</a>
                                    @endforeach
                                @elseif ($comp->receipt)
                                    <a class="btn btn-sm" href="{{ $receiptUrl($comp->receipt) }}">{{ __('2ª via') }}</a>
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
    </div>
@endsection
