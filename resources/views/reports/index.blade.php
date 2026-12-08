@extends('layouts.app', ['title' => 'Relatórios'])

@section('content')
    @php
        $carneMonthShort = mb_strtolower($carneMonth->locale('pt_BR')->translatedFormat('M/Y'));
        $carneMonthFull = mb_strtolower($carneMonth->locale('pt_BR')->translatedFormat('F'));
        $firstPropertyId = $properties->first()?->id;
    @endphp

    <div class="page-head">
        <div>
            <div class="eyebrow">Relatórios · {{ $year }}</div>
            <h1>O ano em números</h1>
            <p class="page-lead">Receita, despesas, lucro real por imóvel e a estimativa do carnê-leão.</p>
        </div>
        <div class="head-actions">
            <a href="{{ route('export.csv', ['ano' => $year]) }}" class="btn btn-sec">Exportar CSV</a>
            <a href="{{ route('export.backup') }}" class="btn btn-sec">Backup JSON</a>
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

        {{-- Despesas por imóvel + formulário Lançar despesa --}}
        <section class="card card-pad">
            <div class="card-head">
                <h2>Despesas por imóvel</h2>
            </div>

            @if ($expenses->isEmpty())
                <p class="muted mb-4">Nenhuma despesa lançada em {{ $year }}.</p>
            @else
                <div class="mb-4">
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

            @if ($properties->isNotEmpty())
                <form method="POST"
                      x-data="{ propertyId: @js((string) old('property_id', $firstPropertyId)), baseUrl: @js(url('/imoveis')) }"
                      :action="`${baseUrl}/${propertyId}/despesas`"
                      class="stack"
                      style="gap:12px;">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="desp-imovel">Imóvel</label>
                            <select id="desp-imovel" name="property_id" class="input" x-model="propertyId">
                                @foreach ($properties as $prop)
                                    <option value="{{ $prop->id }}">{{ $prop->nickname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="desp-categoria">Categoria</label>
                            <select id="desp-categoria" name="category" class="input">
                                @foreach (\App\Models\Expense::CATEGORIES as $cat)
                                    <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="desp-data">Data</label>
                            <input id="desp-data" name="spent_on" type="date" class="input" required value="{{ old('spent_on', $today->toDateString()) }}">
                        </div>
                        <div class="field">
                            <label for="desp-valor">Valor (R$)</label>
                            <input id="desp-valor" name="amount" type="number" step="0.01" min="0.01" class="input" required value="{{ old('amount') }}" placeholder="120.00">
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

                    <div>
                        <button type="submit" class="btn btn-sec">Lançar despesa</button>
                    </div>
                </form>
            @endif
        </section>
    </div>
@endsection
