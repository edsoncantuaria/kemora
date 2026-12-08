@extends('layouts.app', ['title' => $contract ? 'Editar contrato' : 'Novo contrato'])

@section('content')
    @php
        $isEdit = $contract !== null;
        $rentFormatted = $contract ? 'R$ '.number_format($contract->monthly_rent_cents / 100, 2, ',', '.') : '';
    @endphp

    <div class="wizard">
        <div class="eyebrow">{{ $property->nickname }}</div>
        <h1 style="font-size:30px;">{{ $isEdit ? 'Editar contrato' : 'Novo contrato' }}</h1>
        <p class="page-lead">{{ $property->address }} · {{ $property->city }}/{{ $property->state }}</p>

        <form method="POST"
              action="{{ $isEdit ? route('contracts.update', $contract) : route('contracts.store', $property) }}"
              class="card card-pad mt-4 stack"
              style="gap:14px;"
              x-data="{ rent: @js(old('monthly_rent_brl', $rentFormatted)) }">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <div class="field">
                <label for="tenant_name">Nome do inquilino</label>
                <input id="tenant_name" name="tenant_name" type="text" class="input" required value="{{ old('tenant_name', $contract?->tenant_name) }}" placeholder="Nome completo ou razão social">
            </div>

            <div class="field" x-data="documentField(@js(route('cnpj.show', ['cnpj' => '__CNPJ__'])), @js(old('tenant_document', $contract?->tenant_document ?? '')))">
                <label for="tenant_document">CPF ou CNPJ do inquilino (opcional)</label>
                <div class="row">
                    <input id="tenant_document" name="tenant_document" type="text" class="input" style="flex:1;" inputmode="numeric" x-model="value" @input="mask()" placeholder="000.000.000-00 ou 00.000.000/0001-00">
                    <button type="button" class="btn btn-sec" x-show="isCnpj()" x-cloak :disabled="loading" @click="lookup()">
                        <span x-text="loading ? 'Buscando…' : 'Buscar CNPJ'">Buscar CNPJ</span>
                    </button>
                </div>
                <p id="tenant_document_status" class="hint" x-show="status" x-text="status"></p>
            </div>

            <div class="field">
                <label for="tenant_phone">WhatsApp do inquilino (opcional)</label>
                <input id="tenant_phone" name="tenant_phone" type="text" class="input" inputmode="tel" value="{{ old('tenant_phone', $contract?->tenant_phone) }}" placeholder="Ex.: 31999990000">
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="monthly_rent_brl">Valor mensal do aluguel</label>
                    <input id="monthly_rent_brl" name="monthly_rent_brl" type="text" inputmode="numeric" class="input" required x-model="rent" @input="rent = window.zeloMasks.brl($event.target.value)" placeholder="R$ 1.800,00">
                </div>
                <div class="field">
                    <label for="due_day">Dia de vencimento (1–28)</label>
                    <input id="due_day" name="due_day" type="number" min="1" max="28" class="input" required value="{{ old('due_day', $contract?->due_day ?? 10) }}">
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="starts_on">Início do contrato</label>
                    <input id="starts_on" name="starts_on" type="date" class="input" required value="{{ old('starts_on', $contract ? \Carbon\CarbonImmutable::parse($contract->starts_on)->toDateString() : now('America/Sao_Paulo')->toDateString()) }}">
                </div>
                <div class="field">
                    <label for="ends_on">Fim do contrato (opcional)</label>
                    <input id="ends_on" name="ends_on" type="date" class="input" value="{{ old('ends_on', $contract?->ends_on ? \Carbon\CarbonImmutable::parse($contract->ends_on)->toDateString() : '') }}">
                </div>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="adjustment_index">Índice de referência (opcional)</label>
                    <select id="adjustment_index" name="adjustment_index" class="input">
                        <option value="">Nenhum definido</option>
                        <option value="IPCA" @selected(old('adjustment_index', $contract?->adjustment_index) === 'IPCA')>IPCA (IBGE)</option>
                        <option value="IGPM" @selected(old('adjustment_index', $contract?->adjustment_index) === 'IGPM')>IGP-M (FGV)</option>
                        <option value="INPC" @selected(old('adjustment_index', $contract?->adjustment_index) === 'INPC')>INPC (IBGE)</option>
                    </select>
                </div>
                <div class="field">
                    <label for="adjustment_note">Observação de reajuste</label>
                    <input id="adjustment_note" name="adjustment_note" type="text" class="input" value="{{ old('adjustment_note', $contract?->adjustment_note ?? 'Reajuste anual; o usuário informa o novo valor.') }}">
                </div>
            </div>

            <div class="row-between mt-2">
                <a href="{{ $isEdit ? route('contracts.show', $contract) : route('properties.index') }}" class="btn btn-sec">Cancelar</a>
                <button type="submit" class="btn">{{ $isEdit ? 'Salvar contrato' : 'Cadastrar contrato' }}</button>
            </div>
        </form>
    </div>
@endsection
