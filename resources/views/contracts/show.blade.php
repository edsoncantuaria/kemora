@extends('layouts.app', ['title' => $contract->property->nickname.' — Contrato'])

@section('content')
    @php
        $property = $contract->property;
        $isActive = $contract->isActive();
        $monthAbbr = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $checklist = $contract->resolvedChecklist();
    @endphp

    <div class="page-head">
        <div>
            <div class="eyebrow">Imóvel {{ str_pad((string) $propertyPosition, 2, '0', STR_PAD_LEFT) }} de {{ $userPropertiesCount }}</div>
            <h1>{{ $property->nickname }}</h1>
            <p class="page-lead">{{ $property->address }} · {{ $property->city }}/{{ $property->state }}</p>
        </div>
        <div class="head-actions">
            @if ($isActive)
                <span class="pill p-recebido">✓ CONTRATO ATIVO</span>
            @else
                <span class="pill p-cancelado">ENCERRADO EM {{ \Carbon\CarbonImmutable::parse($contract->ends_on)->format('d/m/Y') }}</span>
            @endif
            <a href="{{ route('portal.show', $contract) }}" class="btn btn-sec btn-sm">Portal do inquilino</a>
            <a href="{{ route('contracts.edit', $contract) }}" class="btn btn-sec btn-sm">Editar</a>
        </div>
    </div>

    <div class="stack">
        {{-- O ano em uma linha: 12 nós --}}
        <section class="card card-pad" aria-label="O ano em uma linha">
            <div class="card-head">
                <h2>O ano em uma linha</h2>
                <span class="muted" style="font-size:13px;">{{ $yearComps->count() }} competências de {{ $year }}</span>
            </div>
            <div class="timeline" style="margin-top:8px;">
                <div class="timeline-track timeline-track--year">
                    <div class="timeline-line"></div>
                    @foreach ($yearComps as $comp)
                        @php
                            $m = (int) \Carbon\CarbonImmutable::parse($comp->reference_month)->month;
                            $left = round((($m - 1) / 11) * 100, 1);
                            $vis = $comp->visualStatus($today);
                        @endphp
                        <a href="#row-{{ $comp->id }}"
                           class="tl-node {{ $vis['day_class'] }}"
                           style="left:{{ $left }}%;"
                           aria-label="{{ ucfirst($comp->referenceLabel()) }}: {{ $vis['label'] }}">
                            <span class="no">{{ $vis['node_mark'] }}</span>
                            <span class="dia">{{ $monthAbbr[$m - 1] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="grid-2 grid-2--start">
            {{-- Dados do contrato + checklist + encerrar --}}
            <section class="card card-pad">
                <div class="card-head">
                    <h2>Contrato</h2>
                    <a href="{{ route('properties.edit', $property) }}" class="btn btn-ghost btn-sm">Editar imóvel</a>
                </div>
                <div class="resumo-linha"><span>Inquilino</span><b>{{ $contract->tenant_name }}</b></div>
                <div class="resumo-linha"><span>Documento</span><b>{{ $contract->tenant_document ?: 'Não informado' }}</b></div>
                @if ($contract->tenant_phone)
                    <div class="resumo-linha"><span>WhatsApp</span><b class="tnum">{{ $contract->tenant_phone }}</b></div>
                @endif
                <div class="resumo-linha"><span>Aluguel mensal</span><b class="tnum">R$ {{ number_format($contract->monthly_rent_cents / 100, 2, ',', '.') }}</b></div>
                <div class="resumo-linha"><span>Vencimento</span><b>Todo dia {{ str_pad((string) $contract->due_day, 2, '0', STR_PAD_LEFT) }}</b></div>
                <div class="resumo-linha"><span>Início</span><b class="tnum">{{ \Carbon\CarbonImmutable::parse($contract->starts_on)->format('d/m/Y') }}</b></div>

                <hr class="hr">

                <h3 style="font-size:16px;" class="mb-3">
                    Checklist de documentos
                    <span class="info">
                        <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o checklist">i</button>
                        <span class="popover" hidden>Documentos conferidos na entrada do inquilino. O que falta aparece aqui até ser marcado.</span>
                    </span>
                </h3>
                <form method="POST" action="{{ route('contracts.checklist', $contract) }}" class="stack" style="gap:8px;">
                    @csrf
                    @foreach ($checklist as $idx => $item)
                        <label class="check-item">
                            <input type="checkbox" name="checked[]" value="{{ $idx }}" @checked(! empty($item['ok']))>
                            <span>{{ $item['label'] }}</span>
                        </label>
                    @endforeach
                    <div class="row mt-2">
                        <button type="submit" class="btn btn-sec btn-sm">Salvar checklist</button>
                    </div>
                </form>

                @if ($isActive)
                    <hr class="hr">
                    <div x-data="{ openEnd: false }">
                        <button type="button" class="btn btn-danger btn-sm" @click="openEnd = true">Encerrar contrato</button>

                        <div x-show="openEnd" x-cloak @keydown.escape.window="openEnd = false">
                            <div class="modal-backdrop" @click.self="openEnd = false">
                                <div class="modal-box" role="alertdialog" aria-modal="true" aria-labelledby="enc-titulo">
                                    <div class="modal-head">
                                        <h2 id="enc-titulo">Encerrar contrato?</h2>
                                        <button type="button" class="modal-close" @click="openEnd = false" aria-label="Fechar">×</button>
                                    </div>
                                    <form method="POST" action="{{ route('contracts.end', $contract) }}" class="stack" style="gap:14px;">
                                        @csrf
                                        <div class="field">
                                            <label for="ends_on">Data de encerramento</label>
                                            <input id="ends_on" name="ends_on" type="date" class="input" required value="{{ old('ends_on', $today->toDateString()) }}">
                                        </div>
                                        <p class="muted" style="font-size:13.5px;">O imóvel passa para “vago” e sai do fluxo dos próximos meses. Os recibos já emitidos continuam válidos.</p>
                                        <div class="modal-foot" style="margin-top:4px;">
                                            <button type="button" class="btn btn-sec" @click="openEnd = false">Manter contrato</button>
                                            <button type="submit" class="btn btn-danger">Sim, encerrar</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Simulador + agendamento de reajuste --}}
            <section id="simulador"
                     class="card card-pad"
                     x-data="adjustmentSimulator({{ $contract->monthly_rent_cents }}, @js($indices), @js(old('index', $contract->scheduled_adjustment_index ?? $contract->adjustment_index ?? 'IPCA')))">
                <div class="card-head">
                    <h2>Simulador de reajuste</h2>
                    <span class="pill p-aberto">IPCA · IGP-M · INPC</span>
                </div>

                <form method="POST" action="{{ route('contracts.schedule-adjustment', $contract) }}" class="stack" style="gap:14px;">
                    @csrf
                    <div class="field" @combo-change="mode = $event.detail.value; onModeChange()">
                        <label for="sim-indice">Índice (referência {{ $indices['IPCA']['ref'] }})</label>
                        <div class="combo combo--full"
                             x-data="selectCombobox(@js(collect($indices)->map(fn ($idx, $code) => ['value' => $code, 'label' => $idx['name'].' · +'.number_format($idx['rate'], 2, ',', '.').'%'])->values()->push(['value' => 'FIXO', 'label' => 'Valor fixo negociado'])->all()), @js(old('index', $contract->scheduled_adjustment_index ?? $contract->adjustment_index ?? 'IPCA')))"
                             @click.outside="close()"
                             @keydown.escape.window="if (open) close()">
                            <input type="hidden" name="index" :value="value">
                            <button type="button"
                                    id="sim-indice"
                                    class="combo-trigger"
                                    aria-haspopup="listbox"
                                    :aria-expanded="String(open)"
                                    :aria-label="'Índice: ' + currentLabel"
                                    @click="toggle()">
                                <span x-text="currentLabel"></span>
                                <span class="combo-chev" aria-hidden="true">▾</span>
                            </button>
                            <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="Índice">
                                <div class="combo-list">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button"
                                                role="option"
                                                class="combo-option"
                                                :class="{ 'is-active': String(opt.value) === String(value) }"
                                                :aria-selected="String(String(opt.value) === String(value))"
                                                @click="choose(opt.value)">
                                            <span x-text="opt.label"></span>
                                            <span class="combo-meta" x-show="String(opt.value) === String(value)">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="field" x-show="mode !== 'FIXO'">
                        <label for="sim-rate">Percentual do reajuste (% — editável)</label>
                        <input id="sim-rate" name="rate" type="number" step="0.01" min="0" max="100" class="input" x-model="rate">
                        <span class="hint">Valores de referência do acumulado 12m; ajuste se tiver índice oficial atualizado.</span>
                    </div>

                    <div class="field" x-show="mode === 'FIXO'" x-cloak>
                        <label for="sim-fixo-valor">Novo valor negociado (R$)</label>
                        <input id="sim-fixo-valor" name="fixed_amount" type="number" step="0.01" min="1" class="input" x-model="fixedAmount" placeholder="Ex.: 1950.00">
                    </div>

                    <div class="sim-fluxo">
                        <div class="sim-no">
                            <div class="l">Atual</div>
                            <div class="v tnum" x-text="formatBRL(currentCents)">R$ {{ number_format($contract->monthly_rent_cents / 100, 2, ',', '.') }}</div>
                        </div>
                        <div class="sim-seta" aria-hidden="true">→</div>
                        <div class="sim-no">
                            <div class="l">Diferença</div>
                            <div class="v tnum" x-text="formatDiff(diffCents)">+ R$ 0,00</div>
                            <div class="s" x-text="diffPctLabel">—</div>
                        </div>
                        <div class="sim-seta" aria-hidden="true">→</div>
                        <div class="sim-no novo">
                            <div class="l">Novo valor</div>
                            <div class="v tnum" x-text="formatBRL(newCents)">—</div>
                        </div>
                    </div>

                    <div class="field">
                        <label for="sim-mes">Aplicar a partir de</label>
                        <div class="combo combo--full"
                             x-data="selectCombobox(@js(collect($futureMonths)->map(fn ($fm) => ['value' => $fm['value'], 'label' => $fm['label']])->values()->all()), @js(old('from_month', $contract->scheduled_from_month ? \Carbon\CarbonImmutable::parse($contract->scheduled_from_month)->format('Y-m') : ($futureMonths[0]['value'] ?? ''))))"
                             @click.outside="close()"
                             @keydown.escape.window="if (open) close()">
                            <input type="hidden" name="from_month" :value="value">
                            <button type="button"
                                    id="sim-mes"
                                    class="combo-trigger"
                                    aria-haspopup="listbox"
                                    :aria-expanded="String(open)"
                                    :aria-label="'Aplicar a partir de: ' + currentLabel"
                                    @click="toggle()">
                                <span x-text="currentLabel"></span>
                                <span class="combo-chev" aria-hidden="true">▾</span>
                            </button>
                            <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="Aplicar a partir de">
                                <div class="combo-list">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button"
                                                role="option"
                                                class="combo-option"
                                                :class="{ 'is-active': String(opt.value) === String(value) }"
                                                :aria-selected="String(String(opt.value) === String(value))"
                                                @click="choose(opt.value)">
                                            <span x-text="opt.label"></span>
                                            <span class="combo-meta" x-show="String(opt.value) === String(value)">✓</span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($contract->scheduled_from_month && $contract->scheduled_adjustment_cents && \Carbon\CarbonImmutable::parse($contract->scheduled_from_month)->startOfMonth()->gt($today->startOfMonth()))
                        <div class="alert" style="margin:0;background:var(--accent-soft);border-color:var(--accent);">
                            <strong>Reajuste agendado:</strong>
                            <span class="tnum">R$ {{ number_format($contract->scheduled_adjustment_cents / 100, 2, ',', '.') }}</span>
                            a partir de
                            <strong>{{ ucfirst(\Carbon\CarbonImmutable::parse($contract->scheduled_from_month)->locale('pt_BR')->translatedFormat('F/Y')) }}</strong>
                            ({{ $contract->scheduled_adjustment_index }}{{ $contract->scheduled_adjustment_rate !== null ? ' · '.number_format($contract->scheduled_adjustment_rate, 2, ',', '.').'%' : '' }}).
                        </div>
                    @endif

                    <div>
                        <button type="submit" class="btn">Agendar reajuste</button>
                    </div>
                </form>
            </section>
        </div>

        {{-- Competências do contrato --}}
        <section class="card" aria-label="Competências do contrato">
            <div class="card-head" style="padding:18px 22px 0;">
                <h2>Competências</h2>
            </div>
            <div class="tabela-wrap">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Mês</th>
                            <th>Vencimento</th>
                            <th>Situação</th>
                            <th style="text-align:right;">Valor</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($contract->competencies->take(18) as $comp)
                            @php
                                $vis = $comp->visualStatus($today);
                                $refLabel = mb_strtolower(\Carbon\CarbonImmutable::parse($comp->reference_month)->locale('pt_BR')->translatedFormat('M/Y'));
                                $extra = $compExtras[$comp->id] ?? ['pix_payload' => '', 'pix_qr_svg' => '', 'payments_payload' => [], 'installments' => collect()];
                                $remCents = $comp->remainingCents();
                                $recCents = $comp->receivedCents();
                                $paidCount = count($extra['payments_payload']);
                                $canInstallment = $comp->canBeInstallmented($today);
                                $installments = $extra['installments'];
                            @endphp
                            <tr id="row-{{ $comp->id }}">
                                <td style="font-weight:700;font-family:var(--font-display);">{{ $refLabel }}</td>
                                <td class="tnum">{{ \Carbon\CarbonImmutable::parse($comp->due_on)->format('d/m/Y') }}</td>
                                <td>
                                    <span class="pill {{ $vis['pill_class'] }}">{{ $vis['label'] }}</span>
                                    <div class="pill-sub" style="margin-top:3px;">{{ $vis['sub'] }}</div>
                                </td>
                                <td class="num">
                                    R$ {{ number_format($comp->amount_cents / 100, 2, ',', '.') }}
                                    @if ($comp->isPartial())
                                        <div class="pill-sub tnum">recebido R$ {{ number_format($recCents / 100, 2, ',', '.') }}</div>
                                    @elseif ($comp->manually_adjusted)
                                        <div class="pill-sub">ajustado</div>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div class="row" style="justify-content:flex-end;gap:6px;">
                                        @if ($remCents > 0)
                                            <button type="button" class="btn btn-sm"
                                                    @click="$dispatch('zelo-receive', {
                                                        action: @js(route('competencies.receive', $comp)),
                                                        label: @js($property->nickname.' · '.$refLabel),
                                                        subtitle: @js($contract->tenant_name.' — falta R$ '.number_format($remCents / 100, 2, ',', '.')),
                                                        receivedAt: @js($today->toDateString()),
                                                        paymentMethod: 'pix',
                                                        emitReceipt: true,
                                                        remainingCents: {{ $remCents }},
                                                        fixedAmount: false,
                                                        pixPayload: @js($extra['pix_payload']),
                                                        pixQrSvg: @js($extra['pix_qr_svg']),
                                                        trigger: $el
                                                    })">
                                                Receber
                                            </button>
                                        @endif

                                        @if ($canInstallment)
                                            <button type="button" class="btn btn-sec btn-sm"
                                                    @click="$dispatch('zelo-installment', {
                                                        action: @js(route('competencies.installments.store', $comp)),
                                                        label: @js('Parcelar · '.$refLabel),
                                                        subtitle: @js('Saldo em aberto: R$ '.number_format($remCents / 100, 2, ',', '.')),
                                                        remainingCents: {{ $remCents }},
                                                        firstDueOn: @js($defaultFirstDueOn),
                                                        trigger: $el
                                                    })">
                                                Parcelar
                                            </button>
                                        @endif

                                        @if ($paidCount > 0)
                                            <button type="button" class="btn btn-ghost btn-sm"
                                                    @click="$dispatch('zelo-payments', {
                                                        label: @js($property->nickname.' · '.$refLabel),
                                                        subtitle: @js($paidCount.' pagamento(s) · recebido R$ '.number_format($recCents / 100, 2, ',', '.')),
                                                        payments: @js($extra['payments_payload']),
                                                        trigger: $el
                                                    })">
                                                Pagamentos ({{ $paidCount }})
                                            </button>
                                        @endif

                                        @if ($comp->receipt)
                                            <a href="{{ route('receipts.show', $comp->receipt) }}" class="btn btn-sec btn-sm">{{ $comp->receipt->number }}</a>
                                        @elseif ($comp->isPaid())
                                            <form method="POST" action="{{ route('receipts.store', $comp) }}" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-sec btn-sm">Emitir recibo</button>
                                            </form>
                                        @elseif ($paidCount === 0 && $installments->isEmpty())
                                            <button type="button" class="btn btn-sec btn-sm"
                                                    @click="$dispatch('zelo-adjust', {
                                                        action: @js(route('competencies.update-amount', $comp)),
                                                        label: @js('Ajustar valor · '.$refLabel),
                                                        amountBrl: @js('R$ '.number_format($comp->amount_cents / 100, 2, ',', '.')),
                                                        adjustNote: @js($comp->adjust_note ?? ''),
                                                        trigger: $el
                                                    })">
                                                Ajustar
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @if ($installments->isNotEmpty())
                                <tr>
                                    <td colspan="5" style="padding:0 16px 12px;border-top:0;">
                                        <div class="parcelas-box" style="margin:0;">
                                            <div class="parcelas-head">
                                                <span><strong>Parcelamento de {{ $refLabel }}</strong> · {{ $installments->whereNotNull('paid_on')->count() }}/{{ $installments->count() }} pagas</span>
                                                @if ($comp->hasActiveInstallmentPlan())
                                                    <button type="button" class="btn btn-ghost btn-sm"
                                                            @click="$dispatch('zelo-confirm', {
                                                                title: 'Cancelar parcelas em aberto?',
                                                                message: 'As parcelas ainda não pagas serão removidas e o saldo restante volta para a competência.',
                                                                confirmLabel: 'Cancelar plano',
                                                                cancelLabel: 'Manter plano',
                                                                danger: true,
                                                                action: @js(route('competencies.installments.cancel', $comp)),
                                                                method: 'POST',
                                                                fields: {},
                                                                trigger: $el
                                                            })">
                                                        Cancelar plano
                                                    </button>
                                                @endif
                                            </div>
                                            <div class="parcelas-lista">
                                                @foreach ($installments as $inst)
                                                    <div class="parcela-item">
                                                        <div class="parcela-info">
                                                            <b>{{ $inst->kindLabel() }}</b>
                                                            <span class="tnum">{{ $inst->formattedAmount() }}</span>
                                                            <span class="muted tnum">
                                                                @if ($inst->isPaid())
                                                                    paga em {{ \Carbon\CarbonImmutable::parse($inst->paid_on)->format('d/m/Y') }}
                                                                @else
                                                                    vence {{ \Carbon\CarbonImmutable::parse($inst->due_on)->format('d/m/Y') }}
                                                                @endif
                                                            </span>
                                                            @if ($inst->isPaid())
                                                                <span class="pill p-recebido">✓ PAGA</span>
                                                            @elseif ($inst->isOverdue($today))
                                                                <span class="pill p-vencido">! ATRASADA</span>
                                                            @else
                                                                <span class="pill p-aberto">AGENDADA</span>
                                                            @endif
                                                        </div>
                                                        <div class="parcela-acoes">
                                                            @if ($inst->isPaid())
                                                                @if ($inst->receipt)
                                                                    <a class="btn btn-sec btn-sm" href="{{ route('receipts.show', $inst->receipt) }}">{{ $inst->receipt->number }}</a>
                                                                @endif
                                                            @else
                                                                <button type="button" class="btn btn-sm"
                                                                        @click="$dispatch('zelo-receive', {
                                                                            action: @js(route('competencies.installments.pay', [$comp, $inst])),
                                                                            label: @js($inst->kindLabel().' · '.$refLabel),
                                                                            subtitle: @js($contract->tenant_name.' — '.$inst->formattedAmount()),
                                                                            receivedAt: @js($today->toDateString()),
                                                                            paymentMethod: 'pix',
                                                                            emitReceipt: true,
                                                                            remainingCents: {{ $inst->amount_cents }},
                                                                            fixedAmount: true,
                                                                            pixPayload: '',
                                                                            pixQrSvg: '',
                                                                            trigger: $el
                                                                        })">
                                                                    Baixar parcela
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
