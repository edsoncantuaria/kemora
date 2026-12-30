@extends('layouts.app', ['title' => __('Relatórios')])

@section('content')
    @php
        $brl = fn (int $cents): string => ($cents < 0 ? '-' : '').'R$ '.number_format(abs($cents) / 100, 2, ',', '.');
        $locale = app()->getLocale();
        $carneName = $carneMonth->locale($locale)->translatedFormat('F Y');
        $propertyOptions = $properties->map(fn ($p) => ['value' => (string) $p->id, 'label' => $p->nickname])->values()->all();
        $categoryOptions = collect(\App\Models\Expense::CATEGORIES)->map(fn ($c) => ['value' => $c, 'label' => __($c)])->values()->all();
        $firstId = (string) old('property_id', $properties->first()?->id);
        $tabs = ['profit' => __('Lucro e despesas'), 'tax' => __('Estimativa do carnê-leão')];
        $activeTab = request()->query('tab') === 'tax' && ! $errors->any() ? 'tax' : 'profit';
        $openExpense = $errors->hasAny(['amount', 'description', 'spent_on', 'category']);
    @endphp

    <div x-data="modal({{ $openExpense ? 'true' : 'false' }})" class="stack">
        <div class="page-head">
            <div>
                <h1>{{ __('Relatório de :year', ['year' => $year]) }}</h1>
                <p>{{ __('Receita, despesas, lucro real por imóvel e estimativa do carnê-leão.') }}</p>
            </div>
            <div class="head-actions">
                @if ($properties->isNotEmpty())
                    <button type="button" class="btn" @click="show($el)"><x-icon name="plus" :size="16" />{{ __('Lançar despesa') }}</button>
                @else
                    <a class="btn" href="{{ route('properties.create') }}"><x-icon name="plus" :size="16" />{{ __('Cadastrar imóvel') }}</a>
                @endif
                <a class="btn" href="{{ route('export.csv', ['ano' => $year]) }}"><x-icon name="file-down" :size="16" />{{ __('Exportar CSV') }}</a>
                <a class="btn" href="{{ route('export.backup') }}">{{ __('Backup JSON') }}</a>
            </div>
        </div>

        <section class="sheet summary" aria-label="{{ __('Resumo do ano') }}">
            <div>
                <span class="k">{{ __('Recebido em :year', ['year' => $year]) }}</span>
                <b class="v money">{{ $brl($totalReceivedCents) }}</b>
                <span class="k">{{ __('A receber: :amount', ['amount' => $brl($remainingYearCents)]) }}</span>
                @if ($scheduledInstallmentsCents > 0)
                    <span class="k">{{ __(':amount em parcelas a vencer', ['amount' => $brl($scheduledInstallmentsCents)]) }}</span>
                @endif
            </div>
            <div><span class="k">{{ __('Despesas') }}</span><b class="v money">{{ $brl($totalExpensesCents) }}</b></div>
            <div><span class="k">{{ __('Lucro real') }}</span><b class="v money">{{ $brl($netProfitCents) }}</b></div>
            <div>
                <span class="k">{{ __('Recibos ativos') }}</span>
                <b class="v money">{{ __(':active de :total', ['active' => $activeReceipts, 'total' => $totalReceipts]) }}</b>
                <span class="k">{{ __('Cancelados: :count', ['count' => $cancelledReceipts]) }}</span>
            </div>
        </section>

        <section class="sheet sheet-pad" aria-label="{{ __('Recebido por mês') }}">
            <div class="sheet-head"><h2>{{ __('Recebido por mês') }}</h2></div>
            <div class="bars">
                @foreach ($monthlyBars as $bar)
                    <div class="bar-col" tabindex="0" data-tip="{{ $bar['label'] }}: {{ $brl($bar['received_cents']) }}" aria-label="{{ $bar['label'] }}: {{ $brl($bar['received_cents']) }}">
                        <div class="bar {{ $bar['is_current'] ? 'is-current' : '' }}" style="height:{{ $bar['received_cents'] > 0 ? max(6, (int) round($bar['received_cents'] / $maxMonthCents * 120)) : 3 }}px"></div>
                        <span class="bar-label">{{ $bar['short'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="stack" x-data="tabs(@js($activeTab))">
            @include('partials.tabs', ['tabs' => $tabs, 'active' => $activeTab, 'label' => __('Detalhes do relatório')])

            <div class="stack" role="tabpanel" id="panel-profit" aria-labelledby="tab-profit" :hidden="tab !== 'profit'" @if ($activeTab !== 'profit') hidden @endif>
                <section class="sheet sheet-pad">
                    <div class="sheet-head"><h2>{{ __('Lucro real por imóvel') }}</h2></div>
                    @if (count($byProperty) === 0)
                        <p class="muted">{{ __('Nenhum imóvel cadastrado.') }}</p>
                    @else
                        <table class="table table-figures">
                            <thead><tr><th>{{ __('Imóvel') }}</th><th class="right">{{ __('Recebido') }}</th><th class="right">{{ __('Despesas') }}</th><th class="right">{{ __('Lucro') }}</th></tr></thead>
                            <tbody>
                                @foreach ($byProperty as $row)
                                    <tr>
                                        <th scope="row">{{ $row['property']->nickname }}@if ($row['tenant_name'])<small>{{ $row['tenant_name'] }}</small>@endif</th>
                                        @foreach (['received_cents' => __('Recebido'), 'expenses_cents' => __('Despesas'), 'net_cents' => __('Lucro')] as $field => $label)
                                            <td class="right" data-label="{{ $label }}"><span class="money">{{ $brl($row[$field]) }}</span></td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>

                <section class="sheet sheet-pad">
                    <div class="sheet-head"><h2>{{ __('Despesas por imóvel') }}</h2></div>
                    @if ($expenses->isEmpty())
                        <div class="empty">
                            <x-icon name="banknote" :size="30" />
                            <b>{{ __('Nenhuma despesa em :year', ['year' => $year]) }}</b>
                            @if ($properties->isNotEmpty())
                                <button type="button" class="btn" @click="show($el)">{{ __('Lançar despesa') }}</button>
                            @endif
                        </div>
                    @else
                        <div class="table-wrap">
                            <table class="table table-stack">
                                <thead><tr><th>{{ __('Data') }}</th><th>{{ __('Imóvel') }}</th><th>{{ __('Despesa') }}</th><th class="right">{{ __('Valor') }}</th><th><span class="sr-only">{{ __('Ações') }}</span></th></tr></thead>
                                <tbody>
                                    @foreach ($expenses as $expense)
                                        <tr>
                                            <td class="tnum">{{ \Carbon\CarbonImmutable::parse($expense->spent_on)->format('d/m/Y') }}</td>
                                            <td>{{ $expense->property->nickname }}</td>
                                            <td>{{ __($expense->category) }} — {{ $expense->description }}@if ($expense->deductible) <span class="small muted">({{ __('dedutível') }})</span>@endif</td>
                                            <td class="right"><span class="money">{{ $brl((int) $expense->amount_cents) }}</span></td>
                                            <td class="right">
                                                <button type="button" class="btn btn-quiet btn-icon" aria-label="{{ __('Remover despesa :name', ['name' => $expense->description]) }}" data-tip="{{ __('Remover') }}" @click="$dispatch('kemora-confirm', {
                                                    title: @js(__('Remover despesa?')),
                                                    message: @js(__(':name (:amount) sai dos relatórios e do lucro real.', ['name' => $expense->description, 'amount' => $brl((int) $expense->amount_cents)])),
                                                    confirmLabel: @js(__('Remover')),
                                                    danger: true,
                                                    method: 'DELETE',
                                                    action: @js(route('expenses.destroy', $expense)),
                                                    trigger: $el
                                                })"><x-icon name="trash-2" :size="15" /></button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>

            <div class="stack" role="tabpanel" id="panel-tax" aria-labelledby="tab-tax" :hidden="tab !== 'tax'" @if ($activeTab !== 'tax') hidden @endif>
                <section class="sheet sheet-pad">
                    <div class="sheet-head"><h2>{{ __('Carnê-leão estimado · :month', ['month' => $carneName]) }}</h2></div>
                    <div class="defs">
                        <div class="def"><span>{{ __('Receita do mês') }}</span><b class="money">{{ $brl($carneLeao['revenue_cents']) }}</b></div>
                        <div class="def"><span>{{ __('Despesas dedutíveis') }}</span><b class="money">{{ $brl($carneLeao['deductible_cents']) }}</b></div>
                        <div class="def"><span>{{ __('Base tributável') }}</span><b class="money">{{ $brl($carneLeao['base_cents']) }}</b></div>
                        <div class="def"><span>{{ __('Alíquota aplicada') }}</span><b class="tnum">27,5% − R$ 896,00</b></div>
                        <div class="def"><span>{{ __('Estimativa do mês') }}</span><b class="money">{{ $brl($carneLeao['estimated_tax_cents']) }}</b></div>
                    </div>
                    <p class="muted small" style="margin-top:10px;">{{ __('Estimativa simplificada para conversar com o contador. Não é cálculo oficial nem declaração de imposto.') }}</p>
                </section>
            </div>
        </div>

        @if ($properties->isNotEmpty())
            <x-modal id="expense-title" :title="__('Lançar despesa')">
                <form method="POST" x-data="{ property: @js($firstId), base: @js(url('/imoveis')) }" action="{{ url('/imoveis/'.$firstId.'/despesas') }}" :action="`${base}/${property}/despesas`" class="stack-sm" novalidate>
                    @csrf
                    <div class="form-grid">
                        <x-field :label="__('Imóvel')" for="expense-property">
                            <x-combo id="expense-property" name="property_id" :value="$firstId" :options="$propertyOptions" :label="__('Imóvel')" @combo-change="property = $event.detail.value" />
                        </x-field>
                        <x-field :label="__('Categoria')" for="expense-category" name="category">
                            <x-combo id="expense-category" name="category" :value="old('category', \App\Models\Expense::CATEGORIES[0])" :options="$categoryOptions" :label="__('Categoria')" />
                        </x-field>
                        <x-field :label="__('Data')" for="expense-date" name="spent_on">
                            <x-date id="expense-date" name="spent_on" :value="old('spent_on', $today->toDateString())" :label="__('Data da despesa')" required />
                        </x-field>
                        <x-field :label="__('Valor (R$)')" for="expense-amount" name="amount">
                            <input id="expense-amount" name="amount" type="text" inputmode="numeric" class="input tnum" data-required data-money data-autofocus value="{{ old('amount') }}" @input="$el.value = window.kemoraMasks.brl($el.value)" placeholder="R$ 120,00">
                        </x-field>
                    </div>
                    <x-field :label="__('Descrição')" for="expense-description" name="description">
                        <input id="expense-description" name="description" type="text" class="input" data-required value="{{ old('description') }}" placeholder="{{ __('Ex.: troca de fechadura') }}">
                    </x-field>
                    <x-check name="deductible" :checked="(bool) old('deductible')" :label="__('Dedutível no carnê-leão (condomínio ou IPTU pago pelo locador)')" />
                    <div class="modal-foot">
                        <button type="button" class="btn" @click="hide()">{{ __('Cancelar') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Salvar despesa') }}</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
@endsection
