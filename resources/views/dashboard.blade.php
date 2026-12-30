@extends('layouts.app', ['title' => __('Mês')])

@section('content')
    @php
        $brl = fn (int $cents): string => 'R$ '.number_format($cents / 100, 2, ',', '.');
        $locale = app()->getLocale();
        $monthTitle = \Illuminate\Support\Str::ucfirst($month->locale($locale)->translatedFormat('F Y'));
        $monthShort = $month->locale($locale)->translatedFormat('M/Y');
        $monthOptions = collect($monthRail)->map(fn (array $item): array => [
            'value' => $item['ym'],
            'label' => \Illuminate\Support\Str::ucfirst(\Carbon\CarbonImmutable::parse($item['ym'].'-01')->locale($locale)->translatedFormat('F Y')),
            'url' => route('dashboard', ['mes' => $item['ym']]),
        ])->all();
        $pct = $summary['due_cents'] > 0 ? min(100, (int) round($summary['received_cents'] / $summary['due_cents'] * 100)) : 0;
        $bornCompetency = $bornReceipt?->competency_id;
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ __('Aluguéis do mês') }}</h1>
            <p>{{ __(':received de :total recebidos', ['received' => $summary['received_count'], 'total' => $summary['total_count']]) }}</p>
        </div>
        <div class="monthnav">
            <a class="btn btn-quiet btn-icon" href="{{ route('dashboard', ['mes' => $previousMonth->format('Y-m')]) }}" aria-label="{{ __('Mês anterior') }}"><x-icon name="chevron-left" /></a>
            <x-combo :options="$monthOptions" :value="$month->format('Y-m')" :label="__('Mês de referência')" />
            <a class="btn btn-quiet btn-icon" href="{{ route('dashboard', ['mes' => $nextMonth->format('Y-m')]) }}" aria-label="{{ __('Próximo mês') }}"><x-icon name="chevron-right" /></a>
        </div>
    </div>

    <div class="stack" x-data="{ filter: 'all', query: '' }">
        <section class="sheet summary" aria-label="{{ __('Resumo do mês') }}">
            <div>
                <span class="k">{{ __('Recebido em :month', ['month' => $monthShort]) }}</span>
                <b class="v money">{{ $brl($summary['received_cents']) }}</b>
                <div class="meter" role="img" aria-label="{{ __(':pct% do previsto', ['pct' => $pct]) }}"><i style="width:{{ $pct }}%"></i></div>
                <span class="k">{{ __('Previsto: :amount', ['amount' => $brl($summary['due_cents'])]) }}</span>
            </div>
            <button type="button" @click="filter = filter === 'paid' ? 'all' : 'paid'" :aria-pressed="String(filter === 'paid')">
                <span class="k"><x-icon name="check" :size="14" />{{ __('Quitados') }}</span>
                <b class="v money">{{ $summary['received_count'] }}<span class="muted"> / {{ $summary['total_count'] }}</span></b>
            </button>
            <button type="button" @click="filter = filter === 'late' ? 'all' : 'late'" :aria-pressed="String(filter === 'late')">
                <span class="k"><x-icon name="triangle-alert" :size="14" />{{ __('Atrasado') }}</span>
                <b class="v money">{{ $brl($summary['late_cents']) }}</b>
            </button>
            <button type="button" @click="filter = filter === 'open' ? 'all' : 'open'" :aria-pressed="String(filter === 'open')">
                <span class="k"><x-icon name="clock" :size="14" />{{ __('A vencer') }}</span>
                <b class="v money">{{ $brl($summary['open_cents']) }}</b>
            </button>
        </section>

        @foreach ($adjustmentReminders as $reminder)
            <div class="notice">
                <x-icon name="arrow-up-down" />
                <div>
                    <b>{{ __('Aniversário de contrato próximo') }}:</b>
                    {{ __(':property · :tenant completa mais um ano em :month. Simule o reajuste antes de avisar o inquilino.', ['property' => $reminder['contract']->property->nickname, 'tenant' => $reminder['contract']->tenant_name, 'month' => $reminder['anniversary_month']->locale($locale)->translatedFormat('M/Y')]) }}
                </div>
                <a class="btn btn-sm" href="{{ route('contracts.show', [$reminder['contract'], 'tab' => 'adjustment']) }}">{{ __('Simular reajuste') }}</a>
            </div>
        @endforeach

        <section class="sheet" aria-label="{{ __('Competências do mês') }}">
            <div class="sheet-head">
                <h2>{{ __('Vencimentos') }}</h2>
                <input type="text" class="input" style="max-width:280px" x-model="query" placeholder="{{ __('Buscar imóvel ou inquilino…') }}" aria-label="{{ __('Buscar competências') }}">
            </div>

            @if (count($items) === 0)
                <div class="empty">
                    <x-icon name="calendar-days" :size="34" />
                    <b>{{ __('Nenhuma competência neste mês') }}</b>
                    <p>{{ __('Cadastre um imóvel com contrato para acompanhar os vencimentos.') }}</p>
                    @if ($vacantProperty)
                        <a href="{{ route('contracts.create', $vacantProperty) }}" class="btn">{{ __('Criar contrato') }}</a>
                    @else
                        <a href="{{ route('properties.create') }}" class="btn">{{ __('Cadastrar imóvel') }}</a>
                    @endif
                </div>
            @else
                <ul class="ledger">
                    @foreach ($items as $item)
                        @php
                            $comp = $item['competency'];
                            $contract = $item['contract'];
                            $property = $item['property'];
                            $visual = $item['visual'];
                            $isPaid = $comp->isPaid();
                            $isPartial = $comp->isPartial();
                            $isLate = ! $isPaid && \Carbon\CarbonImmutable::parse($comp->due_on)->startOfDay()->lt($today->startOfDay());
                            $tone = $isPaid ? 'is-paid' : ($isPartial ? 'is-partial' : ($isLate ? 'is-late' : 'is-due'));
                            $remaining = $item['remaining_cents'];
                            $received = $item['received_cents'];
                            $paidCount = $item['paid_payments']->count();
                            $integral = $isPaid && $paidCount <= 1;
                            $installments = $item['installments'];
                            $blob = mb_strtolower($property->nickname.' '.$contract->tenant_name.' '.$property->address);
                            $group = $isPaid ? 'paid' : ($isLate ? 'late' : 'open');
                        @endphp
                        <li id="comp-{{ $comp->id }}" class="line {{ $tone }} {{ $bornCompetency === $comp->id ? 'is-born' : '' }}"
                            x-show="(filter === 'all' || filter === '{{ $group }}') && (!query.trim() || @js($blob).includes(query.trim().toLowerCase()))">
                            <div class="line-main">
                                <div class="day">
                                    <b>{{ str_pad((string) $item['day'], 2, '0', STR_PAD_LEFT) }}</b>
                                    <span>{{ $month->locale($locale)->translatedFormat('M') }}</span>
                                </div>
                                <x-thumb :property="$property" />
                                <div class="who">
                                    <a href="{{ route('contracts.show', $contract) }}">{{ $property->nickname }}</a>
                                    <span>{{ $contract->tenant_name }} · {{ $property->address }}</span>
                                </div>
                                <div class="amount">
                                    <b class="money">{{ $brl((int) $comp->amount_cents) }}</b>
                                    @if ($isPartial)
                                        <small>{{ __('falta :amount', ['amount' => $brl($remaining)]) }}</small>
                                    @elseif ($comp->manually_adjusted)
                                        <small>{{ __('valor ajustado') }}</small>
                                    @endif
                                </div>
                                <div class="state">
                                    <x-status :key="$visual['key']" />
                                    <small>{{ $visual['sub'] }}</small>
                                    @isset($visual['due'])<small>{{ $visual['due'] }}</small>@endisset
                                </div>
                                <div class="actions">
                                    @if ($isPaid)
                                        @if ($comp->receipt)
                                            <a class="btn btn-sm" href="{{ route('receipts.show', $comp->receipt) }}"><x-icon name="receipt-text" :size="14" />{{ $comp->receipt->number }}</a>
                                        @elseif ($integral)
                                            <form method="POST" action="{{ route('receipts.store', $comp) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm">{{ __('Emitir recibo') }}</button>
                                            </form>
                                        @endif
                                    @else
                                        <button type="button" class="btn btn-sm" @click="$dispatch('kemora-receive', {
                                            action: @js(route('competencies.receive', $comp)),
                                            label: @js($property->nickname.' · '.$monthShort),
                                            subtitle: @js(__(':tenant — falta :amount', ['tenant' => $contract->tenant_name, 'amount' => $brl($remaining)])),
                                            receivedAt: @js($today->toDateString()),
                                            paymentMethod: 'pix',
                                            emitReceipt: true,
                                            remainingCents: {{ $remaining }},
                                            fixedAmount: false,
                                            pixPayload: @js($item['pix_payload']),
                                            pixQrSvg: @js($item['pix_qr_svg']),
                                            trigger: $el
                                        })">{{ __('Receber') }}</button>
                                    @endif

                                    <x-menu :label="__('Mais ações para :name', ['name' => $property->nickname])">
                                        @if (! $isPaid && $item['can_installment'])
                                            <button type="button" class="menu-item" @click="$dispatch('kemora-installment', {
                                                action: @js(route('competencies.installments.store', $comp)),
                                                label: @js($property->nickname),
                                                subtitle: @js(__('Saldo em aberto: :amount', ['amount' => $brl($remaining)])),
                                                remainingCents: {{ $remaining }},
                                                firstDueOn: @js($item['default_first_due_on']),
                                                trigger: $el.closest('.menu').querySelector('button')
                                            })"><x-icon name="calendar-days" :size="16" />{{ __('Parcelar') }}</button>
                                        @endif
                                        @if ($paidCount > 0 && ! $integral)
                                            <button type="button" class="menu-item" @click="$dispatch('kemora-payments', {
                                                label: @js($property->nickname.' · '.$monthShort),
                                                subtitle: @js(__('Recebido :received · falta :remaining', ['received' => $brl($received), 'remaining' => $brl($remaining)])),
                                                payments: @js($item['payments_payload']),
                                                trigger: $el.closest('.menu').querySelector('button')
                                            })"><x-icon name="list" :size="16" />{{ __('Ver pagamentos') }}</button>
                                        @endif
                                        @if (! $isPaid && $paidCount === 0 && ! $item['has_installments'])
                                            <button type="button" class="menu-item" @click="$dispatch('kemora-adjust', {
                                                action: @js(route('competencies.update-amount', $comp)),
                                                label: @js($property->nickname.' · '.$monthShort),
                                                amountBrl: @js($brl((int) $comp->amount_cents)),
                                                adjustNote: @js($comp->adjust_note ?? ''),
                                                trigger: $el.closest('.menu').querySelector('button')
                                            })"><x-icon name="pencil" :size="16" />{{ __('Ajustar valor') }}</button>
                                        @endif
                                        <a class="menu-item" href="{{ route('contracts.show', $contract) }}"><x-icon name="file-text" :size="16" />{{ __('Ver contrato') }}</a>
                                        <a class="menu-item" href="{{ route('portal.show', $contract) }}"><x-icon name="external-link" :size="16" />{{ __('Portal do inquilino') }}</a>
                                        @if ($integral)
                                            <hr class="menu-sep">
                                            <button type="button" class="menu-item is-danger" @click="$dispatch('kemora-confirm', {
                                                title: @js(__('Desfazer recebimento?')),
                                                message: @js(__('O recebimento de :name (:amount) volta para "a receber".', ['name' => $property->nickname, 'amount' => $brl((int) $comp->amount_cents)]).($comp->receipt ? ' '.__('O recibo :number é cancelado.', ['number' => $comp->receipt->number]) : '')),
                                                confirmLabel: @js(__('Desfazer')),
                                                danger: true,
                                                action: @js(route('competencies.undo-receive', $comp)),
                                                fields: { cancel_receipt: '1' },
                                                trigger: $el.closest('.menu').querySelector('button')
                                            })"><x-icon name="rotate-ccw" :size="16" />{{ __('Desfazer recebimento') }}</button>
                                        @endif
                                    </x-menu>
                                </div>
                            </div>

                            @include('partials.plan', ['installmentPix' => $item['installment_pix'], 'cancellable' => $item['has_installments']])
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @if ($bornReceipt)
        <div x-data="modal(true)">
            <x-modal id="born-title" :title="__('Recebimento registrado')" wide>
                <x-slot:sub><p>{{ __('Recibo :number emitido.', ['number' => $bornReceipt->number]) }}</p></x-slot:sub>
                @include('receipts._paper', ['receipt' => $bornReceipt, 'animate' => true])
                <div class="modal-foot">
                    <button type="button" class="btn" @click="hide()">{{ __('Voltar ao mês') }}</button>
                    <a href="{{ route('receipts.show', $bornReceipt) }}" class="btn btn-primary">{{ __('Abrir o recibo') }}</a>
                </div>
            </x-modal>
        </div>
    @endif
@endsection
