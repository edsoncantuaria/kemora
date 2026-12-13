@extends('layouts.app', ['title' => 'Quadro do mês'])

@section('content')
    @php
        $monthTitle = ucfirst($month->locale('pt_BR')->translatedFormat('F/Y'));
        $monthNameLower = $month->locale('pt_BR')->translatedFormat('F');
        $monthShortLower = $month->locale('pt_BR')->translatedFormat('M/Y');
        $totalCents = $summary['due_cents'];
        $receivedCents = $summary['received_cents'];
        $lateCents = $summary['late_cents'];
        $openCents = $summary['open_cents'];
        $pctFlow = $totalCents > 0 ? (int) round(($receivedCents / $totalCents) * 100) : 0;
        $daysInMonth = $month->daysInMonth;
        $isCurrentMonth = $month->format('Y-m') === $today->format('Y-m');
        $todayDay = $isCurrentMonth ? (int) $today->day : null;
        $todayPct = $todayDay !== null && $daysInMonth > 1
            ? round((($todayDay - 1) / ($daysInMonth - 1)) * 100, 2)
            : ($month->lt($today->startOfMonth()) ? 100 : 0);
        $shortMonthAbbr = mb_strtolower($month->locale('pt_BR')->translatedFormat('M'));

        $monthFullNames = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];
        $monthOptions = collect($monthRail)->values()->map(function (array $mItem, int $idx) use ($monthFullNames, $month): array {
            return [
                'ym' => $mItem['ym'],
                'short' => $mItem['short'],
                'label' => ($monthFullNames[$idx + 1] ?? $mItem['short']).'/'.$month->year,
                'meta' => $mItem['received_count'].'/'.$mItem['total_count'].' pagos',
                'active' => (bool) $mItem['active'],
                'url' => route('dashboard', ['mes' => $mItem['ym']]),
            ];
        })->all();
    @endphp

    <div class="page-head">
        <div>
            <div class="eyebrow">Quadro do mês · referência {{ $today->format('d/m/Y') }}</div>
            <h1>O fluxo de {{ $monthNameLower }}</h1>
            <p class="page-lead">O dinheiro entrando ao longo do mês: cada nó da linha é um vencimento.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('properties.create') }}" class="btn">Cadastrar imóvel</a>
        </div>
    </div>

    <div class="stack" x-data="{ filter: 'todos', query: '' }">
        {{-- Barra compacta: combobox de meses + busca + chips --}}
        <div class="toolbar-bar">
            <div class="mes-nav">
                <a href="{{ route('dashboard', ['mes' => $previousMonth->format('Y-m')]) }}" class="mes-arrow" aria-label="Mês anterior">←</a>
                <div class="combo"
                     x-data="monthCombobox(@js($monthOptions))"
                     @click.outside="close()"
                     @keydown.escape.window="if (open) close()">
                    <button type="button"
                            class="combo-trigger"
                            aria-haspopup="listbox"
                            :aria-expanded="String(open)"
                            aria-label="Selecionar mês: {{ $monthTitle }}"
                            @click="toggle()">
                        <span class="mes-titulo" aria-live="polite">{{ $monthTitle }}</span>
                        <span class="combo-chev" aria-hidden="true">▾</span>
                    </button>
                    <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-label="Meses de {{ $month->year }}">
                        <input type="search"
                               class="combo-search"
                               x-ref="search"
                               x-model="query"
                               placeholder="Filtrar mês…"
                               aria-label="Filtrar mês">
                        <div class="combo-list">
                            <template x-for="m in filtered" :key="m.ym">
                                <a :href="m.url"
                                   role="option"
                                   class="combo-option"
                                   :class="{ 'is-active': m.active }"
                                   :aria-selected="String(m.active)">
                                    <span x-text="m.label"></span>
                                    <span class="combo-meta tnum" x-text="m.meta"></span>
                                </a>
                            </template>
                            <div class="combo-empty" x-show="filtered.length === 0">Nenhum mês encontrado.</div>
                        </div>
                    </div>
                </div>
                <a href="{{ route('dashboard', ['mes' => $nextMonth->format('Y-m')]) }}" class="mes-arrow" aria-label="Próximo mês">→</a>
            </div>

            <div class="toolbar-group">
                <input type="search"
                       class="input toolbar-search"
                       x-model="query"
                       placeholder="Buscar imóvel ou inquilino…"
                       aria-label="Buscar competências">
                <div class="chips" role="group" aria-label="Filtrar competências">
                    <button type="button" class="chip" :class="{ 'ativo': filter === 'todos' }" :aria-pressed="String(filter === 'todos')" @click="filter = 'todos'">Todos</button>
                    <button type="button" class="chip" :class="{ 'ativo': filter === 'aberto' }" :aria-pressed="String(filter === 'aberto')" @click="filter = 'aberto'">A receber</button>
                    <button type="button" class="chip" :class="{ 'ativo': filter === 'atrasados' }" :aria-pressed="String(filter === 'atrasados')" @click="filter = 'atrasados'">Atrasados</button>
                    <button type="button" class="chip" :class="{ 'ativo': filter === 'recebidos' }" :aria-pressed="String(filter === 'recebidos')" @click="filter = 'recebidos'">Recebidos</button>
                </div>
            </div>
        </div>

        {{-- Linha do tempo única do mês (assinatura do domínio) --}}
        <section class="card flow" aria-label="Linha do tempo do mês">
            <div class="flow-top">
                <div>
                    <div class="flow-label">Já entrou em {{ $monthShortLower }}</div>
                    <div class="flow-big tnum" style="font-size:24px;margin-top:6px;">
                        <span class="cur">R$</span><span data-countup="{{ $receivedCents }}">{{ number_format($receivedCents / 100, 2, ',', '.') }}</span>
                    </div>
                </div>
                <div class="flow-top-right">
                    <div class="flow-label">Previsto no mês</div>
                    <div class="flow-big tnum" style="font-size:18px;margin-top:8px;">R$ {{ number_format($totalCents / 100, 2, ',', '.') }}</div>
                    <div class="muted" style="font-size:13px;margin-top:2px;">{{ $summary['received_count'] }} de {{ $summary['total_count'] }} imóveis · {{ $pctFlow }}% do fluxo</div>
                </div>
            </div>

            <div class="timeline">
                <div class="timeline-track">
                    <div class="timeline-line"></div>
                    <div class="timeline-fill" style="width:{{ $todayPct }}%;"></div>
                    @if ($todayDay !== null)
                        <div class="timeline-today" style="left:{{ $todayPct }}%;"><i>HOJE · DIA {{ $todayDay }}</i></div>
                    @endif
                    @foreach ($items as $item)
                        <a href="#comp-{{ $item['competency']->id }}"
                           class="tl-node {{ $item['visual']['day_class'] }}"
                           style="left:{{ $item['node_left_pct'] }}%;"
                           aria-label="{{ $item['property']->nickname }}: {{ $item['visual']['label'] }}, vence dia {{ $item['day'] }}">
                            <span class="no">{{ $item['visual']['node_mark'] }}</span>
                            <span class="dia"><span class="dia-prefix">dia </span>{{ $item['day'] }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="timeline-scale">
                    <span>dia 1</span>
                    <span>{{ $monthNameLower }} de {{ $month->year }}</span>
                    <span>dia {{ $daysInMonth }}</span>
                </div>
            </div>

            <div class="timeline-stats" role="group" aria-label="Resumo clicável do mês">
                <button type="button"
                        class="tl-stat"
                        :class="{ 'is-active': filter === 'recebidos' }"
                        @click="filter = filter === 'recebidos' ? 'todos' : 'recebidos'">
                    <i class="leg-swatch recebido" aria-hidden="true"></i>
                    Recebido · <b class="tnum">R$ {{ number_format($receivedCents / 100, 2, ',', '.') }}</b>
                </button>
                <button type="button"
                        class="tl-stat {{ $lateCents > 0 ? 'is-late' : '' }}"
                        :class="{ 'is-active': filter === 'atrasados' }"
                        @click="filter = filter === 'atrasados' ? 'todos' : 'atrasados'">
                    <i class="leg-swatch atrasado" aria-hidden="true"></i>
                    Atrasado · <b class="tnum">R$ {{ number_format($lateCents / 100, 2, ',', '.') }}</b>
                </button>
                <button type="button"
                        class="tl-stat"
                        :class="{ 'is-active': filter === 'aberto' }"
                        @click="filter = filter === 'aberto' ? 'todos' : 'aberto'">
                    <i class="leg-swatch aberto" aria-hidden="true"></i>
                    A vencer · <b class="tnum">R$ {{ number_format($openCents / 100, 2, ',', '.') }}</b>
                </button>
            </div>
        </section>

        {{-- Lembrete de aniversário de contrato --}}
        @foreach ($adjustmentReminders as $reminder)
            @php
                $remContract = $reminder['contract'];
                $remMonthLabel = mb_strtolower($reminder['anniversary_month']->locale('pt_BR')->translatedFormat('M/Y'));
            @endphp
            <aside class="lembrete" aria-label="Lembrete de reajuste">
                <span class="ico" aria-hidden="true">↗</span>
                <p>
                    <b>Aniversário de contrato próximo:</b> {{ $remContract->property->nickname }} · {{ $remContract->tenant_name }} completa 12 meses em <b>{{ $remMonthLabel }}</b>. Simule o reajuste antes de avisar o inquilino.
                </p>
                <a href="{{ route('contracts.show', $remContract) }}#simulador" class="btn btn-sec btn-sm">Simular reajuste</a>
            </aside>
        @endforeach

        {{-- Quem paga quando --}}
        <section class="card" aria-label="Competências do mês">
            <div class="card-head" style="padding:16px 20px 0;">
                <h2>
                    Quem paga quando
                    <span class="info">
                        <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre recebimentos">i</button>
                        <span class="popover" hidden>Aceita recebimento integral, parcial (com saldo restante) e parcelamento de atrasados em até 12x, com recibo numerado por pagamento.</span>
                    </span>
                </h2>
                <span class="muted" style="font-size:11.5px;letter-spacing:0.05em;font-weight:600;">INTEGRAL · PARCIAL · PARCELADO</span>
            </div>

            @if (count($items) === 0)
                <div class="empty-state">
                    <p>Nenhuma competência neste mês. Cadastre um imóvel e contrato para iniciar a linha do tempo.</p>
                    <a href="{{ route('properties.create') }}" class="btn">Cadastrar imóvel</a>
                </div>
            @else
                <div class="fluxo-lista">
                    @foreach ($items as $item)
                        @php
                            $comp = $item['competency'];
                            $contract = $item['contract'];
                            $property = $item['property'];
                            $visual = $item['visual'];
                            $isPaid = $comp->isPaid();
                            $isPartial = $comp->isPartial();
                            $isLate = $item['status'] === \App\Models\Competency::STATUS_LATE
                                || ($isPartial && \Carbon\CarbonImmutable::parse($comp->due_on)->startOfDay()->lt($today->startOfDay()));
                            $dayFormatted = str_pad((string) $item['day'], 2, '0', STR_PAD_LEFT);
                            $remainingCents = $item['remaining_cents'];
                            $receivedItemCents = $item['received_cents'];
                            $paidCount = $item['paid_payments']->count();
                            $isSingleIntegralPaid = $isPaid && $paidCount <= 1;
                            $installments = $item['installments'];
                            $rowSearchBlob = mb_strtolower(implode(' ', array_filter([
                                $property->nickname,
                                $contract->tenant_name,
                                $property->address,
                            ])));
                        @endphp
                        <div id="comp-{{ $comp->id }}"
                             x-show="(filter === 'todos' || (filter === 'recebidos' && {{ $isPaid ? 'true' : 'false' }}) || (filter === 'aberto' && {{ ! $isPaid ? 'true' : 'false' }}) || (filter === 'atrasados' && {{ $isLate ? 'true' : 'false' }})) && (!query.trim() || @js($rowSearchBlob).includes(query.trim().toLowerCase()))">
                            <div class="fluxo-row">
                                <div class="fluxo-dia {{ $visual['day_class'] }}" aria-hidden="true">
                                    <b>{{ $dayFormatted }}</b>
                                    <span>{{ $shortMonthAbbr }}</span>
                                </div>

                                <div class="fluxo-quem">
                                    <b><a href="{{ route('contracts.show', $contract) }}" style="color:var(--ink);">{{ $property->nickname }}</a></b>
                                    <span>{{ $contract->tenant_name }} · {{ $property->address }}</span>
                                </div>

                                <div class="fluxo-valor">
                                    <b class="tnum">R$ {{ number_format($comp->amount_cents / 100, 2, ',', '.') }}</b>
                                    @if ($isPartial)
                                        <span>recebido R$ {{ number_format($receivedItemCents / 100, 2, ',', '.') }} · falta R$ {{ number_format($remainingCents / 100, 2, ',', '.') }}</span>
                                    @else
                                        <span>{{ $comp->manually_adjusted ? 'valor ajustado · ' : '' }}vence dia {{ $item['day'] }}</span>
                                    @endif
                                </div>

                                <div class="fluxo-status">
                                    <span class="pill {{ $visual['pill_class'] }}">{{ $visual['label'] }}</span>
                                    <span class="pill-sub">{{ $visual['sub'] }}</span>
                                </div>

                                <div class="fluxo-acoes">
                                    @if ($isPaid)
                                        @if ($comp->receipt)
                                            <a class="btn btn-sec btn-sm" href="{{ route('receipts.show', $comp->receipt) }}">Recibo {{ $comp->receipt->number }}</a>
                                        @elseif ($isSingleIntegralPaid)
                                            <form method="POST" action="{{ route('receipts.store', $comp) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sec btn-sm">Emitir recibo</button>
                                            </form>
                                        @endif
                                    @else
                                        <button type="button" class="btn btn-sm"
                                                @click="$dispatch('zelo-receive', {
                                                    action: @js(route('competencies.receive', $comp)),
                                                    label: @js($property->nickname.' · '.$monthShortLower),
                                                    subtitle: @js($contract->tenant_name.' — falta R$ '.number_format($remainingCents / 100, 2, ',', '.')),
                                                    receivedAt: @js($today->toDateString()),
                                                    paymentMethod: 'pix',
                                                    emitReceipt: true,
                                                    remainingCents: {{ $remainingCents }},
                                                    fixedAmount: false,
                                                    pixPayload: @js($item['pix_payload']),
                                                    pixQrSvg: @js($item['pix_qr_svg']),
                                                    trigger: $el
                                                })">
                                            {{ $isPartial ? 'Receber' : 'Marcar recebido' }}
                                        </button>
                                    @endif

                                    <div class="row-menu"
                                         x-data="rowMenu()"
                                         @click.outside="close()"
                                         @keydown.escape.window="if (open) close()">
                                        <button type="button"
                                                class="row-menu-btn"
                                                aria-haspopup="menu"
                                                :aria-expanded="String(open)"
                                                aria-label="Mais ações para {{ $property->nickname }}"
                                                @click="toggle()">···</button>

                                        <div class="row-menu-pop" x-show="open" x-cloak role="menu">
                                            @if (! $isPaid && $item['can_installment'])
                                                <button type="button"
                                                        class="row-menu-item"
                                                        role="menuitem"
                                                        @click="close(); $dispatch('zelo-installment', {
                                                            action: @js(route('competencies.installments.store', $comp)),
                                                            label: @js('Parcelar · '.$property->nickname),
                                                            subtitle: @js('Saldo em aberto: R$ '.number_format($remainingCents / 100, 2, ',', '.')),
                                                            remainingCents: {{ $remainingCents }},
                                                            firstDueOn: @js($item['default_first_due_on']),
                                                            trigger: $el
                                                        })">
                                                    Parcelar
                                                </button>
                                            @endif

                                            @if ($paidCount > 0 && (! $isPaid || ! $isSingleIntegralPaid))
                                                <button type="button"
                                                        class="row-menu-item"
                                                        role="menuitem"
                                                        @click="close(); $dispatch('zelo-payments', {
                                                            label: @js($property->nickname.' · '.$monthShortLower),
                                                            subtitle: @js($isPaid ? $paidCount.' pagamentos registrados · total R$ '.number_format($comp->amount_cents / 100, 2, ',', '.') : 'Recebido R$ '.number_format($receivedItemCents / 100, 2, ',', '.').' · falta R$ '.number_format($remainingCents / 100, 2, ',', '.')),
                                                            payments: @js($item['payments_payload']),
                                                            trigger: $el
                                                        })">
                                                    Pagamentos ({{ $paidCount }})
                                                </button>
                                            @endif

                                            @if (! $isPaid && $paidCount === 0 && ! $item['has_installments'])
                                                <button type="button"
                                                        class="row-menu-item"
                                                        role="menuitem"
                                                        @click="close(); $dispatch('zelo-adjust', {
                                                            action: @js(route('competencies.update-amount', $comp)),
                                                            label: @js('Ajustar valor · '.$property->nickname),
                                                            amountBrl: @js('R$ '.number_format($comp->amount_cents / 100, 2, ',', '.')),
                                                            adjustNote: @js($comp->adjust_note ?? ''),
                                                            trigger: $el
                                                        })">
                                                    Ajustar valor
                                                </button>
                                            @endif

                                            <a class="row-menu-item" role="menuitem" href="{{ route('contracts.show', $contract) }}">Ver contrato</a>
                                            <a class="row-menu-item" role="menuitem" href="{{ route('portal.show', $contract) }}">Portal do inquilino</a>

                                            @if ($isPaid && $isSingleIntegralPaid)
                                                <hr class="row-menu-sep">
                                                <button type="button"
                                                        class="row-menu-item is-danger"
                                                        role="menuitem"
                                                        @click="close(); $dispatch('zelo-confirm', {
                                                            title: 'Desfazer recebimento?',
                                                            message: @js('O recebimento de '.$property->nickname.' (R$ '.number_format($comp->amount_cents / 100, 2, ',', '.').') volta para "a receber"'.($comp->receipt ? ' e o recibo '.$comp->receipt->number.' é cancelado.' : '.')),
                                                            confirmLabel: 'Sim, desfazer',
                                                            cancelLabel: 'Manter recebido',
                                                            danger: true,
                                                            action: @js(route('competencies.undo-receive', $comp)),
                                                            method: 'POST',
                                                            fields: { cancel_receipt: '1' },
                                                            trigger: $el
                                                        })">
                                                    Desfazer recebimento
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if ($installments->isNotEmpty())
                                <div class="parcelas-box" aria-label="Parcelamento de {{ $property->nickname }}">
                                    <div class="parcelas-head">
                                        <span><strong>Parcelamento</strong> · {{ $installments->whereNotNull('paid_on')->count() }}/{{ $installments->count() }} pagas</span>
                                        @if ($item['has_installments'])
                                            <button type="button" class="btn btn-ghost btn-sm"
                                                    @click="$dispatch('zelo-confirm', {
                                                        title: 'Cancelar parcelas em aberto?',
                                                        message: 'As parcelas ainda não pagas serão removidas e o saldo restante volta para a competência. Parcelas já pagas e seus recibos são mantidos.',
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
                                            @php
                                                $instPaid = $inst->isPaid();
                                                $instOverdue = $inst->isOverdue($today);
                                                $instPix = $item['installment_pix'][$inst->id] ?? ['payload' => '', 'svg' => ''];
                                            @endphp
                                            <div class="parcela-item">
                                                <div class="parcela-info">
                                                    <b>{{ $inst->kindLabel() }}</b>
                                                    <span class="tnum">{{ $inst->formattedAmount() }}</span>
                                                    <span class="muted tnum">
                                                        @if ($instPaid)
                                                            paga em {{ \Carbon\CarbonImmutable::parse($inst->paid_on)->format('d/m/Y') }} · {{ $inst->paymentMethodLabel() }}
                                                        @else
                                                            vence {{ \Carbon\CarbonImmutable::parse($inst->due_on)->format('d/m/Y') }}
                                                        @endif
                                                    </span>
                                                    @if ($instPaid)
                                                        <span class="pill p-recebido">✓ PAGA</span>
                                                    @elseif ($instOverdue)
                                                        <span class="pill p-vencido">! ATRASADA</span>
                                                    @else
                                                        <span class="pill p-aberto">AGENDADA</span>
                                                    @endif
                                                </div>
                                                <div class="parcela-acoes">
                                                    @if ($instPaid)
                                                        @if ($inst->receipt)
                                                            <a class="btn btn-sec btn-sm" href="{{ route('receipts.show', $inst->receipt) }}">Recibo {{ $inst->receipt->number }}</a>
                                                        @else
                                                            <form method="POST" action="{{ route('receipts.store', $comp) }}" style="display:inline;">
                                                                @csrf
                                                                <input type="hidden" name="payment_id" value="{{ $inst->id }}">
                                                                <button type="submit" class="btn btn-sec btn-sm">Emitir recibo</button>
                                                            </form>
                                                        @endif
                                                    @else
                                                        <button type="button" class="btn btn-sm"
                                                                @click="$dispatch('zelo-receive', {
                                                                    action: @js(route('competencies.installments.pay', [$comp, $inst])),
                                                                    label: @js($inst->kindLabel().' · '.$property->nickname),
                                                                    subtitle: @js($contract->tenant_name.' — '.$inst->formattedAmount()),
                                                                    receivedAt: @js($today->toDateString()),
                                                                    paymentMethod: 'pix',
                                                                    emitReceipt: true,
                                                                    remainingCents: {{ $inst->amount_cents }},
                                                                    fixedAmount: true,
                                                                    pixPayload: @js($instPix['payload']),
                                                                    pixQrSvg: @js($instPix['svg']),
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
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- Modal: recibo nascido no fluxo após marcar recebido --}}
    @if ($bornReceipt)
        <div x-data="{ open: true }" x-show="open" @keydown.escape.window="open = false">
            <div class="modal-backdrop" @click.self="open = false">
                <div class="modal-box modal-box--wide" role="dialog" aria-modal="true" aria-labelledby="born-receipt-title">
                    <div class="modal-head">
                        <div>
                            <div class="eyebrow" style="margin-bottom:2px;">Recibo emitido no fluxo</div>
                            <h2 id="born-receipt-title">Recebimento registrado</h2>
                        </div>
                        <button type="button" class="modal-close" @click="open = false" aria-label="Fechar">×</button>
                    </div>
                    @include('receipts._paper', ['receipt' => $bornReceipt, 'animate' => true])
                    <div class="modal-foot">
                        <button type="button" class="btn btn-sec" @click="open = false">Voltar ao quadro</button>
                        <a href="{{ route('receipts.show', $bornReceipt) }}" class="btn">Abrir página do recibo</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
