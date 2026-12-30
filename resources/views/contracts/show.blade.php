@extends('layouts.app', ['title' => $contract->property->nickname])

@section('content')
    @php
        $property = $contract->property;
        $isActive = $contract->isActive();
        $checklist = $contract->resolvedChecklist();
        $locale = app()->getLocale();
        $brl = fn (int $cents): string => 'R$ '.number_format($cents / 100, 2, ',', '.');
        $date = fn ($value): string => \Carbon\CarbonImmutable::parse($value)->format('d/m/Y');
        $byMonth = $yearComps->keyBy(fn ($c) => (int) \Carbon\CarbonImmutable::parse($c->reference_month)->month);
        $toneOf = fn (string $key): string => match ($key) { 'recebido', 'atraso-pago' => 'is-paid', 'atrasado' => 'is-late', 'parcial' => 'is-partial', default => 'is-due' };
        $simInitial = old('index', $contract->scheduled_adjustment_index ?? $contract->adjustment_index ?? 'IPCA');
        $indexOptions = collect($indices)->map(fn ($idx, $code) => ['value' => $code, 'label' => $idx['name'].' · +'.number_format($idx['rate'], 2, ',', '.').'%'])->values()->push(['value' => 'FIXO', 'label' => __('Valor fixo negociado')]);
        $tabs = ['overview' => __('Visão geral'), 'documents' => __('Documentos'), 'adjustment' => __('Reajuste')];
        $activeTab = match (true) {
            $errors->hasAny(['index', 'rate', 'fixed_amount', 'from_month']) => 'adjustment',
            $errors->has('ends_on') => 'overview',
            default => array_key_exists((string) request()->query('tab'), $tabs) ? (string) request()->query('tab') : 'overview',
        };
        $fromMonth = old('from_month', $contract->scheduled_from_month ? \Carbon\CarbonImmutable::parse($contract->scheduled_from_month)->format('Y-m') : ($futureMonths[0]['value'] ?? ''));
    @endphp

    <div class="page-head">
        <div class="row">
            <x-thumb :property="$property" class="thumb-md" />
            <div>
                <a class="crumb" href="{{ route('properties.index') }}"><x-icon name="chevron-left" :size="14" />{{ __('Imóveis') }}</a>
                <h1>{{ $property->nickname }}</h1>
                <p>{{ $property->address }} · {{ $property->city }}/{{ $property->state }}</p>
            </div>
        </div>
        <div class="head-actions">
            @if ($isActive)
                <x-status key="ativo" :label="__('Contrato ativo')" />
            @else
                <x-status key="cancelado" :label="__('Encerrado em :date', ['date' => $date($contract->ends_on)])" />
            @endif
            <a href="{{ route('portal.show', $contract) }}" class="btn"><x-icon name="external-link" :size="15" />{{ __('Portal do inquilino') }}</a>
            <x-menu :label="__('Mais ações do contrato')">
                <a class="menu-item" href="{{ route('contracts.edit', $contract) }}"><x-icon name="pencil" :size="16" />{{ __('Editar contrato') }}</a>
                <a class="menu-item" href="{{ route('properties.edit', $property) }}"><x-icon name="building-2" :size="16" />{{ __('Editar imóvel') }}</a>
                @if ($contract->tenant_email)
                    <form method="POST" action="{{ route('contracts.reminder', $contract) }}">
                        @csrf
                        <button type="submit" class="menu-item"><x-icon name="mail" :size="16" />{{ __('Enviar lembrete por e-mail') }}</button>
                    </form>
                @endif
            </x-menu>
        </div>
    </div>

    <div class="stack" x-data="tabs(@js($activeTab))">
        @include('partials.tabs', ['tabs' => $tabs, 'active' => $activeTab, 'label' => __('Seções do contrato')])

        <div class="stack" role="tabpanel" id="panel-overview" aria-labelledby="tab-overview" :hidden="tab !== 'overview'" @if ($activeTab !== 'overview') hidden @endif>
            <section class="sheet sheet-pad" aria-label="{{ __('O ano :year', ['year' => $year]) }}">
                <div class="sheet-head"><h2>{{ __('O ano :year', ['year' => $year]) }}</h2></div>
                <div class="year-strip">
                    @for ($m = 1; $m <= 12; $m++)
                        @php
                            $comp = $byMonth->get($m);
                            $vis = $comp?->visualStatus($today);
                            $name = \Carbon\CarbonImmutable::create($year, $m, 1)->locale($locale)->translatedFormat('M');
                            $statusIcon = ! $vis ? null : match ($vis['key']) { 'recebido', 'atraso-pago' => 'check', 'atrasado' => 'triangle-alert', 'parcial' => 'circle-dollar-sign', default => 'clock' };
                        @endphp
                        @if ($comp)
                            <a class="year-cell {{ $toneOf($vis['key']) }}" href="#row-{{ $comp->id }}" aria-label="{{ $name }}: {{ $vis['sub'] }} {{ $vis['due'] ?? '' }}">
                                <span>{{ $name }}</span>
                                <x-icon :name="$statusIcon" :size="14" />
                            </a>
                        @else
                            <span class="year-cell is-none"><span>{{ $name }}</span><span aria-hidden="true">–</span></span>
                        @endif
                    @endfor
                </div>
            </section>

            <section class="sheet sheet-pad">
                <div class="sheet-head"><h2>{{ __('Contrato') }}</h2></div>
                <div class="defs">
                    <div class="def"><span>{{ __('Inquilino') }}</span><b>{{ $contract->tenant_name }}</b></div>
                    <div class="def"><span>{{ __('Documento') }}</span><b>{{ $contract->tenant_document ?: __('Não informado') }}</b></div>
                    @if ($contract->tenant_phone)<div class="def"><span>WhatsApp</span><b class="tnum">{{ $contract->formattedPhone() }}</b></div>@endif
                    @if ($contract->tenant_email)<div class="def"><span>{{ __('E-mail') }}</span><b>{{ $contract->tenant_email }}</b></div>@endif
                    <div class="def"><span>{{ __('Aluguel mensal') }}</span><b class="money">{{ $brl((int) $contract->monthly_rent_cents) }}</b></div>
                    <div class="def"><span>{{ __('Vencimento') }}</span><b>{{ __('Todo dia :day', ['day' => str_pad((string) $contract->due_day, 2, '0', STR_PAD_LEFT)]) }}</b></div>
                    <div class="def"><span>{{ __('Início') }}</span><b class="tnum">{{ $date($contract->starts_on) }}</b></div>
                </div>

                @if ($isActive)
                    <div x-data="modal({{ $errors->has('ends_on') ? 'true' : 'false' }})" style="margin-top:18px;">
                        <button type="button" class="btn btn-danger btn-sm" @click="show($el)">{{ __('Encerrar contrato') }}</button>
                        <x-modal id="end-title" :title="__('Encerrar contrato?')" alert>
                            <form method="POST" action="{{ route('contracts.end', $contract) }}" class="stack-sm" novalidate>
                                @csrf
                                <x-field :label="__('Data de encerramento')" for="end_date" name="ends_on">
                                    <x-date id="end_date" name="ends_on" :value="old('ends_on', $today->toDateString())" :label="__('Data de encerramento')" required />
                                </x-field>
                                <p class="muted small">{{ __('O imóvel fica vago e sai dos próximos meses. Os recibos emitidos continuam válidos.') }}</p>
                                <div class="modal-foot">
                                    <button type="button" class="btn" @click="hide()">{{ __('Manter contrato') }}</button>
                                    <button type="submit" class="btn btn-danger">{{ __('Encerrar') }}</button>
                                </div>
                            </form>
                        </x-modal>
                    </div>
                @endif
            </section>

            <section class="sheet" aria-label="{{ __('Competências do contrato') }}">
                <div class="sheet-head"><h2>{{ __('Competências') }}</h2></div>
                <ul class="ledger">
                    @foreach ($contract->competencies->take(18) as $comp)
                        @php
                            $vis = $comp->visualStatus($today);
                            $reference = \Carbon\CarbonImmutable::parse($comp->reference_month)->locale($locale);
                            $refLabel = $reference->translatedFormat('M/Y');
                            $extra = $compExtras[$comp->id] ?? ['pix_payload' => '', 'pix_qr_svg' => '', 'payments_payload' => [], 'installments' => collect()];
                            $remaining = $comp->remainingCents();
                            $received = $comp->receivedCents();
                            $paidCount = count($extra['payments_payload']);
                            $installments = $extra['installments'];
                        @endphp
                        <li id="row-{{ $comp->id }}" class="line {{ $toneOf($vis['key']) }}">
                            <div class="line-main">
                                <div class="day"><b>{{ \Carbon\CarbonImmutable::parse($comp->due_on)->format('d') }}</b><span>{{ $reference->translatedFormat('M') }}</span></div>
                                <span></span>
                                <div class="who">
                                    <b>{{ \Illuminate\Support\Str::ucfirst($reference->translatedFormat('F Y')) }}</b>
                                    <span>{{ __('vence :date', ['date' => $date($comp->due_on)]) }}</span>
                                </div>
                                <div class="amount">
                                    <b class="money">{{ $brl((int) $comp->amount_cents) }}</b>
                                    @if ($comp->isPartial())
                                        <small>{{ __('recebido :amount', ['amount' => $brl($received)]) }}</small>
                                    @elseif ($comp->manually_adjusted)
                                        <small>{{ __('valor ajustado') }}</small>
                                    @endif
                                </div>
                                <div class="state"><x-status :key="$vis['key']" /><small>{{ $vis['sub'] }}</small>@isset($vis['due'])<small>{{ $vis['due'] }}</small>@endisset</div>
                                <div class="actions">
                                    @if ($remaining > 0)
                                        <button type="button" class="btn btn-sm" @click="$dispatch('kemora-receive', {
                                            action: @js(route('competencies.receive', $comp)),
                                            label: @js($property->nickname.' · '.$refLabel),
                                            subtitle: @js(__(':tenant — falta :amount', ['tenant' => $contract->tenant_name, 'amount' => $brl($remaining)])),
                                            receivedAt: @js($today->toDateString()),
                                            paymentMethod: 'pix',
                                            emitReceipt: true,
                                            remainingCents: {{ $remaining }},
                                            fixedAmount: false,
                                            pixPayload: @js($extra['pix_payload']),
                                            pixQrSvg: @js($extra['pix_qr_svg']),
                                            trigger: $el
                                        })">{{ __('Receber') }}</button>
                                    @endif
                                    @if ($comp->receipt)
                                        <a href="{{ route('receipts.show', $comp->receipt) }}" class="btn btn-sm"><x-icon name="receipt-text" :size="14" />{{ $comp->receipt->number }}</a>
                                    @elseif ($comp->isPaid())
                                        <form method="POST" action="{{ route('receipts.store', $comp) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm">{{ __('Emitir recibo') }}</button>
                                        </form>
                                    @endif

                                    @php
                                        $canInstallment = $comp->canBeInstallmented($today);
                                        $canAdjust = ! $comp->isPaid() && $paidCount === 0 && $installments->isEmpty();
                                    @endphp
                                    @if ($canInstallment || $paidCount > 0 || $canAdjust)
                                        <x-menu :label="__('Mais ações de :month', ['month' => $refLabel])">
                                            @if ($canInstallment)
                                                <button type="button" class="menu-item" @click="$dispatch('kemora-installment', {
                                                    action: @js(route('competencies.installments.store', $comp)),
                                                    label: @js($property->nickname.' · '.$refLabel),
                                                    subtitle: @js(__('Saldo em aberto: :amount', ['amount' => $brl($remaining)])),
                                                    remainingCents: {{ $remaining }},
                                                    firstDueOn: @js($defaultFirstDueOn),
                                                    trigger: $el.closest('.menu').querySelector('button')
                                                })"><x-icon name="calendar-days" :size="16" />{{ __('Parcelar') }}</button>
                                            @endif
                                            @if ($paidCount > 0)
                                                <button type="button" class="menu-item" @click="$dispatch('kemora-payments', {
                                                    label: @js($property->nickname.' · '.$refLabel),
                                                    subtitle: @js(__('Recebido :received · falta :remaining', ['received' => $brl($received), 'remaining' => $brl($remaining)])),
                                                    payments: @js($extra['payments_payload']),
                                                    trigger: $el.closest('.menu').querySelector('button')
                                                })"><x-icon name="list" :size="16" />{{ __('Ver pagamentos') }}</button>
                                            @endif
                                            @if ($canAdjust)
                                                <button type="button" class="menu-item" @click="$dispatch('kemora-adjust', {
                                                    action: @js(route('competencies.update-amount', $comp)),
                                                    label: @js($property->nickname.' · '.$refLabel),
                                                    amountBrl: @js($brl((int) $comp->amount_cents)),
                                                    adjustNote: @js($comp->adjust_note ?? ''),
                                                    trigger: $el.closest('.menu').querySelector('button')
                                                })"><x-icon name="pencil" :size="16" />{{ __('Ajustar valor') }}</button>
                                            @endif
                                        </x-menu>
                                    @endif
                                </div>
                            </div>
                            @include('partials.plan', ['installmentPix' => [], 'cancellable' => $comp->hasActiveInstallmentPlan()])
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="stack" role="tabpanel" id="panel-documents" aria-labelledby="tab-documents" :hidden="tab !== 'documents'" @if ($activeTab !== 'documents') hidden @endif>
            <section class="sheet sheet-pad">
                <div class="sheet-head"><h2>{{ __('Documentos conferidos') }}</h2></div>
                <form method="POST" action="{{ route('contracts.checklist', $contract) }}" class="stack-sm">
                    @csrf
                    @foreach ($checklist as $idx => $item)
                        <x-check name="checked[]" :value="$idx" :checked="! empty($item['ok'])" :label="__($item['label'])" />
                    @endforeach
                    <div><button type="submit" class="btn btn-sm">{{ __('Salvar documentos') }}</button></div>
                </form>
            </section>
        </div>

        <div class="stack" role="tabpanel" id="panel-adjustment" aria-labelledby="tab-adjustment" :hidden="tab !== 'adjustment'" @if ($activeTab !== 'adjustment') hidden @endif>
            <section id="simulador" class="sheet sheet-pad" x-data="simulator({{ (int) $contract->monthly_rent_cents }}, @js($indices), @js($simInitial), {{ (int) ($contract->scheduled_adjustment_cents ?? $contract->monthly_rent_cents) }})">
                <div class="sheet-head"><h2>{{ __('Simulador de reajuste') }}</h2></div>

                @if ($contract->scheduled_from_month && $contract->scheduled_adjustment_cents && \Carbon\CarbonImmutable::parse($contract->scheduled_from_month)->startOfMonth()->gt($today->startOfMonth()))
                    <div class="notice notice-ok" style="margin-bottom:12px;">
                        <x-icon name="calendar-days" />
                        <div>
                            <b>{{ __('Reajuste agendado:') }}</b>
                            {{ __(':amount a partir de :month (:index).', ['amount' => $brl((int) $contract->scheduled_adjustment_cents), 'month' => \Carbon\CarbonImmutable::parse($contract->scheduled_from_month)->locale($locale)->translatedFormat('F Y'), 'index' => $contract->scheduled_adjustment_index.($contract->scheduled_adjustment_rate !== null ? ' · '.number_format($contract->scheduled_adjustment_rate, 2, ',', '.').'%' : '')]) }}
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('contracts.schedule-adjustment', $contract) }}" class="stack-sm" novalidate>
                    @csrf
                    <x-field :label="__('Índice (referência :ref)', ['ref' => __($indices['IPCA']['ref'])])" for="sim-index" name="index">
                        <x-combo id="sim-index" name="index" :value="$simInitial" :options="$indexOptions" :label="__('Índice')" @combo-change="setMode($event.detail.value)" />
                    </x-field>
                    <div x-show="mode !== 'FIXO'">
                        <x-field :label="__('Percentual (editável)')" for="sim-rate" name="rate" :hint="__('Acumulado de 12 meses de referência. Ajuste quando houver índice oficial mais recente.')">
                            <div class="input-affix">
                                <input id="sim-rate" type="text" inputmode="decimal" class="input tnum" x-model="rate">
                                <span>%</span>
                            </div>
                        </x-field>
                        <input type="hidden" name="rate" :value="rateNumber" :disabled="mode === 'FIXO'">
                    </div>
                    <div x-show="mode === 'FIXO'" x-cloak>
                        <x-field :label="__('Novo valor negociado (R$)')" for="sim-fixed" name="fixed_amount">
                            <input id="sim-fixed" name="fixed_amount" type="text" inputmode="numeric" class="input tnum" x-model="fixed" @input="fixed = window.kemoraMasks.brl($event.target.value)" :disabled="mode !== 'FIXO'">
                        </x-field>
                    </div>

                    <div class="sim" aria-live="polite">
                        <div><span>{{ __('Atual') }}</span><b class="money">{{ $brl((int) $contract->monthly_rent_cents) }}</b></div>
                        <div><span>{{ __('Diferença') }}</span><b class="money" x-text="signed(diffCents)"></b><span x-text="diffLabel"></span></div>
                        <div><span>{{ __('Novo valor') }}</span><b class="money" x-text="money(newCents)"></b></div>
                    </div>

                    <x-field :label="__('Aplicar a partir de')" for="sim-month" name="from_month">
                        <x-combo id="sim-month" name="from_month" :value="$fromMonth" :options="$futureMonths" :label="__('Aplicar a partir de')" />
                    </x-field>
                    <div><button type="submit" class="btn">{{ __('Agendar reajuste') }}</button></div>
                </form>
            </section>
        </div>
    </div>
@endsection
