@extends('layouts.app', ['title' => 'Portal do inquilino — '.$contract->tenant_name])

@section('content')
    @php
        $heroComp = $openComp ?? $currentComp;
        $heroVisual = $heroComp?->visualStatus($today);
        $heroPaid = $currentComp && $currentComp->isPaid();
    @endphp

    <div class="page-head">
        <div>
            <div class="eyebrow">Portal do inquilino · {{ $contract->tenant_name }}</div>
            <h1>Seu aluguel, sem ligar para ninguém</h1>
            <p class="page-lead">Próximo vencimento, Pix copia e cola, recibo atual e o histórico mês a mês.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('contracts.show', $contract) }}" class="btn btn-sec btn-sm">← Voltar ao contrato</a>
        </div>
    </div>

    <div class="stack">
        {{-- Hero do portal --}}
        <section class="card portal-hero">
            <div>
                <div class="flow-label">Próximo aluguel · {{ $property->nickname }}</div>
                <div class="ph-valor tnum">
                    R$ {{ number_format(($heroComp?->amount_cents ?? $contract->monthly_rent_cents) / 100, 2, ',', '.') }}
                </div>
                <div class="ph-vence">
                    Vence dia {{ str_pad((string) $contract->due_day, 2, '0', STR_PAD_LEFT) }}
                    @if ($heroComp) de {{ mb_strtolower($heroComp->referenceLabel()) }} @endif
                    · {{ $property->nickname }} · {{ $property->address }}
                </div>
            </div>

            <div class="portal-hero-status">
                @if ($heroPaid)
                    <span class="pill p-recebido">✓ {{ mb_strtoupper($currentComp->reference_month->locale('pt_BR')->translatedFormat('F')) }} QUITADO</span>
                    <span class="muted" style="font-size:13px;">
                        Pago em {{ \Carbon\CarbonImmutable::parse($currentComp->received_at)->format('d/m/Y') }} via {{ $currentComp->paymentMethodLabel() }}
                    </span>
                @elseif ($heroVisual)
                    <span class="pill {{ $heroVisual['pill_class'] }}">{{ $heroVisual['label'] }}</span>
                    <span class="muted" style="font-size:13px;">{{ $heroVisual['sub'] }}</span>
                @endif
            </div>
        </section>

        {{-- Fix #6: grid-2--start impede esticamento vazio da coluna "Pagar o próximo", e completa com status + 2ª via PDF --}}
        <div class="grid-2 grid-2--start">
            <section class="card card-pad">
                <div class="card-head">
                    <h2>Pagar o próximo</h2>
                    <span class="pill p-aberto">PIX MANUAL</span>
                </div>

                @if ($pixPayload !== '')
                    <div class="pix-box">
                        <div class="pix-qr">{!! $pixQrSvg !!}</div>
                        <div style="min-width:0;flex:1;">
                            <strong style="font-size:13px;">Pix copia e cola</strong>
                            <div class="pix-code" id="portal-pix-code" tabindex="0" aria-label="Código Pix copia e cola">{{ $pixPayload }}</div>
                            <button type="button" class="btn btn-sec btn-sm mt-2" data-copy-text="{{ $pixPayload }}" data-copy-msg="Pix copia e cola copiado.">
                                Copiar Pix
                            </button>
                        </div>
                    </div>
                @else
                    <p class="muted" style="font-size:14px;">
                        Cadastre sua chave Pix em <a href="{{ route('account.show') }}">Conta</a> para gerar o Pix copia e cola automaticamente neste portal.
                    </p>
                @endif

                <p class="muted mt-3" style="font-size:13px;">
                    Depois de pagar, avise o locador: o recibo aparece aqui assim que ele marca o recebimento.
                </p>

                <hr class="hr">

                <div class="resumo-linha">
                    <span>Situação atual</span>
                    <b>
                        @if ($heroPaid)
                            Quitado ({{ $currentComp->paymentMethodLabel() }})
                        @else
                            Aguardando pagamento manual
                        @endif
                    </b>
                </div>
                <div class="resumo-linha">
                    <span>Chave Pix do locador</span>
                    <b>{{ $landlord->pix_key ?: 'Não cadastrada' }}</b>
                </div>

                @if ($latestReceipt)
                    <div class="row mt-4">
                        <a href="{{ route('receipts.pdf', $latestReceipt) }}" class="btn btn-sm">Baixar 2ª via em PDF</a>
                        <a href="{{ route('receipts.show', $latestReceipt) }}" class="btn btn-sec btn-sm">Abrir {{ $latestReceipt->number }}</a>
                    </div>
                @endif
            </section>

            <section class="card card-pad">
                <div class="card-head">
                    <h2>Histórico mês a mês</h2>
                </div>
                @if ($history->isEmpty())
                    <p class="muted">Nenhuma competência registrada ainda.</p>
                @else
                    @foreach ($history as $comp)
                        @php $vis = $comp->visualStatus($today); @endphp
                        <div class="resumo-linha resumo-linha--wrap">
                            <span>{{ ucfirst($comp->referenceLabel()) }}</span>
                            <span class="portal-hist-right">
                                <span class="pill {{ $vis['pill_class'] }}">{{ $vis['label'] }}</span>
                                <b class="tnum">R$ {{ number_format($comp->amount_cents / 100, 2, ',', '.') }}</b>
                                @if ($comp->receipt)
                                    <a class="btn btn-sec btn-sm" href="{{ route('receipts.show', $comp->receipt) }}">2ª via</a>
                                @endif
                            </span>
                        </div>
                    @endforeach
                @endif
            </section>
        </div>

        @if ($latestReceipt)
            @include('receipts._paper', ['receipt' => $latestReceipt])
        @endif
    </div>
@endsection
