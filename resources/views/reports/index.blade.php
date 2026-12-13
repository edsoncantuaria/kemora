@extends('layouts.app', ['title' => 'Relatórios'])

@section('content')
    @php
        $carneMonthShort = mb_strtolower($carneMonth->locale('pt_BR')->translatedFormat('M/Y'));
        $carneMonthFull = mb_strtolower($carneMonth->locale('pt_BR')->translatedFormat('F'));
        $firstPropertyId = $properties->first()?->id;
        $propertyOptions = $properties->map(fn ($p) => ['value' => (string) $p->id, 'label' => $p->nickname])->values()->all();
        $categoryOptions = collect(\App\Models\Expense::CATEGORIES)->map(fn ($c) => ['value' => $c, 'label' => $c])->values()->all();
        $openExpenseModalOnLoad = $errors->hasAny(['amount', 'description', 'spent_on', 'category']);
    @endphp

    <div x-data="expenseModal({{ $openExpenseModalOnLoad ? 'true' : 'false' }})"
         @keydown.escape.window="if (open) closeModal()">
        <div class="page-head">
            <div>
                <div class="eyebrow">Relatórios · {{ $year }}</div>
                <h1>O ano em números</h1>
                <p class="page-lead">Receita, despesas, lucro real por imóvel e a estimativa do carnê-leão.</p>
            </div>
            <div class="head-actions">
                @if ($properties->isNotEmpty())
                    <button type="button" class="btn" @click="openModal($el)">Lançar despesa</button>
                @endif
                <div class="row-menu"
                     x-data="rowMenu()"
                     @click.outside="close()"
                     @keydown.escape.window="if (open) close()">
                    <button type="button"
                            class="row-menu-btn"
                            aria-haspopup="menu"
                            :aria-expanded="String(open)"
                            aria-label="Mais ações de relatórios"
                            @click="toggle()">···</button>
                    <div class="row-menu-pop" x-show="open" x-cloak role="menu">
                        <a class="row-menu-item" role="menuitem" href="{{ route('export.csv', ['ano' => $year]) }}">Exportar CSV</a>
                        <a class="row-menu-item" role="menuitem" href="{{ route('export.backup') }}">Backup JSON</a>
                    </div>
                </div>
            </div>
        </div>

    <div class="stack">
        {{-- KPIs --}}
        <div class="kpi-row">
            <div class="card kpi">
                <div class="l">Recebido em {{ $year }}</div>
                <div class="v tnum">R$ {{ number_format($totalReceivedCents / 100, 2, ',', '.') }}</div>
                <div class="s">
                    A receber (restos): <b class="tnum">R$ {{ number_format($remainingYearCents / 100, 2, ',', '.') }}</b>
                    @if ($scheduledInstallmentsCents > 0)
                        — dos quais <b class="tnum">R$ {{ number_format($scheduledInstallmentsCents / 100, 2, ',', '.') }}</b> em parcelas a vencer
                    @endif
                </div>
            </div>
            <div class="card kpi">
                <div class="l">Despesas em {{ $year }}</div>
                <div class="v tnum">R$ {{ number_format($totalExpensesCents / 100, 2, ',', '.') }}</div>
                <div class="s">IPTU, condomínio e manutenção</div>
            </div>
            <div class="card kpi">
                <div class="l">Lucro real</div>
                <div class="v tnum">{{ $netProfitCents < 0 ? '-R$ ' . number_format(abs($netProfitCents) / 100, 2, ',', '.') : 'R$ ' . number_format($netProfitCents / 100, 2, ',', '.') }}</div>
                <div class="s">Receita menos despesas</div>
            </div>
            <div class="card kpi">
                <div class="l">Recibos</div>
                <div class="v tnum">{{ $activeReceipts }} de {{ $totalReceipts }}</div>
                <div class="s">ativos · {{ $cancelledReceipts }} {{ $cancelledReceipts === 1 ? 'cancelado' : 'cancelados' }} · sequência intacta</div>
            </div>
        </div>

        {{-- Barras por mês --}}
        <section class="card card-pad" aria-label="Recebido por mês">
            <div class="card-head">
                <h2>Recebido por mês</h2>
                <span class="pill p-atraso">{{ mb_strtoupper($carneMonth->locale('pt_BR')->translatedFormat('M')) }} · PARCIAL</span>
            </div>
            <div class="barras">
                @foreach ($monthlyBars as $bar)
                    @php
                        $heightPx = $bar['received_cents'] > 0
                            ? max(6, (int) round(($bar['received_cents'] / $maxMonthCents) * 130))
                            : 4;
                    @endphp
                    <div class="barra-col {{ $bar['is_current'] ? 'atual' : '' }}">
                        <span class="bv tnum">
                            @if ($bar['received_cents'] >= 100000)
                                R$ {{ number_format($bar['received_cents'] / 100, 0, ',', '.') }}
                            @endif
                        </span>
                        <div class="barra {{ $bar['is_current'] ? 'atual' : '' }}"
                             style="height:{{ $heightPx }}px;"
                             title="{{ $bar['label'] }}: R$ {{ number_format($bar['received_cents'] / 100, 2, ',', '.') }}"></div>
                        <span class="bm">{{ $bar['short'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Lucro real por imóvel + Carnê-leão estimado --}}
        <div class="grid-2 grid-2--start">
            <section class="card card-pad">
                <div class="card-head">
                    <h2>Lucro real por imóvel</h2>
                </div>
                @if (count($byProperty) === 0)
                    <p class="muted">Nenhum imóvel cadastrado.</p>
                @else
                    @foreach ($byProperty as $row)
                        <div class="resumo-linha resumo-linha--wrap">
                            <span>{{ $row['property']->nickname }}@if($row['tenant_name']) · {{ $row['tenant_name'] }}@endif</span>
                            <b class="tnum">
                                R$ {{ number_format($row['received_cents'] / 100, 2, ',', '.') }}
                                − R$ {{ number_format($row['expenses_cents'] / 100, 2, ',', '.') }}
                                = {{ $row['net_cents'] < 0 ? '-R$ ' . number_format(abs($row['net_cents']) / 100, 2, ',', '.') : 'R$ ' . number_format($row['net_cents'] / 100, 2, ',', '.') }}
                            </b>
                        </div>
                    @endforeach
                @endif
            </section>

            <section class="card card-pad">
                <div class="card-head">
                    <h2>
                        Carnê-leão estimado · {{ $carneMonthShort }}
                        <span class="info">
                            <button type="button" class="info-btn" aria-expanded="false" aria-label="Sobre o carnê-leão">i</button>
                            <span class="popover" hidden>Estimativa simplificada só para organização com o contador. O Zelo não calcula IR oficial nem declara imposto por você.</span>
                        </span>
                    </h2>
                </div>
                <div class="resumo-linha">
                    <span>Base tributável (receita − dedutíveis)</span>
                    <b class="tnum">R$ {{ number_format($carneLeao['base_cents'] / 100, 2, ',', '.') }}</b>
                </div>
                <div class="resumo-linha">
                    <span>Alíquota aplicada</span>
                    <b>27,5% − R$ 896,00</b>
                </div>
                <div class="resumo-linha">
                    <span><b>Estimativa do mês</b></span>
                    <b class="tnum" style="font-size:19px;">R$ {{ number_format($carneLeao['estimated_tax_cents'] / 100, 2, ',', '.') }}</b>
                </div>
                <p class="muted mt-3" style="font-size:13px;">
                    Estimativa (não é cálculo oficial): receita de {{ $carneMonthFull }} R$ {{ number_format($carneLeao['revenue_cents'] / 100, 2, ',', '.') }} menos R$ {{ number_format($carneLeao['deductible_cents'] / 100, 2, ',', '.') }} dedutíveis.
                </p>
            </section>
        </div>

        {{-- Despesas por imóvel --}}
        <section class="card card-pad">
            <div class="card-head">
                <h2>Despesas por imóvel</h2>
            </div>

            @if ($expenses->isEmpty())
                <div class="empty-state">
                    <p>Nenhuma despesa lançada em {{ $year }}.</p>
                    @if ($properties->isNotEmpty())
                        <button type="button" class="btn" @click="openModal($el)">Lançar despesa</button>
                    @endif
                </div>
            @else
                <div>
                    @foreach ($expenses as $expense)
                        <div class="resumo-linha resumo-linha--wrap">
                            <span>
                                <span class="tnum">{{ \Carbon\CarbonImmutable::parse($expense->spent_on)->format('d/m/Y') }}</span>
                                · {{ $expense->property->nickname }}
                                · {{ $expense->category }} — {{ $expense->description }}
                            </span>
                            <b class="tnum">− R$ {{ number_format($expense->amount_cents / 100, 2, ',', '.') }}</b>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @if ($properties->isNotEmpty())
        <dialog class="modal-native" x-ref="dialog" @cancel="onCancel($event)" aria-labelledby="expense-modal-title">
            <div class="modal-backdrop is-sheet" @click.self="closeModal()">
                <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="expense-modal-title">
                    <div class="modal-head">
                        <div>
                            <div class="eyebrow" style="margin-bottom:4px;">Despesa de imóvel</div>
                            <h2 id="expense-modal-title">Lançar despesa</h2>
                        </div>
                        <button type="button" class="modal-close" @click="closeModal()" aria-label="Fechar">×</button>
                    </div>
                    <form method="POST"
                          x-data="{ propertyId: @js((string) old('property_id', $firstPropertyId)), baseUrl: @js(url('/imoveis')) }"
                          :action="`${baseUrl}/${propertyId}/despesas`"
                          class="stack"
                          style="gap:14px;">
                        @csrf
                        <div class="form-grid">
                            <div class="field">
                                <span class="label" id="desp-imovel-label">Imóvel</span>
                                <div class="combo combo--full"
                                     x-data="selectCombobox(@js($propertyOptions), @js((string) old('property_id', $firstPropertyId)))"
                                     @combo-change="propertyId = $event.detail.value"
                                     @click.outside="close()"
                                     @keydown.escape.stop="if (open) close()">
                                    <input type="hidden" name="property_id" :value="value">
                                    <button type="button"
                                            class="combo-trigger"
                                            :aria-label="`Imóvel: ${currentLabel}`"
                                            aria-haspopup="listbox"
                                            :aria-expanded="String(open)"
                                            @click="toggle()">
                                        <span x-text="currentLabel"></span>
                                        <span class="combo-chev" aria-hidden="true">▾</span>
                                    </button>
                                    <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-labelledby="desp-imovel-label">
                                        <div class="combo-list">
                                            <template x-for="opt in options" :key="opt.value">
                                                <button type="button"
                                                        role="option"
                                                        class="combo-option"
                                                        :class="{ 'is-active': opt.value === value }"
                                                        :aria-selected="String(opt.value === value)"
                                                        @click="choose(opt.value)"
                                                        x-text="opt.label"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="field">
                                <span class="label" id="desp-categoria-label">Categoria</span>
                                <div class="combo combo--full"
                                     x-data="selectCombobox(@js($categoryOptions), @js(old('category', \App\Models\Expense::CATEGORIES[0])))"
                                     @click.outside="close()"
                                     @keydown.escape.stop="if (open) close()">
                                    <input type="hidden" name="category" :value="value">
                                    <button type="button"
                                            class="combo-trigger"
                                            :aria-label="`Categoria: ${currentLabel}`"
                                            aria-haspopup="listbox"
                                            :aria-expanded="String(open)"
                                            @click="toggle()">
                                        <span x-text="currentLabel"></span>
                                        <span class="combo-chev" aria-hidden="true">▾</span>
                                    </button>
                                    <div class="combo-panel" x-show="open" x-cloak role="listbox" aria-labelledby="desp-categoria-label">
                                        <div class="combo-list">
                                            <template x-for="opt in options" :key="opt.value">
                                                <button type="button"
                                                        role="option"
                                                        class="combo-option"
                                                        :class="{ 'is-active': opt.value === value }"
                                                        :aria-selected="String(opt.value === value)"
                                                        @click="choose(opt.value)"
                                                        x-text="opt.label"></button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label for="desp-data">Data</label>
                                <input id="desp-data" name="spent_on" type="date" class="input" required value="{{ old('spent_on', $today->toDateString()) }}">
                            </div>
                            <div class="field">
                                <label for="desp-valor">Valor (R$)</label>
                                <input id="desp-valor" name="amount" type="number" step="0.01" min="0.01" class="input" required x-ref="amountInput" value="{{ old('amount') }}" placeholder="120.00">
                            </div>
                        </div>

                        <div class="field">
                            <label for="desp-desc">Descrição</label>
                            <input id="desp-desc" name="description" type="text" class="input" required value="{{ old('description') }}" placeholder="Ex.: Troca de fechadura da porta de entrada">
                        </div>

                        <label class="check-item">
                            <input type="checkbox" name="deductible" value="1" @checked(old('deductible'))>
                            <span>Dedutível na estimativa do carnê-leão (ex.: condomínio ou IPTU pago pelo locador)</span>
                        </label>

                        <div class="modal-foot" style="margin-top:4px;">
                            <button type="button" class="btn btn-sec" @click="closeModal()">Cancelar</button>
                            <button type="submit" class="btn">Salvar despesa</button>
                        </div>
                    </form>
                </div>
            </div>
        </dialog>
    @endif
    </div>
@endsection
